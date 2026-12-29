<?php
/* Alle inzendingen in één SQLite-bestand, met de geschiedenis erbij en het wachtwoord van de beheerder. */
declare(strict_types=1);

require_once __DIR__ . '/omzetten.php';

const SOORTEN = ['vraag', 'aanbod', 'bedrijf', 'reactie', 'interesse'];
const STATUSSEN = ['nieuw' => 'Nieuw', 'behandeling' => 'In behandeling', 'klaar' => 'Afgehandeld', 'archief' => 'Archief'];
const SESSIE = 12 * 3600;

const SCHEMA = <<<'SQL'
create table if not exists inzending (
  id integer primary key autoincrement,
  soort text not null check (soort in ('vraag', 'aanbod', 'bedrijf', 'reactie', 'interesse')),
  status text not null default 'nieuw' check (status in ('nieuw', 'behandeling', 'klaar', 'archief')),
  openbaar integer not null default 0 check (openbaar in (0, 1)),
  bron text not null check (bron in ('site', 'beheer', 'oud', 'voorbeeld')),
  oude_sleutel text unique,
  hoort_bij integer,
  publiek text not null,
  contact text not null,
  formulier text not null default '[]',
  notitie text not null default '',
  gemaakt text,
  gewijzigd text not null
);
create table if not exists gebeurtenis (
  id integer primary key,
  inzending integer not null references inzending (id) on delete cascade,
  tijd text not null,
  wat text not null
);
create index if not exists gebeurtenis_inzending on gebeurtenis (inzending);
create table if not exists instelling (naam text primary key, waarde text not null);
create table if not exists sessie (sleutel text primary key, verloopt text not null);
create table if not exists poging (wat text not null, wie text not null, tijd integer not null);
SQL;

function nu(int $later = 0): string
{
    return date('Y-m-d\TH:i:s', time() + $later);
}

function naar_json(array $w): string
{
    return json_encode($w, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
}

final class Opslag
{
    private PDO $db;

    public function __construct(private string $pad)
    {
        $nieuw = !file_exists($pad);
        $this->db = new PDO("sqlite:$pad", options: [PDO::ATTR_TIMEOUT => 10, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        if ($nieuw) {
            chmod($pad, 0600);
        }
        $this->db->exec('pragma foreign_keys = on; pragma secure_delete = on');
        if (!$this->waarde('pragma user_version')) {
            $this->samen($this->richt_in(...));
        }
    }

    /** Maakt de tabellen als ze er nog niet zijn. Een nieuwe database begint met de voorbeelden; echte inzendingen nummeren vanaf 301. */
    private function richt_in(): void
    {
        $this->db->exec(SCHEMA);
        if (!$this->waarde("select 1 from sqlite_sequence where name = 'inzending'")) {
            $this->db->exec("insert into sqlite_sequence (name, seq) values ('inzending', 300)");
            foreach (VOORBEELDEN as $soort => $lijst) {
                foreach ($lijst as $id => $publiek) {
                    $this->zet_erin($soort, 'voorbeeld', $publiek, [], ['id' => $id, 'status' => 'behandeling', 'openbaar' => 1]);
                }
            }
        }
        $this->db->exec('pragma user_version = 1');
    }

    // ---------- Database ----------
    private function doe(string $sql, array $waarden = []): PDOStatement
    {
        $vraag = $this->db->prepare($sql);
        $vraag->execute($waarden);
        return $vraag;
    }

    private function waarde(string $sql, array $waarden = []): mixed
    {
        return $this->doe($sql, $waarden)->fetchColumn();
    }

    /** Voert alles in één keer uit: het lukt helemaal, of er verandert niets. */
    private function samen(callable $doe): mixed
    {
        $this->db->exec('begin immediate');
        try {
            $uit = $doe();
            $this->db->exec('commit');
            return $uit;
        } catch (Throwable $fout) {
            $this->db->exec('rollback');
            throw $fout;
        }
    }

    // ---------- Inzendingen ----------
    private function zet_erin(string $soort, string $bron, array $publiek, array $contact, array $extra): int
    {
        $rij = ['soort' => $soort, 'bron' => $bron, 'publiek' => naar_json($publiek), 'contact' => naar_json($contact), 'gewijzigd' => nu(), ...$extra];
        $this->doe('insert into inzending (' . implode(', ', array_keys($rij)) . ') values (' . implode(', ', array_fill(0, count($rij), '?')) . ')', array_values($rij));
        return (int) $this->db->lastInsertId();
    }

    public function noteer(int $nummer, string $wat): void
    {
        $this->doe('insert into gebeurtenis (inzending, tijd, wat) values (?, ?, ?)', [$nummer, nu(), $wat]);
    }

    public function voeg_toe(string $soort, string $bron, array $publiek, array $contact, string $wat, array $formulier = [], ?int $hoort_bij = null): int
    {
        return $this->samen(function () use ($soort, $bron, $publiek, $contact, $wat, $formulier, $hoort_bij) {
            $nummer = $this->zet_erin($soort, $bron, $publiek, $contact, ['formulier' => naar_json($formulier), 'hoort_bij' => $hoort_bij, 'gemaakt' => nu()]);
            $this->noteer($nummer, $wat);
            return $nummer;
        });
    }

    private function rij(array $r): array
    {
        unset($r['oude_sleutel']);
        foreach (['publiek', 'contact', 'formulier'] as $veld) {
            $r[$veld] = json_decode($r[$veld], true, flags: JSON_THROW_ON_ERROR);
        }
        $r['openbaar'] = (bool) $r['openbaar'];
        return $r;
    }

    public function alles(): array
    {
        return array_map($this->rij(...), $this->doe("select * from inzending order by coalesce(gemaakt, '') desc, id desc")->fetchAll());
    }

    public function een(int $nummer): ?array
    {
        $r = $this->doe('select * from inzending where id = ?', [$nummer])->fetch();
        return $r ? $this->rij($r) + ['verloop' => $this->doe('select tijd, wat from gebeurtenis where inzending = ? order by id desc', [$nummer])->fetchAll()] : null;
    }

    public function wijzig(int $nummer, string $wat, array $velden): void
    {
        $velden = array_map(fn($w) => is_array($w) ? naar_json($w) : $w, $velden) + ['gewijzigd' => nu()];
        $this->samen(function () use ($nummer, $wat, $velden) {
            $this->doe('update inzending set ' . implode(', ', array_map(fn($v) => "$v = ?", array_keys($velden))) . ' where id = ?', [...array_values($velden), $nummer]);
            $this->noteer($nummer, $wat);
        });
    }

    public function verwijder(int $nummer): void
    {
        $this->doe('delete from inzending where id = ?', [$nummer]);
    }

    public function voorbeelden_weg(): int
    {
        return $this->doe("update inzending set openbaar = 0, status = 'archief', gewijzigd = ? where bron = 'voorbeeld' and openbaar = 1", [nu()])->rowCount();
    }

    /** De drie lijsten voor de site: vraag, aanbod en bedrijven. Zodra er iets echts in een lijst staat, verdwijnen de voorbeelden uit die lijst.
        De contactgegevens gaan hier niet mee. */
    public function voor_site(): array
    {
        return array_map(function ($soort) {
            $rijen = array_map($this->rij(...), $this->doe('select * from inzending where openbaar = 1 and soort = ? order by id desc', [$soort])->fetchAll());
            $echt = array_filter($rijen, fn($r) => $r['bron'] !== 'voorbeeld');
            return array_map(fn($r) => ['id' => (string) $r['id'], 'voorbeeld' => $r['bron'] === 'voorbeeld'] + $r['publiek'], array_values($echt ?: $rijen));
        }, ['vraag', 'aanbod', 'bedrijf']);
    }

    // ---------- Wachtwoord en sessies ----------
    private function instelling(string $naam): string
    {
        return (string) $this->waarde('select waarde from instelling where naam = ?', [$naam]);
    }

    public function heeft_wachtwoord(): bool
    {
        return $this->instelling('wachtwoord') !== '';
    }

    /** Een nieuw wachtwoord maakt alle lopende sessies ongeldig. Met $alleen_eerste lukt het alleen als er nog geen wachtwoord is. */
    public function zet_wachtwoord(string $wachtwoord, bool $alleen_eerste = false): bool
    {
        $waarde = password_hash(self::vast($wachtwoord), PASSWORD_DEFAULT);
        return $this->samen(function () use ($waarde, $alleen_eerste) {
            $gelukt = $this->doe('insert or ' . ($alleen_eerste ? 'ignore' : 'replace') . " into instelling (naam, waarde) values ('wachtwoord', ?)", [$waarde])->rowCount();
            if ($gelukt) {
                $this->db->exec('delete from sessie');
            }
            return (bool) $gelukt;
        });
    }

    public function wis_wachtwoord(): void
    {
        $this->samen(fn() => $this->db->exec("delete from instelling where naam = 'wachtwoord'; delete from sessie; delete from poging"));
    }

    public function klopt(string $wachtwoord): bool
    {
        return password_verify(self::vast($wachtwoord), $this->instelling('wachtwoord'));
    }

    /** password_hash kijkt niet verder dan 72 tekens; zo telt een lang wachtwoord toch helemaal mee. */
    private static function vast(string $wachtwoord): string
    {
        return base64_encode(hash('sha384', $wachtwoord, true));
    }

    public function nieuwe_sessie(): string
    {
        $sleutel = bin2hex(random_bytes(32));
        $this->doe('delete from sessie where verloopt < ?', [nu()]);
        $this->doe('insert into sessie values (?, ?)', [hash('sha256', $sleutel), nu(SESSIE)]);
        return $sleutel;
    }

    public function geldig(string $sleutel): bool
    {
        return $sleutel !== '' && $this->waarde('select 1 from sessie where sleutel = ? and verloopt > ?', [hash('sha256', $sleutel), nu()]);
    }

    public function stop_sessie(string $sleutel): void
    {
        $this->doe('delete from sessie where sleutel = ?', [hash('sha256', $sleutel)]);
    }

    /** Telt een poging, en geeft nee als deze bezoeker er in de afgelopen tijd al te veel had. */
    public function mag(string $wat, string $wie, int $aantal, int $seconden): bool
    {
        return $this->samen(function () use ($wat, $wie, $aantal, $seconden) {
            $this->doe('delete from poging where wat = ? and tijd < ?', [$wat, time() - $seconden]);
            if ($this->waarde('select count(*) from poging where wat = ? and wie = ?', [$wat, $wie]) >= $aantal) {
                return false;
            }
            $this->doe('insert into poging values (?, ?, ?)', [$wat, $wie, time()]);
            return true;
        });
    }

    public function vergeet(string $wat, string $wie): void
    {
        $this->doe('delete from poging where wat = ? and wie = ?', [$wat, $wie]);
    }
}
