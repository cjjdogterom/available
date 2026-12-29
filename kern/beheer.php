<?php
/* Het beheer. Het adres is beheer/?<sleutel>; zonder de juiste sleutel bestaat deze pagina niet. Daarna is ook het wachtwoord nodig.
   Achter de sleutel kan een opdracht staan, bijvoorbeeld beheer/?<sleutel>&inzending/301/bewaar. Zonder opdracht komt het scherm. */
declare(strict_types=1);
ini_set('display_errors', '0');
require __DIR__ . '/site.php';

const MIN_WACHTWOORD = 10;

final class Beheer
{
    private string $sessie;

    public function __construct(private Opslag $opslag)
    {
        $this->sessie = (string) ($_COOKIE['beheer'] ?? '');
    }

    public function doe(string $wat): array
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return $this->haal_op($wat);
        }
        $d = lees_json();
        [$soort, $nummer, $actie] = explode('/', $wat) + ['', '', ''];
        if (!in_array($wat, ['instellen', 'inloggen'], true)) {
            $this->moet_ingelogd();
        }
        return match (true) {
            $wat === 'instellen' => $this->stel_in($d),
            $wat === 'inloggen' => $this->log_in($d),
            $wat === 'uitloggen' => $this->log_uit(),
            $wat === 'wachtwoord' => $this->wijzig_wachtwoord($d),
            $wat === 'nieuwe-link' => ['sleutel' => geheime_sleutel(nieuw: true)],
            $wat === 'nieuw' => $this->nieuw($d),
            $wat === 'voorbeelden-weg' => ['aantal' => $this->opslag->voorbeelden_weg(), 'paginas' => publiceer()],
            $soort === 'inzending' && $actie === 'bewaar' => $this->bewaar($this->inzending($nummer), $d),
            $soort === 'inzending' && $actie === 'actie' => $this->actie($this->inzending($nummer), $d),
            $soort === 'inzending' && $actie === 'verwijder' => $this->verwijder($this->inzending($nummer)),
            default => throw new Fout(404, 'Dit adres bestaat niet.'),
        };
    }

    // ---------- Ophalen ----------
    private function haal_op(string $wat): array
    {
        if ($wat === 'stand') {
            $this->wachtwoord_vergeten();
            $ingelogd = $this->opslag->geldig($this->sessie);
            if ($ingelogd) {
                publiceer();  // na een nieuwe versie van de site staan de lijsten zo meteen weer goed
            }
            return ['wachtwoord' => $this->opslag->heeft_wachtwoord(), 'ingelogd' => $ingelogd];
        }
        $this->moet_ingelogd();
        if (str_starts_with($wat, 'inzending/')) {
            return $this->inzending(substr($wat, 10));
        }
        if ($wat !== 'inzendingen') {
            throw new Fout(404, 'Dit adres bestaat niet.');
        }
        $paren = fn(array $lijst) => array_map(fn($w, $n) => [(string) $w, is_array($n) ? $n[0] : $n], array_keys($lijst), $lijst);
        $modules = [];
        foreach (GROEPEN as $groep => [, $lijst]) {
            foreach ($lijst as $code => $naam) {
                $modules[] = [$code, $naam, $groep];
            }
        }
        return [
            'inzendingen' => array_map(fn($r) => array_diff_key($r, ['formulier' => 0]), $this->opslag->alles()),
            'keuzes' => ['modules' => $modules, 'branches' => $paren(BRANCHES), 'vorm' => $paren(VORMEN), 'ervaring' => $paren(ERVARING), 'aantal' => $paren(AANTALLEN), 'partner' => $paren(PARTNERS),
                'inzet' => [['fulltime', 'Fulltime'], ['parttime', 'Parttime'], ...array_map(fn($n) => ["$n", "$n dag" . ($n > 1 ? 'en' : '') . ' per week'], range(1, 5))]],
            'onveilig' => gegevens_in_site(),
        ];
    }

    private function inzending(string $nummer): array
    {
        $rij = ctype_digit($nummer) && strlen($nummer) < 10 ? $this->opslag->een((int) $nummer) : null;
        if (!$rij) {
            throw new Fout(404, 'Deze inzending bestaat niet meer.');
        }
        return $rij + ['mist' => wat_mist($rij['soort'], $rij['publiek'], $rij['contact'])];
    }

    // ---------- Wijzigen ----------
    private function nieuw(array $d): array
    {
        $soort = $d['soort'] ?? '';
        if (!in_array($soort, ['vraag', 'aanbod', 'bedrijf'], true)) {
            throw new Fout(400, 'Kies een vraag, aanbod of bedrijf.');
        }
        return $this->inzending((string) $this->opslag->voeg_toe($soort, 'beheer', schoon($soort, []), [], 'Toegevoegd in het beheer'));
    }

    private function bewaar(array $rij, array $d): array
    {
        if (!empty($d['gewijzigd']) && $d['gewijzigd'] !== $rij['gewijzigd']) {
            throw new Fout(409, 'Deze inzending is intussen ergens anders gewijzigd. Laad hem opnieuw en probeer het nog eens.');
        }
        $velden = [];
        if (is_array($d['publiek'] ?? null)) {
            $velden['publiek'] = schoon($rij['soort'], $d['publiek'], $rij['publiek']);
            foreach (VELDEN[$rij['soort']] as $naam => $vorm) {
                if (in_array($vorm, ['d', 'w'], true) && tekst($d['publiek'][$naam] ?? '') !== '' && $velden['publiek'][$naam] === '') {
                    throw new Fout(400, $vorm === 'd' ? 'Schrijf een maand als maart 2027, of vul direct in.' : 'Dit webadres klopt niet. Schrijf het als www.voorbeeld.nl.', ['veld' => $naam]);
                }
            }
        }
        if (is_array($d['contact'] ?? null)) {
            foreach (CONTACT as $naam) {
                $velden['contact'][$naam] = tekst($d['contact'][$naam] ?? $rij['contact'][$naam] ?? '', 300);
            }
        }
        if (is_string($d['notitie'] ?? null)) {
            $velden['notitie'] = tekst($d['notitie'], 10000);
        }
        $velden = array_filter($velden, fn($w, $naam) => $w !== $rij[$naam], ARRAY_FILTER_USE_BOTH);
        if ($velden) {
            $mist = $rij['openbaar'] ? wat_mist($rij['soort'], $velden['publiek'] ?? $rij['publiek'], $velden['contact'] ?? $rij['contact']) : [];
            if ($mist) {
                throw new Fout(400, 'Deze inzending staat op de site, dus dit kan niet zo blijven. ' . implode(' ', $mist));
            }
            $namen = array_intersect_key(['publiek' => 'de tekst voor de site', 'contact' => 'de contactgegevens', 'notitie' => 'de notitie'], $velden);
            $this->opslag->wijzig($rij['id'], 'Gewijzigd: ' . implode(' en ', $namen), $velden);
            if ($rij['openbaar']) {
                publiceer();
            }
        }
        return $this->inzending((string) $rij['id']);
    }

    private function actie(array $rij, array $d): array
    {
        [$wat, $status, $aan] = [$d['actie'] ?? '', $d['status'] ?? '', $d['aan'] ?? ''];
        if ($wat === 'plaats') {
            if ($rij['mist']) {
                throw new Fout(400, implode(' ', $rij['mist']));
            }
            $this->opslag->wijzig($rij['id'], 'Op de site gezet', ['openbaar' => 1, 'status' => 'behandeling']);
        } elseif ($wat === 'haal-weg') {
            $this->opslag->wijzig($rij['id'], 'Van de site gehaald', ['openbaar' => 0]);
        } elseif ($wat === 'status' && is_string($status) && isset(STATUSSEN[$status])) {
            $weg = $rij['openbaar'] && in_array($status, ['klaar', 'archief'], true);
            $this->opslag->wijzig($rij['id'], 'Naar ' . strtolower(STATUSSEN[$status]) . ($weg ? ' en van de site gehaald' : ''), ['status' => $status, 'openbaar' => (int) ($rij['openbaar'] && !$weg)]);
        } elseif ($wat === 'mail' && in_array($aan, ['inzender', 'opdrachtgever', 'consultant'], true)) {
            $this->opslag->noteer($rij['id'], "E-mail aan de $aan klaargezet");
        } else {
            throw new Fout(400, 'Deze actie bestaat niet.');
        }
        $na = $this->inzending((string) $rij['id']);
        if ($na['openbaar'] !== $rij['openbaar']) {
            publiceer();
        }
        return $na;
    }

    private function verwijder(array $rij): array
    {
        $this->opslag->verwijder($rij['id']);
        if ($rij['openbaar']) {
            publiceer();
        }
        return ['verwijderd' => $rij['id']];
    }

    // ---------- Inloggen ----------
    private function moet_ingelogd(): void
    {
        if (!$this->opslag->geldig($this->sessie)) {
            throw new Fout(401, 'Log eerst in.');
        }
    }

    private function koekje(string $waarde, int $duur): void
    {
        setcookie('beheer', $waarde, ['expires' => $duur ? time() + $duur : 1, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/', 'secure' => met_https(), 'httponly' => true, 'samesite' => 'Strict']);
    }

    private function open_sessie(): array
    {
        $this->koekje($this->opslag->nieuwe_sessie(), SESSIE);
        publiceer();
        return ['ingelogd' => true];
    }

    private function nieuw_wachtwoord(mixed $w): string
    {
        if (!is_string($w) || mb_strlen($w) < MIN_WACHTWOORD || mb_strlen($w) > 200) {
            throw new Fout(400, 'Kies een wachtwoord van minstens ' . MIN_WACHTWOORD . ' tekens.');
        }
        return $w;
    }

    private function controleer(mixed $w): void
    {
        if (!$this->opslag->mag('inloggen', bezoeker(), 5, 600)) {
            throw new Fout(429, 'Te vaak geprobeerd. Wacht tien minuten en probeer het dan opnieuw.');
        }
        if (!is_string($w) || mb_strlen($w) > 200 || !$this->opslag->klopt($w)) {
            throw new Fout(403, 'Dit wachtwoord klopt niet.');
        }
        $this->opslag->vergeet('inloggen', bezoeker());
    }

    private function log_in(array $d): array
    {
        $this->controleer($d['wachtwoord'] ?? null);
        return $this->open_sessie();
    }

    private function log_uit(): array
    {
        $this->opslag->stop_sessie($this->sessie);
        $this->koekje('', 0);
        return ['ingelogd' => false];
    }

    private function wijzig_wachtwoord(array $d): array
    {
        $this->controleer($d['oud'] ?? null);
        $this->opslag->zet_wachtwoord($this->nieuw_wachtwoord($d['nieuw'] ?? null));
        return $this->open_sessie();
    }

    /** Het eerste wachtwoord kiest wie als eerste het geheime adres opent. */
    private function stel_in(array $d): array
    {
        if ($this->opslag->heeft_wachtwoord() || !$this->opslag->zet_wachtwoord($this->nieuw_wachtwoord($d['wachtwoord'] ?? null), alleen_eerste: true)) {
            throw new Fout(403, 'Er is al een wachtwoord ingesteld.');
        }
        return $this->open_sessie();
    }

    /** Wachtwoord vergeten: wie bij de bestanden kan, zet in prive/ een bestand met de naam wachtwoord-vergeten. */
    private function wachtwoord_vergeten(): void
    {
        foreach (glob(gegevensmap() . '/wachtwoord-vergeten*') as $bestand) {
            if (!unlink($bestand)) {
                throw new RuntimeException('Kan het bestand wachtwoord-vergeten niet weghalen.');
            }
            $this->opslag->wis_wachtwoord();
        }
    }
}

[$sleutel, $wat] = explode('&', $_SERVER['QUERY_STRING'] ?? '', 2) + ['', ''];
header('X-Robots-Tag: noindex');
header('Referrer-Policy: same-origin');
try {
    $klopt = hash_equals(geheime_sleutel(), $sleutel);
} catch (RuntimeException $fout) {
    http_response_code(500);
    exit($fout->getMessage());
}
if (!$klopt) {
    http_response_code(404);
    exit('Deze pagina bestaat niet.');
}
if (!met_https() && !op_deze_computer()) {
    header("Location: https://{$_SERVER['HTTP_HOST']}{$_SERVER['REQUEST_URI']}", true, 302);
    exit;
}
if ($wat !== '') {
    antwoord(fn() => (new Beheer(opslag()))->doe(rawurldecode($wat)));
}
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; connect-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; "
    . "font-src https://fonts.gstatic.com; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
?>
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Beheer | The SAP Expert Base</title>
<link rel="icon" href="../img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= LETTERS ?>">
<link rel="stylesheet" href="beheer.css?v=<?= hash_file('crc32b', SITE . '/beheer/beheer.css') ?>">
</head>
<body>
<header class="balk">
  <a class="merk" href="?<?= $sleutel ?>"><img src="../img/favicon.svg" alt="" width="30" height="30"><span>SAP Expert Base <b>beheer</b></span></a>
  <nav id="menu" hidden>
    <a href="../" target="_blank" rel="noopener">Bekijk de site</a>
    <button type="button" id="link">Geheime link</button>
    <button type="button" id="wachtwoord">Wachtwoord</button>
    <button type="button" id="uitloggen">Uitloggen</button>
  </nav>
</header>
<main id="scherm"><noscript><p class="leeg">Zet JavaScript aan om het beheer te gebruiken.</p></noscript></main>
<p id="melding" role="status" aria-live="polite"></p>
<dialog id="dialoog"></dialog>
<script src="beheer.js?v=<?= hash_file('crc32b', SITE . '/beheer/beheer.js') ?>" type="module"></script>
</body>
</html>
