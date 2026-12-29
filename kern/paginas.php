<?php
/* Maakt alle pagina's van de site, Nederlands en Engels, met de opbouw van de oude SAP Expert Base.
   Vaste teksten aanpassen: in dit bestand, als $this->t('Nederlands', 'Engels'). Links en keuzelijsten: gegevens.php.
   De HTML-bestanden zelf niet met de hand wijzigen: die worden bij elke wijziging in het beheer overschreven. */
declare(strict_types=1);

require_once __DIR__ . '/gegevens.php';
require_once __DIR__ . '/figuren.php';

const SITE = __DIR__ . '/..';
const TELEFOON = '020 874 57 01';
const EMAIL = 'info@sap-expertbase.nl';
const KVK = '';  // nog invullen
const LETTERS = 'https://fonts.googleapis.com/css2?family=Funnel+Display:wght@400..800&amp;family=Funnel+Sans:wght@400..700&amp;display=swap';
const PER_BLAD = 5;  // regels per bladzijde in de lijsten; de oude site had er 10
const NIET = ['Niet opgegeven', 'Not given'];
const MAANDEN = [
    'nl' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
];

const ZOEK = [
    'zoek-module' => ['Consultants zoeken per module', 'Search consultants by module'],
    'zoek-branche' => ['Consultants zoeken per Industry Solution of branche', 'Search consultants by Industry Solution'],
    'zoek-opdracht' => ['Nieuwe baan of nieuwe opdracht zoeken', 'Search for a new job or assignment'],
    'zoek-bedrijf' => ['Bedrijven zoeken per Industry Solution of branche', 'Search companies by Industry Solution'],
    'zoek-tekst' => ['Zoeken op tekst', 'Full-text search'],
];

/* Per pagina: Nederlands bestand, Engels bestand, titel en omschrijving voor zoekmachines. */
const PAGINAS = [
    'home' => ['index.html', 'index.html', ['Vraag en aanbod van SAP-consultants', 'SAP requests and consultants'], ['In de SAP Expert Base komen vraag en aanbod van SAP-consultancy bij elkaar. Plaatsen is gratis: no cure, no pay.', 'The SAP Expert Base brings SAP requests and consultants together. Posting is free: no cure, no pay.']],
    'vraag' => ['vraag.html', 'requests.html', ['Vraag', 'Requests'], ['De actuele vraag naar SAP-consultants.', 'Current requests for SAP consultants.']],
    'aanbod' => ['aanbod.html', 'consultants.html', ['Aanbod', 'Consultants'], ['Het actuele aanbod van SAP-consultants, per module en branche.', 'SAP consultants currently available, by module and industry.']],
    'bedrijven' => ['bedrijven.html', 'companies.html', ['Bedrijven', 'Companies'], ['Bedrijven die gespecialiseerd zijn in SAP-implementaties.', 'Companies that specialise in SAP implementations.']],
    'zoeken' => ['zoeken.html', 'search.html', ['Zoek en vind', 'Search and find'], ['Zoeken in de SAP Expert Base.', 'Search the SAP Expert Base.']],
    'zoek-module' => ['zoeken-module.html', 'search-module.html', ZOEK['zoek-module'], ['SAP-consultants zoeken per module.', 'Search SAP consultants by module.']],
    'zoek-branche' => ['zoeken-branche.html', 'search-industry.html', ZOEK['zoek-branche'], ['SAP-consultants zoeken per Industry Solution of branche.', 'Search SAP consultants by Industry Solution.']],
    'zoek-opdracht' => ['zoeken-opdracht.html', 'search-assignment.html', ZOEK['zoek-opdracht'], ['Een nieuwe SAP-baan of SAP-opdracht zoeken.', 'Search for a new SAP job or assignment.']],
    'zoek-bedrijf' => ['zoeken-bedrijf.html', 'search-company.html', ZOEK['zoek-bedrijf'], ['SAP-bedrijven zoeken per Industry Solution of branche.', 'Search SAP companies by Industry Solution.']],
    'zoek-tekst' => ['zoeken-tekst.html', 'search-text.html', ZOEK['zoek-tekst'], ['Zoeken op woorden in de SAP Expert Base.', 'Search for words in the SAP Expert Base.']],
    'links' => ['links.html', 'links.html', ['Links', 'Links'], ['Interessante SAP-sites.', 'Interesting SAP sites.']],
    'diensten' => ['diensten.html', 'services.html', ['Diensten', 'Services'], ['Diensten, voorwaarden en contactgegevens van Available Consultancy.', 'Services, terms and contact details of Available Consultancy.']],
    'voorwaarden' => ['voorwaarden.html', null, ['Algemene voorwaarden', ''], ['Algemene voorwaarden van Available Consultancy.', '']],
    'privacy' => ['privacy.html', 'privacy.html', ['Privacyverklaring', 'Privacy statement'], ['Welke gegevens de SAP Expert Base bewaart, waarom, en wat uw rechten zijn.', 'Which details the SAP Expert Base keeps, why, and what your rights are.']],
    'nieuwe-vraag' => ['nieuwe-vraag.html', 'new-request.html', ['Nieuwe vraag', 'New request'], ['Plaats gratis een vraag naar een SAP-consultant.', 'Post a request for an SAP consultant, free of charge.']],
    'nieuw-aanbod' => ['nieuw-aanbod.html', 'new-profile.html', ['Nieuw aanbod', 'New profile'], ['Schrijf u gratis in als SAP-consultant.', 'Register as an SAP consultant, free of charge.']],
    'nieuw-bedrijf' => ['nieuw-bedrijf.html', 'new-company.html', ['Nieuw bedrijf', 'New company'], ['Schrijf uw bedrijf in bij de SAP Expert Base.', 'Add your company to the SAP Expert Base.']],
    'aanbod-op-vraag' => ['aanbod-op-vraag.html', 'respond.html', ['Aanbod op vraag', 'Respond to a request'], ['Reageer op een vraag uit de SAP Expert Base.', 'Respond to a request in the SAP Expert Base.']],
    'gevonden' => ['gevonden.html', 'found.html', ['Gevonden', 'Consultant found'], ['Laat weten welke consultant u gevonden heeft.', 'Tell us which consultant you have found.']],
];
const MENU = ['home' => ['Home', 'Home'], 'vraag' => ['Vraag', 'Requests'], 'aanbod' => ['Aanbod', 'Consultants'], 'bedrijven' => ['Bedrijven', 'Companies'],
    'zoeken' => ['Zoeken', 'Search'], 'links' => ['Links', 'Links'], 'diensten' => ['Diensten', 'Services']];
const NIEUW = ['nieuwe-vraag' => ['Nieuwe vraag', 'New request'], 'nieuw-aanbod' => ['Nieuw aanbod', 'New profile'], 'nieuw-bedrijf' => ['Nieuw bedrijf', 'New company']];
/* Pagina's die in het menu onder een ander onderdeel vallen. */
const ONDER = ['zoek-module' => 'zoeken', 'zoek-branche' => 'zoeken', 'zoek-opdracht' => 'zoeken', 'zoek-bedrijf' => 'zoeken', 'zoek-tekst' => 'zoeken',
    'voorwaarden' => 'diensten', 'privacy' => 'diensten', 'aanbod-op-vraag' => 'vraag', 'gevonden' => 'aanbod'];
const PIJL = ['eerste' => 'M5 4v12M15 4l-6 6 6 6', 'vorige' => 'm13 4-6 6 6 6', 'volgende' => 'm7 4 6 6-6 6', 'laatste' => 'M15 4v12M5 4l6 6-6 6'];

/* Plakt voor elk onderdeel van een lijst een stuk HTML achter elkaar. */
function elk(iterable $lijst, callable $maak): string
{
    $uit = '';
    foreach ($lijst as $sleutel => $waarde) {
        $uit .= $maak($waarde, $sleutel);
    }
    return $uit;
}

function kort(string $code): string
{
    return $code === 'S4' ? 'S/4' : $code;
}

final class Paginas
{
    private string $taal = 'nl';
    /** Module naar naam, en module naar groep. */
    private array $module = [];
    private array $groep = [];
    /** Kenmerk per bestand, zie versie(). */
    private array $kenmerk = [];

    /** De lijsten komen uit Opslag::voor_site(); elke regel heeft een id, voorbeeld (ja/nee) en de velden uit VELDEN in omzetten.php. */
    public function __construct(private array $vraag, private array $aanbod, private array $bedrijven)
    {
        foreach (GROEPEN as $g => [, $modules]) {
            $this->module += $modules;
            $this->groep += array_fill_keys(array_keys($modules), $g);
        }
    }

    /** Alle pagina's, als bestandsnaam => HTML. */
    public function alle(): array
    {
        $uit = [];
        foreach (['nl', 'en'] as $i => $this->taal) {
            foreach (PAGINAS as $sleutel => $namen) {
                if ($namen[$i]) {
                    $uit[($i ? 'en/' : '') . $namen[$i]] = $this->pagina($sleutel);
                }
            }
        }
        return $uit;
    }

    // ---------- Taal en links ----------
    private function t(string $nl, string $en): string
    {
        return $this->taal === 'nl' ? $nl : $en;
    }

    /** Tekst in de huidige taal. Namen die in beide talen gelijk zijn staan er één keer; zonder Engels staat er Nederlands. */
    private function zin(string|array $w): string
    {
        return is_string($w) ? $w : $this->t($w[0], $w[1] ?: $w[0]);
    }

    /** Hetzelfde als zin(), klaar om in de HTML te zetten. */
    private function k(string|array $w): string
    {
        return htmlspecialchars($this->zin($w), ENT_NOQUOTES | ENT_SUBSTITUTE);
    }

    private function naar(string $sleutel): string
    {
        [$nl, $en] = PAGINAS[$sleutel];
        return $this->t($nl, $en ?? "../$nl");
    }

    /** Zelfde pagina in de andere taal. */
    private function anders(string $sleutel): string
    {
        [$nl, $en] = PAGINAS[$sleutel];
        return $this->t('en/' . ($en ?? PAGINAS['diensten'][1]), "../$nl");
    }

    private function a(string $sleutel, string $tekst, string $vraag = ''): string
    {
        return "<a href=\"{$this->naar($sleutel)}$vraag\">$tekst</a>";
    }

    private function knop(string $sleutel, string $tekst, string $vraag = '', string $klasse = ''): string
    {
        return "<a class=\"knop$klasse\" href=\"{$this->naar($sleutel)}$vraag\">$tekst</a>";
    }

    private function mail(string $tekst = EMAIL, string $onderwerp = '', string $klasse = ''): string
    {
        return '<a data-mail' . ($klasse ? " class=$klasse" : '') . ' href="mailto:' . EMAIL . ($onderwerp ? '?subject=' . rawurlencode($onderwerp) : '') . "\">$tekst</a>";
    }

    private function telefoon(): string
    {
        $rest = substr(TELEFOON, 1);
        return '<a href="tel:+31' . str_replace(' ', '', $rest) . '">' . $this->t(TELEFOON, "+31 $rest") . '</a>';
    }

    // ---------- Van gegevens naar tekst ----------
    /** '2027-03' wordt maart 2027. */
    private function maandjaar(string $jm): string
    {
        return match ($jm) {
            '' => $this->t('In overleg', 'By arrangement'),
            'direct' => $this->t('Per direct', 'Immediately'),
            default => MAANDEN[$this->taal][(int) substr($jm, 5) - 1] . ' ' . substr($jm, 0, 4),
        };
    }

    /** Voor midden in een zin: vanaf maart 2027, per direct of in overleg. */
    private function vanaf(string $jm): string
    {
        return ctype_digit(substr($jm, 0, 4)) ? $this->t('vanaf ', 'from ') . $this->maandjaar($jm) : lcfirst($this->maandjaar($jm));
    }

    private function beschikbaar(array $d): string
    {
        return $this->t('Beschikbaar ', 'Available ') . $this->vanaf($d['van']);
    }

    private function plaats_vanaf(array $d): string
    {
        return implode(', ', array_filter([$this->zin($d['plaats']), $this->vanaf($d['van'])]));
    }

    /** Gegevens voor in een scripttag. */
    private function als_json(array $gegevens): string
    {
        return json_encode($gegevens, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Fulltime of parttime; bij een inzending staat het aantal dagen er niet altijd bij. */
    private function voltijd(array $d): string
    {
        return match ($d['inzet']) {
            '' => $this->t('In overleg', 'By arrangement'),
            'fulltime', '5' => $this->t('Fulltime', 'Full-time'),
            default => $this->t('Parttime', 'Part-time'),
        };
    }

    private function dagen(array $d): string
    {
        $n = $d['inzet'];
        return ctype_digit($n) ? $this->t("$n dag" . ($n === '1' ? '' : 'en') . ' per week', "$n day" . ($n === '1' ? '' : 's') . ' a week') : $this->voltijd($d);
    }

    private function vormen(array $d): string
    {
        $namen = array_map(fn($v) => lcfirst($this->k(VORMEN[$v])), $d['vorm']);
        $laatste = array_pop($namen) ?? '';
        return $namen ? implode(', ', $namen) . $this->t(' of ', ' or ') . $laatste : $laatste;
    }

    private function aanvragen(int $n): string
    {
        return $this->t("$n aanvra" . ($n === 1 ? 'ag' : 'gen'), "$n request" . ($n === 1 ? '' : 's'));
    }

    private function tel(array $lijst, string $veld, string $waarde): int
    {
        return count(array_filter($lijst, fn($d) => in_array($waarde, $d[$veld], true)));
    }

    // ---------- Bouwstenen ----------
    /** Bovenkant van elke pagina: links de titel, rechts de uitleg. De eerste alinea is groter. */
    private function opening(string $kop, array $alineas, string $extra = ''): string
    {
        $tekst = elk($alineas, fn($x, $i) => ($i ? '<p>' : '<p class=lead>') . "$x</p>");
        return "<section class=\"opening\"><h1>$kop</h1><div>$tekst$extra</div></section>\n";
    }

    /** De modulecodes als labels in de kleur van hun groep; de volledige naam staat in de titel. */
    private function codes(array $modules): string
    {
        return '<span class="codes">' . elk($modules, fn($c) => "<abbr class=\"g-{$this->groep[$c]}\" title=\"" . htmlspecialchars($this->module[$c]) . '">' . kort($c) . '</abbr>') . '</span>';
    }

    /** Overzicht van alle modules, in de groepen en volgorde van de oude homepage. Elke tegel is een gewone link. */
    private function bord(string $doel, array $bron): string
    {
        return '<div class="bord">' . elk(GROEPEN, function ($groep, $g) use ($doel, $bron) {
            $tegels = elk($groep[1], function ($naam, $c) use ($doel, $bron) {
                // De naam onder de code, zonder de code tussen haakjes; ABAP heeft geen langere naam.
                $onder = $c === $naam ? '' : $this->k(preg_replace('/ \(.*/', '', $naam));
                return "<li><a class=\"tegel\" href=\"{$this->naar($doel)}?module=$c\" data-module=\"$c\"><b>" . kort($c) . "</b><i>{$this->tel($bron, 'modules', $c)}</i><span>$onder</span></a></li>";
            });
            return "<div class=\"g-$g\"><h3>{$this->k($groep[0])}</h3><ul>$tegels</ul></div>\n";
        }) . '</div>';
    }

    private function branchelijst(string $doel, array $bron): string
    {
        return '<ul class="branches">' . elk(BRANCHES, fn($n, $b) => "<li>{$this->a($doel, $this->k($n), "?branche=$b")}<span class=\"tel\">{$this->tel($bron, 'branches', $b)}</span></li>") . '</ul>';
    }

    private function branchewiel(string $doel, array $bron): string
    {
        [$een, $meer] = $doel === 'aanbod' ? ['consultant', 'consultants'] : [$this->t('bedrijf', 'company'), $this->t('bedrijven', 'companies')];
        return wiel($this->naar($doel), 'Industry Solutions', function ($b) use ($bron, $een, $meer) {
            $n = $this->tel($bron, 'branches', $b);
            return "$n " . ($n === 1 ? $een : $meer);
        });
    }

    /** De regel die zegt dat een lijst uit voorbeelden bestaat. Bij echte gegevens staat hij er niet. */
    private function voorbeeld(array $bron, string $tekst = ''): string
    {
        $tekst = $tekst ?: $this->t('Voorbeeldgegevens. Hier komt de actuele lijst.', 'Sample data. The live list will appear here.');
        return in_array(true, array_column($bron, 'voorbeeld'), true) ? "<p class=\"voorbeeld\">$tekst</p>\n" : '';
    }

    private function feiten(array $paren): string
    {
        return '<dl class="feiten">' . elk($paren, fn($p) => $p[1] === '' ? '' : "<div><dt>$p[0]</dt><dd>$p[1]</dd></div>") . '</dl>';
    }

    /** Eén regel in een tabel met daaronder de details; het script klapt ze open en dicht. */
    private function rij(array $d, array $cellen, string $detail): string
    {
        $data = elk(['module' => 'modules', 'branche' => 'branches', 'vorm' => 'vorm'], fn($veld, $naam) => isset($d[$veld]) ? " data-$naam=\"" . implode(' ', $d[$veld]) . '"' : '');
        $cel = elk($cellen, fn($c) => "<td data-kop=\"$c[0]\">$c[1]</td>");
        $breed = count($cellen) + 2;
        return <<<HTML
<tbody data-id="{$d['id']}"$data>
<tr class="rij"><th scope="row">{$d['id']}</th><td><button type="button" aria-expanded="true">{$this->k($d['titel'])}</button></td>$cel</tr>
<tr class="detail"><td colspan="$breed"><div>$detail</div></td></tr>
</tbody>

HTML;
    }

    private function modulenamen(array $d): array
    {
        return ['Modules', implode('<br>', array_map(fn($m) => $this->k($this->module[$m]), $d['modules']))];
    }

    private function branchenamen(array $d): array
    {
        return [$this->t('Branches', 'Industries'), implode(', ', array_map(fn($b) => $this->k(BRANCHES[$b]), $d['branches']))];
    }

    private function rij_vraag(array $d): string
    {
        $periode = $d['tot'] ? "{$this->maandjaar($d['van'])} {$this->t('tot en met', 'to the end of')} {$this->maandjaar($d['tot'])}" : $this->vanaf($d['van']);
        $detail = "<div class=\"verhaal\"><p>{$this->k($d['tekst'])}</p>{$this->knop('aanbod-op-vraag', $this->t('Reageer op deze vraag', 'Respond to this request'), "?id={$d['id']}")}</div>"
            . $this->feiten([[$this->t('Periode', 'Period'), $periode], [$this->t('Inzet', 'Time'), $this->dagen($d)], [$this->t('Dienstverband', 'Contract'), $this->vormen($d)], $this->modulenamen($d), $this->branchenamen($d)]);
        return $this->rij($d, [['Modules', $this->codes($d['modules'])], [$this->t('Locatie', 'Location'), $this->k($d['plaats'])], [$this->t('Vanaf', 'From'), $this->maandjaar($d['van'])]], $detail);
    }

    private function rij_aanbod(array $d): string
    {
        $projecten = elk($d['projecten'], fn($p) => "<li>{$this->k($p)}</li>");
        $projecten = $projecten ? "<h3>{$this->t('Recente projecten', 'Recent projects')}</h3><ul>$projecten</ul>" : "<p>{$this->k($d['titel'])}</p>";
        $detail = "<div class=\"verhaal\">$projecten{$this->knop('gevonden', $this->t('Ik heb interesse', 'I am interested'), "?id={$d['id']}")}</div>"
            . $this->feiten([$this->modulenamen($d), $this->branchenamen($d), [$this->t('Inzet', 'Time'), $this->dagen($d)], [$this->t('Dienstverband', 'Contract'), $this->vormen($d)],
                [$this->t('Gecertificeerd', 'Certified'), $this->k($d['cert'])], [$this->t('Opleiding', 'Education'), $this->k($d['opleiding'])]]);
        return $this->rij($d, [['Modules', $this->codes($d['modules'])], [$this->t('Ervaring', 'Experience'), $this->k(ERVARING[$d['ervaring']] ?? NIET)],
            [$this->t('Beschikbaar', 'Available'), $this->maandjaar($d['van'])], [$this->t('Inzetbaar', 'Time'), $this->voltijd($d)]], $detail);
    }

    private function homepage(array $d): string
    {
        if (!$d['web']) {
            return $this->t('Op aanvraag', 'On request');
        }
        $web = htmlspecialchars($d['web']);
        $naam = preg_replace('/\./', '.<wbr>', $web, 1);
        return $d['voorbeeld'] ? $naam : "<a href=\"https://$web\" rel=\"noopener nofollow\">$naam</a>";
    }

    private function rij_bedrijf(array $d): string
    {
        $onderwerp = $this->t("Contact met bedrijf {$d['id']}", "Contact with company {$d['id']}");
        $detail = "<div class=\"verhaal\"><p>{$this->k($d['tekst'])}</p>{$this->mail($this->t('Vraag contact aan', 'Ask for contact details'), $onderwerp, 'knop')}</div>"
            . $this->feiten([$this->branchenamen($d), $this->modulenamen($d)]);
        return $this->rij($d, [[$this->t('Plaats', 'Location'), $this->k($d['plaats'])], [$this->t('Aantal', 'Size'), $this->k(AANTALLEN[$d['aantal']] ?? NIET)],
            ['Partner', str_replace('iepartner', 'ie&shy;partner', $this->k(PARTNERS[$d['partner']] ?? NIET))], ['Homepage', $this->homepage($d)]], $detail);
    }

    private function keuzelijst(string $naam, string $label, array $paren, string $alles): string
    {
        return "<label class=\"keuze\">$label<select data-filter=\"$naam\"><option value=\"\">$alles</option>" . elk($paren, fn($n, $w) => "<option value=\"$w\">{$this->k($n)}</option>") . '</select></label>';
    }

    private function f_vorm(): string
    {
        return $this->keuzelijst('vorm', $this->t('Dienstverband', 'Contract'), VORMEN, $this->t('Alle vormen', 'All types'));
    }

    private function f_branche(): string
    {
        return $this->keuzelijst('branche', $this->t('Branche', 'Industry'), BRANCHES, $this->t('Alle branches', 'All industries'));
    }

    /** Filter op module: dezelfde gekleurde codes, als keuzerondjes. */
    private function modulestrook(): string
    {
        $vak = elk($this->module, function ($naam, $c) {
            $n = htmlspecialchars($naam);
            return "<label class=\"g-{$this->groep[$c]}\" title=\"$n\"><input type=\"radio\" name=\"module\" value=\"$c\" aria-label=\"$n\"><span>" . kort($c) . '</span></label>';
        });
        return "<fieldset class=\"strook\" data-filter=\"module\"><legend>Module</legend><div><label><input type=\"radio\" name=\"module\" value=\"\" checked><span>{$this->t('Alle', 'All')}</span></label>$vak</div></fieldset>";
    }

    private function lijst(array $koppen, array $bron, callable $rij, string $filter, string $een, string $meer, string $leeg, string $detail): string
    {
        $blad = ['eerste' => $this->t('Eerste bladzijde', 'First page'), 'vorige' => $this->t('Vorige bladzijde', 'Previous page'),
            'volgende' => $this->t('Volgende bladzijde', 'Next page'), 'laatste' => $this->t('Laatste bladzijde', 'Last page')];
        $bladknoppen = elk(PIJL, fn($d, $b) => "<button type=\"button\" data-blad=\"$b\" aria-label=\"$blad[$b]\"><svg viewBox=\"0 0 20 20\"><path d=\"$d\"/></svg></button>");
        $kop = elk(['ID', ...$koppen], fn($x) => "<th scope=\"col\">$x</th>");
        $rijen = elk($bron, $rij);
        $per = PER_BLAD;
        return <<<HTML
<section class="lijst" data-lijst data-per="$per" data-een="$een" data-meer="$meer" data-voor="{$this->t('voor', 'for')}">
  <div class="filters">{$this->modulestrook()}$filter</div>
  <div class="lijst-top"><h2 class="stand" aria-live="polite"></h2>{$this->voorbeeld($bron)}</div>
  <table>
<thead><tr>$kop</tr></thead>
$rijen</table>
  <div class="leeg" hidden><p>$leeg</p><button class="tekstknop" type="button" data-wis>{$this->t('Toon alles', 'Show all')}</button></div>
  <div class="lijst-onder">
    <form class="op-id" data-op-id novalidate>
      <label for="id">$detail</label>
      <div><input id="id" inputmode="numeric" autocomplete="off" aria-describedby="id-fout" placeholder="ID"><button class="knop" type="submit">Details</button><button class="tekstknop" type="reset">{$this->t('Opnieuw', 'Clear')}</button></div>
      <p class="fout" id="id-fout" role="alert" hidden></p>
    </form>
    <nav class="bladeren" aria-label="{$this->t('Bladzijden', 'Pages')}" hidden><span data-bladstand></span>$bladknoppen</nav>
  </div>
</section>

HTML;
    }

    // ---------- Formulieren ----------
    private function veld(string $naam, string $label, string $soort = 'text', string $auto = 'off', string $verplicht = '', int $rijen = 0, string $hulp = '', bool $breed = false, string $kop = ''): string
    {
        $ids = implode(' ', array_filter([$hulp ? "hulp-$naam" : '', $verplicht ? "fout-$naam" : '']));
        $extra = ($ids ? " aria-describedby=\"$ids\"" : '') . ($verplicht ? ' required' : '');
        return '<div class="veld' . ($breed || $rijen ? ' breed' : '') . ($verplicht ? ' moet' : '') . '" data-regel' . ($kop ? " data-kop=\"$kop\"" : '') . "><label for=\"$naam\">$label</label>"
            . ($hulp ? "<p class=\"hulp\" id=\"hulp-$naam\">$hulp</p>" : '')
            . ($rijen ? "<textarea id=\"$naam\" name=\"$naam\" rows=\"$rijen\"$extra></textarea>" : "<input id=\"$naam\" name=\"$naam\" type=\"$soort\" autocomplete=\"$auto\"$extra>")
            . ($verplicht ? "<p class=\"fout\" id=\"fout-$naam\" hidden>$verplicht</p>" : '') . "</div>\n";
    }

    /** Aankruisvakjes of keuzerondjes; $keuzes is waarde => naam. */
    private function keus(string $naam, string $label, array $keuzes, string $soort = 'checkbox', string $verplicht = '', string $kop = '', bool $raster = false): string
    {
        $vak = elk($keuzes, fn($n, $w) => '<label' . (isset($this->groep[$w]) ? " class=g-{$this->groep[$w]}" : '') . "><input type=\"$soort\" name=\"$naam\" value=\"$w\"><span>{$this->k($n)}</span></label>");
        return '<fieldset class="veld breed' . ($verplicht ? ' moet' : '') . '" data-regel' . ($kop ? " data-kop=\"$kop\"" : '') . "><legend>$label</legend><div class=\"vakjes" . ($raster ? ' raster' : '') . "\">$vak</div>"
            . ($verplicht ? "<p class=\"fout\" id=\"fout-$naam\" hidden>$verplicht</p>" : '') . "</fieldset>\n";
    }

    private function deel(string $kop, string $velden, string $uitleg = ''): string
    {
        return "<section class=\"deel\"><div><h2>$kop</h2>" . ($uitleg ? "<p>$uitleg</p>" : '') . "</div><div class=\"velden\">\n$velden</div></section>\n";
    }

    private function v_email(): string
    {
        return $this->veld('email', 'E-mail', 'email', 'email', $this->t('Vul een geldig e-mailadres in.', 'Enter a valid email address.'));
    }

    private function v_adres(string $plaats): string
    {
        return $this->veld('adres', $this->t('Adres', 'Address'), auto: 'street-address') . $this->veld('postcode', 'Postcode', auto: 'postal-code') . $this->veld('plaats', $plaats, auto: 'address-level2')
            . $this->veld('telefoon', $this->t('Telefoon', 'Phone'), 'tel', 'tel');
    }

    private function v_vorm(string $label): string
    {
        return $this->keus('vorm', $label, VORMEN, kop: $this->t('Dienstverband', 'Contract'));
    }

    private function v_branches(): string
    {
        return $this->keus('branches', $this->t('In welke branches (Industry Solutions) heeft u ervaring?', 'Which industries (Industry Solutions) do you have experience in?'), BRANCHES, kop: $this->t('Branches', 'Industries'), raster: true);
    }

    private function bedrijfsgegevens(): string
    {
        return $this->deel($this->t('Bedrijfsgegevens', 'Company details'),
            $this->veld('bedrijf', $this->t('Bedrijf', 'Company'), auto: 'organization', verplicht: $this->t('Vul de naam van het bedrijf in.', 'Enter the company name.'))
            . $this->veld('contactpersoon', $this->t('Contactpersoon', 'Contact person'), auto: 'name', verplicht: $this->t('Vul uw naam in.', 'Enter your name.'))
            . $this->v_adres($this->t('Plaats', 'City')) . $this->veld('homepage', 'Homepage', auto: 'url') . $this->v_email());
    }

    private function persoonlijk(string $uitleg): string
    {
        return $this->deel($this->t('Persoonlijke gegevens', 'Personal details'),
            $this->veld('naam', $this->t('Naam', 'Name'), auto: 'name', verplicht: $this->t('Vul uw naam in.', 'Enter your name.'))
            . $this->veld('bedrijf', $this->t('Bedrijf, als u dat heeft', 'Company, if any'), auto: 'organization', kop: $this->t('Bedrijf', 'Company'))
            . $this->v_adres($this->t('Woonplaats', 'City')) . $this->v_email(), $uitleg);
    }

    private function project(int $n): string
    {
        return $this->veld("project$n", "Project $n")
            . $this->veld("periode$n", $this->t('Gedurende', 'Period'), hulp: $this->t('Bijvoorbeeld maart 2024 tot juni 2026', 'For example March 2024 to June 2026'), kop: $this->t("Periode project $n", "Period of project $n"))
            . $this->veld("werk$n", $this->t('Werkzaamheden', 'Work done'), rijen: 3, kop: $this->t("Werkzaamheden project $n", "Work on project $n"));
    }

    private function profielvelden(string $oneliner): string
    {
        $nieuw = GROEPEN['nieuw'][1];
        return $this->deel($this->t('Algemene gegevens', 'General details'),
                $this->veld('oneliner', 'One-liner', verplicht: $this->t('Vat in één regel samen wat u doet.', 'Sum up what you do in one line.'), hulp: $oneliner, breed: true)
                . $this->keus('modules', $this->t('In welke modules heeft u ervaring?', 'Which modules do you have experience with?'), array_diff_key($this->module, $nieuw), verplicht: $this->t('Kies minstens één module.', 'Choose at least one module.'), kop: 'Modules', raster: true)
                . $this->v_branches()
                . $this->keus('nieuw', $this->t('In welke nieuwe producten heeft u ervaring?', 'Which new products do you have experience with?'), $nieuw, kop: $this->t('Nieuwe producten', 'New products'), raster: true))
            . $this->deel($this->t('Beschikbaarheid en ervaring', 'Availability and experience'),
                $this->veld('beschikbaar', $this->t('Per wanneer bent u beschikbaar?', 'When are you available?'), kop: $this->t('Beschikbaar', 'Available'))
                . $this->keus('inzet', $this->t('Hoeveel wilt u werken?', 'How much do you want to work?'), ['parttime' => ['Parttime', 'Part-time'], 'fulltime' => ['Fulltime', 'Full-time']], 'radio', kop: $this->t('Inzetbaar', 'Time'))
                . $this->v_vorm($this->t('Naar wat voor dienstverband bent u op zoek?', 'What type of contract are you looking for?'))
                . $this->keus('ervaring', $this->t('Hoeveel jaar ervaring heeft u met SAP?', 'How many years of SAP experience do you have?'), ERVARING, 'radio', kop: $this->t('Ervaring met SAP', 'SAP experience'))
                . $this->keus('certificaat', $this->t('Bent u door SAP gecertificeerd?', 'Are you certified by SAP?'), ['ja' => ['Ja', 'Yes'], 'nee' => ['Nee', 'No']], 'radio', kop: $this->t('Gecertificeerd', 'Certified'))
                . $this->veld('gebied', $this->t('Zo ja, voor welk gebied en welke release?', 'If so, for which area and release?'), kop: $this->t('Certificaat', 'Certificate')))
            . $this->deel($this->t('Projecten', 'Projects'),
                "{$this->project(1)}<details class=\"breed meer\"><summary>{$this->t('Nog twee projecten toevoegen', 'Add two more projects')}</summary><div class=\"velden\">{$this->project(2)}{$this->project(3)}</div></details>\n",
                $this->t('Het meest recente project eerst.', 'Most recent project first.'))
            . $this->deel($this->t('Opleiding', 'Education'),
                $this->veld('cursussen', $this->t('Gevolgde SAP-cursussen', 'SAP courses taken'), rijen: 3) . $this->veld('opleiding', $this->t('Gevolgde opleiding', 'Education'), rijen: 3));
    }

    /** De vinkjes onder elk formulier. De links openen in een nieuw tabblad, zodat het ingevulde formulier blijft staan. */
    private function akkoord(string $soort): string
    {
        $a = fn(string $sleutel, string $tekst) => "<a href=\"{$this->naar($sleutel)}\" target=\"_blank\">$tekst</a>";
        $teksten = [
            'privacy' => $this->t("de {$a('privacy', 'privacyverklaring')}", "the {$a('privacy', 'privacy statement')}"),
            'voorwaarden' => $this->t("de {$a('voorwaarden', 'algemene voorwaarden')}", "the {$a('voorwaarden', 'terms and conditions')} (in Dutch)"),
            'delen' => $soort === 'reactie'
                ? $this->t('het delen van mijn persoonlijke gegevens met de opdrachtgever', 'sharing my personal details with the client')
                : $this->t('het delen van mijn persoonlijke gegevens met eventuele geïnteresseerde bedrijven', 'sharing my personal details with companies that may be interested'),
        ];
        $vakjes = elk(AKKOORD[$soort], fn($w) => "<label><input type=\"checkbox\" name=\"akkoord\" value=\"$w\" required><span>$teksten[$w]</span></label>");
        return $this->deel($this->t('Akkoord', 'Agreement'), '<fieldset class="veld breed moet akkoord" data-regel data-kop="' . $this->t('Akkoord met', 'Agreed to') . '" aria-describedby="fout-akkoord"><legend>'
            . $this->t('Door het versturen van dit formulier ga ik akkoord met:', 'By sending this form I agree to:') . "</legend><div class=\"vakjes\">$vakjes</div><p class=\"fout\" id=\"fout-akkoord\" hidden>"
            . $this->t('Zet alle vinkjes om het formulier te versturen.', 'Tick every box to send the form.') . "</p></fieldset>\n");
    }

    private function formulier(string $soort, string $onderwerp, string $delen): string
    {
        $klaar = $this->t('Uw e-mailprogramma opent met de ingevulde gegevens. Gebeurt er niets? Kopieer dan de tekst en mail die naar',
            'Your email program opens with the details filled in. Nothing happening? Copy the text and email it to');
        return <<<HTML
<form id="formulier" data-soort="$soort" data-onderwerp="$onderwerp" novalidate>
<p class="uitleg">{$this->t('Velden met een sterretje zijn verplicht.', 'Fields with an asterisk are required.')}</p>
$delen{$this->akkoord($soort)}<div class="verstuur"><button class="knop" type="submit">{$this->t('Verstuur', 'Send')}</button><button class="tekstknop" type="reset">{$this->t('Opnieuw', 'Clear')}</button></div>
<div class="klaar" id="klaar" tabindex="-1" hidden><p data-klaar>$klaar {$this->mail()}.</p><button type="button" class="knop licht" id="kopieer">{$this->t('Kopieer de tekst', 'Copy the text')}</button></div>
<div hidden><label>{$this->t('Dit veld leeg laten', 'Leave this field empty')}<input name="leeglaten" tabindex="-1" autocomplete="off"></label></div>
</form>

HTML;
    }

    // ---------- Voorpagina ----------
    /** Zoeken op tekst; werkt ook zonder script, want het is een gewoon formulier naar de zoekpagina. */
    private function zoekbalk(): string
    {
        return "<form class=\"zoekbalk\" role=\"search\" action=\"{$this->naar('zoek-tekst')}\"><label for=\"zoek\">{$this->t('Of zoek op tekst', 'Or search by text')}</label>{$this->zoekveld()}</form>";
    }

    private function zoekveld(): string
    {
        return "<input id=\"zoek\" name=\"zoek\" type=\"search\" autocomplete=\"off\" placeholder=\"{$this->t('Bijvoorbeeld FI AND Eindhoven', 'For example FI AND Eindhoven')}\"><button class=\"knop\" type=\"submit\">{$this->t('Vind', 'Find')}</button>";
    }

    /** Het moduleoverzicht met ernaast de uitslag. Zonder script zijn de tegels gewone links naar de lijst. */
    private function vinder(): string
    {
        $items = fn($bron, $bij) => array_map(fn($d) => ['id' => $d['id'], 'titel' => $this->zin($d['titel']), 'modules' => $d['modules'], 'bij' => $bij($d)], $bron);
        $alle = $this->t('Bekijk in de lijst', 'View in the list');
        $soorten = [
            'aanbod' => ['kies' => 'Consultants', 'zin' => $this->t('Consultants voor', 'Consultants for'), 'alle' => $alle,
                'leeg' => $this->t('Op dit moment staat er geen consultant voor deze module in de lijst.', 'There is no consultant for this module in the list right now.'),
                'doe' => $this->t('Plaats een nieuwe vraag', 'Post a new request'), 'doeurl' => $this->naar('nieuwe-vraag'), 'items' => $items($this->aanbod, $this->beschikbaar(...))],
            'vraag' => ['kies' => $this->t('Opdrachten', 'Assignments'), 'zin' => $this->t('Opdrachten in', 'Assignments in'), 'alle' => $alle,
                'leeg' => $this->t('Op dit moment is er geen vraag naar deze module.', 'There is no request for this module right now.'),
                'doe' => $this->t('Schrijf u gratis in', 'Register for free'), 'doeurl' => $this->naar('nieuw-aanbod'), 'items' => $items($this->vraag, $this->plaats_vanaf(...))],
            'bedrijven' => ['kies' => $this->t('Bedrijven', 'Companies'), 'zin' => $this->t('Bedrijven voor', 'Companies for'), 'alle' => $alle,
                'leeg' => $this->t('Op dit moment staat er geen bedrijf voor deze module in de lijst.', 'There is no company for this module in the list right now.'),
                'doe' => $this->t('Registreer uw bedrijf', 'Register your company'), 'doeurl' => $this->naar('nieuw-bedrijf'), 'items' => $items($this->bedrijven, fn($d) => $this->zin($d['plaats']))],
        ];
        foreach ($soorten as $s => $_) {
            $soorten[$s]['url'] = $this->naar($s);
        }
        $keuzes = elk($soorten, fn($d, $s) => "<label><input type=\"radio\" name=\"soort\" value=\"$s\"" . ($s === 'aanbod' ? ' checked' : '') . "><span>{$d['kies']}</span></label>");
        $zonder = elk($soorten, fn($d, $s) => "<li>{$this->a($s, $d['kies'])}</li>");
        return <<<HTML
<div class="vinder" data-vinder>
<fieldset class="soort"><legend>{$this->t('Ik zoek', 'I am looking for')}</legend><div>$keuzes</div></fieldset>
{$this->bord('aanbod', $this->aanbod)}<div class="uitslag" data-uitslag aria-live="polite"><ul>$zonder</ul></div>
<script type="application/json">{$this->als_json(['soorten' => $soorten, 'namen' => $this->module])}</script>
</div>
HTML;
    }

    /** Zoekt bij een vraag de consultant met de meeste modules en branches gemeen; van elke modulegroep hoogstens één. */
    private function koppels(int $aantal): array
    {
        $uit = [];
        foreach ($this->vraag as $v) {
            [$beste, $meest] = [null, [0, 0]];
            foreach ($this->aanbod as $c) {
                $gelijk = [count(array_intersect($v['modules'], $c['modules'])), count(array_intersect($v['branches'], $c['branches']))];
                if ($gelijk[0] && $gelijk > $meest) {
                    [$beste, $meest] = [$c, $gelijk];
                }
            }
            if ($beste) {
                $uit[$this->groep[$v['modules'][0]]] ??= [$v, $beste, array_values(array_intersect($v['modules'], $beste['modules']))];
            }
        }
        return array_slice(array_values($uit), 0, $aantal);
    }

    /** Een aanvraag en een consultant, verbonden door de modules die ze gemeen hebben. */
    private function koppel(array $paar): string
    {
        [$v, $c, $samen] = $paar;
        $ketting = KETTING;
        return <<<HTML
<a href="{$this->naar('vraag')}?id={$v['id']}"><b>{$this->k($v['titel'])}</b><span>{$this->k($this->plaats_vanaf($v))}</span></a>
<div>$ketting{$this->codes($samen)}</div>
<a href="{$this->naar('aanbod')}?id={$c['id']}"><b>{$this->k($c['titel'])}</b><span>{$this->beschikbaar($c)}</span></a>
HTML;
    }

    /** Twee regels uit een lijst, om op de voorpagina te laten zien wat erachter zit: liefst de aangewezen regels, anders de eerste twee. */
    private function proefje(string $soort, array $bron, int $een = 0, int $twee = 1): string
    {
        $regels = isset($bron[$twee]) ? [$bron[$een], $bron[$twee]] : array_slice($bron, 0, 2);
        return '<ul class="proefje">' . elk($regels, fn($d) => "<li><a href=\"{$this->naar($soort)}?id={$d['id']}\"><b>{$this->k($d['titel'])}</b>{$this->codes(array_slice($d['modules'], 0, 2))}</a></li>") . '</ul>';
    }

    /** De drie dienstverbanden met het aantal aanvragen, als links naar de gefilterde lijst. */
    private function vormlijst(array $namen): string
    {
        return '<ul class="vormlijst">' . elk($namen, fn($n, $v) => "<li><a href=\"{$this->naar('vraag')}?vorm=$v\"><b>{$this->k($n)}</b><span>{$this->aanvragen($this->tel($this->vraag, 'vorm', $v))}</span></a></li>") . '</ul>';
    }

    private function p_home(): string
    {
        $paren = $this->koppels(5);
        $match = elk(array_slice($paren, 0, 1), fn($p) => "<div class=\"match\">{$this->koppel($p)}</div>");
        $rijen = elk(array_slice($paren, 1), fn($p) => "<li>{$this->koppel($p)}</li>");
        $gekoppeld = $rijen ? <<<HTML
<section class="koppels">
  <div class="kopregel"><h2>{$this->t('Wij koppelen vraag aan aanbod', 'We link requests to consultants')}</h2>
  <p>{$this->t('Wat een opdrachtgever zoekt en wie daarbij past: de module is de schakel.', 'What a client needs and who fits the job: the module is the link.')}</p></div>
  <ul>$rijen</ul>
  {$this->voorbeeld([...$this->vraag, ...$this->aanbod], $this->t('Deze aanvragen en consultants zijn voorbeelden.', 'These requests and consultants are samples.'))}</section>


HTML : '';
        return <<<HTML
<section class="held">
<div class="held-kop"><div><h1>{$this->t('Vraag en aanbod van SAP-consultants', 'Where SAP requests meet consultants')}</h1>
<p class="lead">{$this->t('De database met de beste SAP-consultants van Nederland. Schrijf u vandaag nog in, dat is gratis.', 'The database with the best SAP consultants in the Netherlands. Register today, it is free.')}</p>
<div class="acties">{$this->knop('nieuwe-vraag', $this->t('Plaats een vraag', 'Post a request'))}{$this->knop('nieuw-aanbod', $this->t('Schrijf u in', 'Register'), klasse: ' licht')}</div></div>
$match</div>
{$this->vinder()}
<div class="held-voet">{$this->zoekbalk()}{$this->voorbeeld([...$this->vraag, ...$this->aanbod, ...$this->bedrijven], $this->t('De aantallen en namen zijn voorbeelden.', 'The numbers and names are samples.'))}</div>
</section>

<section class="welkom">
  <h2>{$this->t('Welkom bij de SAP Expert Base', 'Welcome to the SAP Expert Base')}</h2>
  <p class="lead">{$this->t("De SAP Expert Base is de plaats op internet waar {$this->a('vraag', 'vraag')} en {$this->a('aanbod', 'aanbod')} van SAP-consultancy bij elkaar komen.",
            "The SAP Expert Base is the place on the internet where {$this->a('vraag', 'requests')} for SAP consultancy and available {$this->a('aanbod', 'consultants')} come together.")}</p>
  <div class="wegen">
    <div><h3>{$this->t('U zoekt een consultant', 'You need a consultant')}</h3><p>{$this->t("Een consultant met de juiste expertise vindt u door te {$this->a('zoek-module', 'zoeken per module')} of {$this->a('zoek-branche', 'per Industry Solution')}. Staat de juiste expertise er niet bij? Laat ons weten wie u zoekt.",
            "To find a consultant with the right expertise, {$this->a('zoek-module', 'search by module')} or {$this->a('zoek-branche', 'by Industry Solution')}. Is the expertise you need not listed? Tell us who you are looking for.")}</p>{$this->knop('nieuwe-vraag', $this->t('Nieuwe vraag', 'New request'), klasse: ' licht')}{$this->proefje('aanbod', $this->aanbod, 3, 5)}</div>
    <div><h3>{$this->t('U bent SAP-consultant', 'You are an SAP consultant')}</h3><p>{$this->t("Bekijk de {$this->a('vraag', 'actuele vraag')} of {$this->a('zoek-opdracht', 'zoek een nieuwe baan of opdracht')}. Met een inschrijving kunnen opdrachtgevers ook u vinden.",
            "View the {$this->a('vraag', 'current requests')} or {$this->a('zoek-opdracht', 'search for a new job or assignment')}. Once you register, clients can find you too.")}</p>{$this->knop('nieuw-aanbod', $this->t('Nieuw aanbod', 'New profile'), klasse: ' licht')}{$this->proefje('vraag', $this->vraag, 3, 6)}</div>
    <div><h3>{$this->t('U heeft een SAP-bedrijf', 'You run an SAP company')}</h3><p>{$this->t("Op de {$this->a('bedrijven', 'bedrijvenpagina')} staan bedrijven die gespecialiseerd zijn in SAP-implementaties. U kunt uw eigen bedrijf registreren.",
            "The {$this->a('bedrijven', 'companies page')} lists companies that specialise in SAP implementations. You can register your own company.")}</p>{$this->knop('nieuw-bedrijf', $this->t('Nieuw bedrijf', 'New company'), klasse: ' licht')}{$this->proefje('bedrijven', $this->bedrijven)}</div>
  </div>
</section>

$gekoppeld<section class="gratis">
  <div><h2>No cure, no pay</h2>
  <p class="lead">{$this->t("Een {$this->a('nieuwe-vraag', 'nieuwe vraag')} of {$this->a('nieuw-aanbod', 'nieuw aanbod')} plaatsen is gratis. Wij vragen pas een bemiddelingsfee als opdrachtgever en consultant het eens zijn.",
            "Posting a {$this->a('nieuwe-vraag', 'new request')} or a {$this->a('nieuw-aanbod', 'new profile')} is free. We only charge a placement fee once client and consultant have reached an agreement.")}</p></div>
  <div><h3>{$this->t('Drie vormen van bemiddeling', 'Three types of placement')}</h3>{$this->vormlijst(VORMEN)}</div>
</section>

<section class="gebieden">
  <div><h2>{$this->t('Bedrijven per Industry Solution', 'Companies by Industry Solution')}</h2>{$this->branchelijst('bedrijven', $this->bedrijven)}</div>
  {$this->branchewiel('bedrijven', $this->bedrijven)}
</section>

<section class="verder">
  <div><h2>{$this->t('Liever persoonlijk contact?', 'Would you rather talk?')}</h2><p class="groot">{$this->telefoon()}</p><p class="groot">{$this->mail()}</p></div>
  <p>{$this->t("Op de {$this->a('links', 'linkspagina')} staan interessante SAP-links. Onze algemene voorwaarden en contactgegevens vindt u op de {$this->a('diensten', 'dienstenpagina')}.",
            "The {$this->a('links', 'links page')} lists interesting SAP links. Our terms and contact details are on the {$this->a('diensten', 'services page')}.")}</p>
</section>

HTML;
    }

    // ---------- Lijsten ----------
    private function p_vraag(): string
    {
        return $this->opening($this->t('Vraag', 'Requests'), [
            $this->t("Hieronder ziet u de actuele vraag van de SAP Expert Base. U kunt ook {$this->a('zoek-opdracht', 'zoeken naar een bepaald type vraag')}.",
                "These are the current requests in the SAP Expert Base. You can also {$this->a('zoek-opdracht', 'search for a specific type of request')}."),
            $this->t("Wilt u reageren op een van deze aanvragen? Gebruik dan het {$this->a('aanbod-op-vraag', 'formulier aanbod op vraag')}. Ook als uw SAP-expertise hier niet gevraagd wordt, kunt u zich kosteloos {$this->a('nieuw-aanbod', 'aanmelden')}.",
                "Would you like to respond to one of these requests? Use the {$this->a('aanbod-op-vraag', 'response form')}. If your SAP expertise is not listed here, you can still {$this->a('nieuw-aanbod', 'register')} free of charge."),
        ], $this->knop('nieuwe-vraag', $this->t('Plaats gratis een nieuwe vraag', 'Post a new request for free')))
            . $this->lijst([$this->t('Gezocht', 'Looking for'), 'Modules', $this->t('Locatie', 'Location'), $this->t('Vanaf', 'From')], $this->vraag, $this->rij_vraag(...), $this->f_vorm(),
                een: $this->t('aanvraag', 'request'), meer: $this->t('aanvragen', 'requests'),
                leeg: $this->t('Er is geen vraag gevonden die aan uw zoekcriteria voldoet.', 'No request matches your search.'),
                detail: $this->t('Voor details van een vraag vult u hier het ID in:', 'For the details of a request, enter its ID here:'));
    }

    private function p_aanbod(): string
    {
        return $this->opening($this->t('Aanbod', 'Consultants'), [
            $this->t("Hieronder ziet u het actuele aanbod van de SAP Expert Base. U kunt ook {$this->a('zoek-module', 'consultants zoeken voor een bepaalde module')}.",
                "These are the consultants currently in the SAP Expert Base. You can also {$this->a('zoek-module', 'search for consultants by module')}."),
            $this->t("Heeft u interesse in een van deze consultants? Laat het ons weten met het {$this->a('gevonden', 'formulier gevonden')}. Staat de juiste expertise er niet bij, plaats dan een {$this->a('nieuwe-vraag', 'nieuwe vraag')}.",
                "Are you interested in one of these consultants? Let us know with the {$this->a('gevonden', 'consultant found form')}. If the expertise you need is not listed, post a {$this->a('nieuwe-vraag', 'new request')}."),
        ], $this->knop('nieuw-aanbod', $this->t('Meld u gratis aan als consultant', 'Register as a consultant for free')))
            . $this->lijst(['One-liner', 'Modules', $this->t('Ervaring', 'Experience'), $this->t('Beschikbaar', 'Available'), $this->t('Inzetbaar', 'Time')], $this->aanbod, $this->rij_aanbod(...), $this->f_branche(),
                een: 'consultant', meer: 'consultants',
                leeg: $this->t('Er is geen consultant gevonden die aan uw zoekcriteria voldoet.', 'No consultant matches your search.'),
                detail: $this->t('Voor details van een consultant vult u hier het ID in:', 'For the details of a consultant, enter the ID here:'));
    }

    private function p_bedrijven(): string
    {
        $aanbevolen = array_slice(array_filter($this->bedrijven, fn($d) => $d['aanbevolen']), 0, 3);
        $logos = elk($aanbevolen, fn($d) => "<li><a href=\"?id={$d['id']}\"><b>{$this->k($d['titel'])}</b><span>{$this->k(PARTNERS[$d['partner']] ?? '')}</span></a></li>");
        return $this->opening($this->t('Bedrijven', 'Companies'), [
            $this->t("Op deze pagina vindt u bedrijven die gespecialiseerd zijn in SAP-implementaties. U kunt ook {$this->a('zoek-bedrijf', 'een bedrijf zoeken per Industry Solution of branche')}.",
                "On this page you will find companies that specialise in SAP implementations. You can also {$this->a('zoek-bedrijf', 'search for a company by Industry Solution')}."),
            $this->t('Zoekt u een goede implementatiepartner? Kijk dan eerst bij de bedrijven die de SAP Expert Base aanbeveelt.', 'Looking for a good implementation partner? Start with the companies recommended by the SAP Expert Base.'),
        ], $this->knop('nieuw-bedrijf', $this->t('Nieuw bedrijf toevoegen', 'Add a new company'))) . <<<HTML
<section class="aanbevolen">
  <h2>{$this->t('Aanbevolen bedrijven', 'Recommended companies')}</h2>
  <ul>$logos<li class="uw"><a href="{$this->naar('nieuw-bedrijf')}"><b>{$this->t('Hier uw logo?', 'Your logo here?')}</b></a></li></ul>
</section>

HTML . $this->lijst([$this->t('Bedrijf', 'Company'), $this->t('Plaats', 'Location'), $this->t('Aantal', 'Size'), 'Partner', 'Homepage'], $this->bedrijven, $this->rij_bedrijf(...), $this->f_branche(),
            een: $this->t('bedrijf', 'company'), meer: $this->t('bedrijven', 'companies'),
            leeg: $this->t('Er is geen bedrijf gevonden dat aan uw zoekcriteria voldoet.', 'No company matches your search.'),
            detail: $this->t('Voor details van een bedrijf vult u hier het ID in:', 'For the details of a company, enter its ID here:'));
    }

    // ---------- Zoeken ----------
    private function zoekpagina(string $sleutel, string $kop, string $uitleg, string $inhoud): string
    {
        $ook = elk(ZOEK, fn($n, $s) => $s === $sleutel ? '' : "<li>{$this->a($s, $this->k($n))}</li>");
        return $this->opening($kop, [$uitleg]) . "$inhoud<section class=\"ook\"><h2>{$this->t('Op een andere manier zoeken', 'Search in another way')}</h2><ul>$ook</ul></section>\n";
    }

    private function p_zoeken(): string
    {
        $rijen = elk([
            [$this->t('Zoeken naar aanbod', 'Search for consultants'), ['zoek-module', 'zoek-branche']],
            [$this->t('Zoeken naar vraag', 'Search for requests'), ['zoek-opdracht']],
            [$this->t('Zoeken naar bedrijven', 'Search for companies'), ['zoek-bedrijf']],
            [$this->t('Op overige manieren zoeken', 'Other ways to search'), ['zoek-tekst']],
        ], fn($g) => "<div><h2>$g[0]</h2><ul>" . elk($g[1], fn($s) => "<li>{$this->a($s, $this->k(ZOEK[$s]))}</li>") . '</ul></div>');
        return $this->opening($this->t('Zoek en vind', 'Search and find'), [
            $this->t('U kunt op verschillende manieren zoeken in de SAP Expert Base.', 'There are several ways to search the SAP Expert Base.'),
            $this->t("Zoekt u persoonlijk contact? Bel dan {$this->telefoon()}.", "Would you rather talk to someone? Call {$this->telefoon()}."),
        ]) . "<section class=\"zoekwijzer\">$rijen</section>\n";
    }

    private function aantallen_zijn_voorbeelden(array $bron): string
    {
        return $this->voorbeeld($bron, $this->t('De aantallen zijn voorbeelden.', 'The numbers are samples.'));
    }

    private function p_zoek_module(): string
    {
        return $this->zoekpagina('zoek-module', $this->t('Zoeken per module', 'Search by module'),
            $this->t("Ik zoek consultants gespecialiseerd in een module. Klik op een module, of bekijk {$this->a('aanbod', 'alle modules')}.", "I am looking for consultants specialising in a module. Click a module, or view {$this->a('aanbod', 'all modules')}."),
            "<section class=\"heelbord\">{$this->bord('aanbod', $this->aanbod)}{$this->aantallen_zijn_voorbeelden($this->aanbod)}</section>\n");
    }

    private function branchezoeker(string $doel, array $bron): string
    {
        return "<section class=\"gebieden\"><div>{$this->branchelijst($doel, $bron)}{$this->aantallen_zijn_voorbeelden($bron)}</div>{$this->branchewiel($doel, $bron)}</section>\n";
    }

    private function p_zoek_branche(): string
    {
        return $this->zoekpagina('zoek-branche', $this->t('Zoeken per branche', 'Search by industry'),
            $this->t("Ik zoek consultants met ervaring in een branche of Industry Solution. Klik op een naam of op het wiel, of bekijk {$this->a('aanbod', 'alle consultants')}.",
                "I am looking for consultants with experience in an industry or Industry Solution. Click a name or the wheel, or view {$this->a('aanbod', 'all consultants')}."),
            $this->branchezoeker('aanbod', $this->aanbod));
    }

    private function p_zoek_bedrijf(): string
    {
        return $this->zoekpagina('zoek-bedrijf', $this->t('Bedrijven zoeken', 'Search companies'),
            $this->t("Ik zoek bedrijven gespecialiseerd in een branche of Industry Solution. Klik op een naam of op het wiel, of bekijk {$this->a('bedrijven', 'alle bedrijven')}.",
                "I am looking for companies specialising in an industry or Industry Solution. Click a name or the wheel, or view {$this->a('bedrijven', 'all companies')}."),
            $this->branchezoeker('bedrijven', $this->bedrijven));
    }

    private function p_zoek_opdracht(): string
    {
        $lijst = $this->vormlijst([
            'freelance' => ['Ik zoek een freelanceopdracht', 'I am looking for a freelance assignment'],
            'vast' => ['Ik zoek een vast dienstverband', 'I am looking for permanent employment'],
            'tijdelijk' => ['Ik zoek een tijdelijk dienstverband', 'I am looking for fixed-term employment'],
        ]);
        return $this->zoekpagina('zoek-opdracht', $this->t('Baan of opdracht', 'Job or assignment'),
            $this->t('Zoek in de SAP Expert Base naar een nieuwe baan of opdracht.', 'Search the SAP Expert Base for a new job or assignment.'),
            "<section class=\"soorten\">$lijst{$this->aantallen_zijn_voorbeelden($this->vraag)}</section>\n");
    }

    private function p_zoek_tekst(): string
    {
        $index = [];
        foreach ([['vraag', $this->vraag, $this->t('Vraag', 'Request')], ['aanbod', $this->aanbod, 'Consultant'], ['bedrijven', $this->bedrijven, $this->t('Bedrijf', 'Company')]] as [$soort, $bron, $naam]) {
            foreach ($bron as $d) {
                $teksten = [$d['titel'], ...array_filter([$d['tekst'] ?? null, $d['plaats'] ?? null, $d['cert'] ?? null, $d['opleiding'] ?? null]), ...$d['projecten'] ?? [], ...array_map(fn($v) => VORMEN[$v], $d['vorm'] ?? [])];
                $woorden = [...array_map($this->zin(...), $teksten), ...array_map(fn($m) => $this->module[$m], $d['modules']), ...array_map(fn($b) => BRANCHES[$b], $d['branches']), $d['id']];
                $index[] = ['soort' => $naam, 'id' => $d['id'], 'titel' => $this->zin($d['titel']), 'bij' => isset($d['plaats']) ? $this->zin($d['plaats']) : $this->maandjaar($d['van']),
                    'url' => "{$this->naar($soort)}?id={$d['id']}", 'tekst' => mb_strtolower(implode(' ', $woorden))];
            }
        }
        return $this->zoekpagina('zoek-tekst', $this->t('Zoeken op tekst', 'Full-text search'),
            $this->t('Zoek naar woorden die in de SAP Expert Base voorkomen. U kunt ze combineren met AND, OR en NOT.', 'Search for words that appear in the SAP Expert Base. You can combine them with AND, OR and NOT.'), <<<HTML
<section class="tekstzoeker" data-zoeker>
  <form role="search" novalidate><label for="zoek">{$this->t('Zoek naar', 'Search for')}</label><div>{$this->zoekveld()}<button class="tekstknop" type="reset">{$this->t('Opnieuw', 'Clear')}</button></div></form>
  <p class="stand" aria-live="polite"></p><ul class="treffers"></ul>
  {$this->voorbeeld([...$this->vraag, ...$this->aanbod, ...$this->bedrijven])}<script type="application/json">{$this->als_json($index)}</script>
</section>

HTML);
    }

    // ---------- Vaste pagina's ----------
    private function p_links(): string
    {
        $rijen = elk(LINKS, fn($groep) => "<div><h2>{$this->k($groep[0])}</h2><ul>" . elk($groep[1], fn($l) => "<li><a href=\"$l[0]\" rel=\"noopener\">{$this->k($l[1])}</a><span>{$this->k($l[2])}</span></li>") . "</ul></div>\n");
        return $this->opening('Links', [$this->t('Hieronder vindt u een lijst met interessante SAP-sites.', 'Below is a list of interesting SAP sites.')]) . "<section class=\"linklijst\">\n$rijen</section>\n";
    }

    private function p_diensten(): string
    {
        $li = fn($x) => "<li>{$this->k($x)}</li>";
        $vorm = elk([['Vast dienstverband', 'Permanent employment'], ['Tijdelijk dienstverband', 'Fixed-term employment'], ['Freelanceovereenkomst', 'Freelance contract']], $li);
        $vermelding = elk([
            ['Uw gegevens met e-mailadres en link in de bedrijvendatabase, plus een logo met link op de bedrijvenpagina.', 'Your details with email address and link in the company database, plus a linked logo on the companies page.'],
            ['Uw gegevens met e-mailadres en link, zonder logo.', 'Your details with email address and link, without a logo.'],
            ['Gratis: alleen uw gegevens, zonder link en e-mailadres.', 'Free: your details only, without link and email address.'],
        ], $li);
        return $this->opening($this->t('Diensten', 'Services'), [
            $this->t('Op deze pagina vindt u onze diensten, voorwaarden en contactgegevens.', 'On this page you will find our services, terms and contact details.'),
            $this->t('De SAP Expert Base is een product van <strong>Available Consultancy</strong>, een bureau voor arbeidsbemiddeling van automatiseringspersoneel dat volledig gespecialiseerd is in de bemiddeling van SAP-consultants.',
                'The SAP Expert Base is a product of <strong>Available Consultancy</strong>, an agency for the placement of IT staff that specialises entirely in SAP consultants.'),
            $this->t("Een {$this->a('nieuwe-vraag', 'nieuwe vraag')} of {$this->a('nieuw-aanbod', 'nieuw aanbod')} melden is volledig kosteloos. Wij vragen pas een bemiddelingsfee als {$this->a('vraag', 'vraag')} (opdrachtgever) en {$this->a('aanbod', 'aanbod')} (SAP-consultant) het eens zijn.",
                "Submitting a {$this->a('nieuwe-vraag', 'new request')} or a {$this->a('nieuw-aanbod', 'new profile')} is completely free. We only charge a placement fee once {$this->a('vraag', 'client')} and {$this->a('aanbod', 'SAP consultant')} have reached an agreement."),
        ]) . <<<HTML
<section class="gratis">
  <div><h2>{$this->t('Drie vormen van bemiddeling', 'Three types of placement')}</h2><p class="lead">{$this->t("Zie verder onze {$this->a('voorwaarden', 'algemene voorwaarden')}.", "See also our {$this->a('voorwaarden', 'terms and conditions')} (in Dutch).")}</p></div>
  <ul class="vormlijst">$vorm</ul>
</section>
<section class="extra">
  <h2>{$this->t('Twee extra diensten', 'Two extra services')}</h2>
  <div><h3>{$this->t('Voorkennis bij aanmelding van nieuwe SAP-experts', 'First to hear about new SAP experts')}</h3><p>{$this->t('U krijgt een mail over alle nieuwe SAP-consultants die zich aanmelden bij de SAP Expert Base. Zo kunt u als eerste contact opnemen. Komt u tot overeenstemming met een consultant, dan gaat het bedrag voor deze dienst af van de bemiddelingsfee.',
            'You receive an email about every new SAP consultant who registers with the SAP Expert Base, so you can be the first to get in touch. If you reach an agreement with a consultant, the amount for this service is deducted from the placement fee.')}</p></div>
  <div><h3>{$this->t('Sponsoring en link naar uw eigen site', 'Sponsoring and a link to your own site')}</h3><ul>$vermelding</ul></div>
  <p>{$this->t("Heeft u interesse in een van deze diensten? Stuur ons dan een {$this->mail('mail', 'Interesse in een dienst')}, zodat we alles zo snel mogelijk in werking kunnen stellen.",
            "Interested in one of these services? Send us an {$this->mail('email', 'Interested in a service')} and we will set everything up as soon as possible.")}</p>
</section>
<section class="verder" id="contact">
  <div><h2>Contact</h2><p class="groot">{$this->telefoon()}</p><p class="groot">{$this->mail()}</p></div>
  <p>Staalstraat 46<br>3572 RK Utrecht<br><a href="https://www.openstreetmap.org/search?query=Staalstraat%2046%2C%20Utrecht" rel="noopener">{$this->t('Bekijk op de kaart', 'View on the map')}</a></p>
</section>

HTML;
    }

    private function p_voorwaarden(): string
    {
        [$tekst, $toc] = ['', ''];
        foreach (file(__DIR__ . '/voorwaarden.txt', FILE_IGNORE_NEW_LINES) as $r) {
            if (preg_match('/^Artikel (\d+)\. (.+?)\.?$/u', $r, $m)) {
                $toc .= "<li><a href=\"#artikel-$m[1]\">$m[1]. {$this->k($m[2])}</a></li>";
                $tekst .= ($tekst ? "</section>\n" : '') . "<section id=\"artikel-$m[1]\"><h2>$m[1]. {$this->k($m[2])}</h2>";
            } elseif ($r === 'Toelichting:') {
                $tekst .= '<h3>Toelichting</h3>';
            } elseif (preg_match('/^(\d+\.|[a-d]\.|-) (.+)/u', $r, $m)) {
                $tekst .= '<p class="' . (ctype_digit($m[1][0]) ? 'lid' : 'lid sub') . "\"><span>$m[1]</span>{$this->k($m[2])}</p>";
            } else {
                $tekst .= "<p>{$this->k($r)}</p>";
            }
        }
        return $this->opening('Algemene voorwaarden', ['Available Consultancy, arbeidsbemiddeling van automatiseringspersoneel'])
            . "<div class=\"voorwaarden\"><nav aria-label=\"Artikelen\"><ol>$toc</ol></nav><div>$tekst</section>\n<p class=\"uitleg\">Versie van 29 december 2026.</p></div></div>\n";
    }

    // ---------- Pagina's met een formulier ----------
    /** Klopt met wat de site doet. Verandert er iets aan de formulieren, de hosting of de e-mail, pas dan ook deze tekst en de datum aan. */
    private function p_privacy(): string
    {
        $li = fn(string ...$punten) => '<ul>' . elk($punten, fn($x) => "<li>$x</li>") . '</ul>';
        $delen = [
            'wie' => [$this->t('Wie zijn wij?', 'Who we are'), '<p>' . $this->t('De SAP Expert Base is een product van Available Consultancy, Staalstraat 46, 3572 RK Utrecht. Wij zijn verantwoordelijk voor de gegevens die u ons geeft.',
                'The SAP Expert Base is a product of Available Consultancy, Staalstraat 46, 3572 RK Utrecht, the Netherlands. We are responsible for the details you give us.') . "</p><p>{$this->t('Vragen over uw gegevens? Mail naar', 'Questions about your details? Email')} {$this->mail()} {$this->t('of bel', 'or call')} {$this->telefoon()}.</p>"],
            'gegevens' => [$this->t('Welke gegevens bewaren wij?', 'Which details we keep'), '<p>' . $this->t('Wij bewaren wat u zelf invult in een formulier of ons mailt:', 'We keep what you enter in a form or email to us:') . '</p>' . $li(
                $this->t('<strong>Consultants:</strong> naam, bedrijf, adres, telefoon en e-mail, en uw ervaring, projecten, opleiding, certificaten en beschikbaarheid.', '<strong>Consultants:</strong> name, company, address, phone and email, plus your experience, projects, education, certificates and availability.'),
                $this->t('<strong>Opdrachtgevers en bedrijven:</strong> bedrijf, contactpersoon, adres, telefoon, e-mail en homepage, en wat u vertelt over de opdracht of het bedrijf.', '<strong>Clients and companies:</strong> company, contact person, address, phone, email and homepage, plus what you tell us about the assignment or the company.'),
                $this->t('<strong>Tegen misbruik van de formulieren:</strong> een versleuteld kenmerk van uw IP-adres, niet het adres zelf.', '<strong>To prevent misuse of the forms:</strong> an encrypted code derived from your IP address, not the address itself.'),
            ) . '<p>' . $this->t('Alleen de velden met een sterretje zijn verplicht. Zonder die gegevens kunnen wij uw formulier niet behandelen.', 'Only the fields with an asterisk are required. Without them we cannot handle your form.') . '</p>'],
            'op-de-site' => [$this->t('Wat komt er op de site?', 'What appears on the site'), '<p>' . $this->t('Wij bekijken elke inzending eerst zelf. Daarna kan dit in de lijsten komen:', 'We look at every submission ourselves first. After that, the following can appear in the lists:') . '</p>' . $li(
                $this->t('<strong>Vraag:</strong> de omschrijving, de locatie, de periode, het dienstverband, de modules en de branches.', '<strong>Requests:</strong> the description, location, period, type of contract, modules and industries.'),
                $this->t('<strong>Aanbod:</strong> uw one-liner, modules, branches, ervaring, projecten, opleiding, certificaten en beschikbaarheid. Uw naam, adres, telefoonnummer en e-mailadres komen er niet in.', '<strong>Consultants:</strong> your one-liner, modules, industries, experience, projects, education, certificates and availability. Your name, address, phone number and email address are left out.'),
                $this->t('<strong>Bedrijven:</strong> de naam, een omschrijving, plaats, branches, modules, het aantal consultants en of u partner van SAP bent. Uw link en e-mailadres alleen als u daarvoor kiest.', '<strong>Companies:</strong> the name, a description, city, industries, modules, number of consultants and whether you are an SAP partner. Your link and email address only if you choose that option.'),
            ) . '<p>' . $this->t('Een reactie op een vraag of op een consultant komt niet op de site.', 'A response to a request or to a consultant does not appear on the site.') . '</p>'],
            'waarom' => [$this->t('Waarom mogen wij dat?', 'Why we are allowed to do this'), $li(
                $this->t('Om te doen wat u met het formulier vraagt: u inschrijven, uw vraag plaatsen of u met iemand in contact brengen.', 'To do what you ask for with the form: register you, post your request or put you in touch with someone.'),
                $this->t('Omdat u er toestemming voor geeft, bij het delen van uw gegevens als consultant met bedrijven. Die toestemming kunt u altijd weer intrekken. Een mail is genoeg.', 'Because you give your consent, for sharing your details as a consultant with companies. You can withdraw that consent at any time. An email is enough.'),
                $this->t('Omdat wij er een gerechtvaardigd belang bij hebben, bij gegevens van contactpersonen van bedrijven en bij het tegengaan van misbruik.', 'Because we have a legitimate interest, for the details of contact persons at companies and for preventing misuse.'),
                $this->t('Omdat de wet het vraagt, bij onze administratie.', 'Because the law requires it, for our accounts.'),
            ) . '<p>' . $this->t('Mensen beoordelen uw gegevens. Er worden geen beslissingen automatisch genomen.', 'People assess your details. No decisions are made automatically.') . '</p>'],
            'delen' => [$this->t('Met wie delen wij gegevens?', 'Who we share details with'), $li(
                $this->t('Schrijft u zich in als consultant, dan delen wij uw gegevens met bedrijven die interesse in u hebben.', 'If you register as a consultant, we share your details with companies that are interested in you.'),
                $this->t('Reageert u op een vraag of op een consultant, dan sturen wij uw gegevens naar die opdrachtgever of consultant.', 'If you respond to a request or to a consultant, we send your details to that client or consultant.'),
                $this->t("Bedrijven die onze {$this->a('diensten', 'dienst')} voor nieuwe aanmeldingen afnemen, krijgen een mail over nieuwe consultants.", "Companies that use our {$this->a('diensten', 'service')} for new registrations receive an email about new consultants."),
                $this->t('Vier bedrijven verzorgen de techniek: Vercel (de website; daarbij ziet Vercel het IP-adres van bezoekers), Neon (de database, in Frankfurt), ImprovMX (het doorsturen van e-mail) en Google (de lettertypes; uw browser haalt die daar op, waarbij Google uw IP-adres ziet).', 'Four companies provide the technology: Vercel (the website, which shows Vercel the IP address of visitors), Neon (the database, in Frankfurt), ImprovMX (email forwarding) and Google (the fonts; your browser downloads them there, which shows Google your IP address).'),
            ) . '<p>' . $this->t('Deze vier zijn Amerikaanse bedrijven, dus gegevens kunnen ook in de Verenigde Staten terechtkomen. Vercel, Google en Databricks, het moederbedrijf van Neon, zijn aangesloten bij het EU-U.S. Data Privacy Framework. ImprovMX werkt met de modelcontracten van de Europese Commissie.',
                'These four are American companies, so details may also end up in the United States. Vercel, Google and Databricks, the parent company of Neon, take part in the EU-U.S. Data Privacy Framework. ImprovMX uses the standard contractual clauses of the European Commission.') . '</p>'],
            'bewaren' => [$this->t('Hoe lang bewaren wij gegevens?', 'How long we keep details'), '<p>' . $this->t('Zolang uw vraag, inschrijving of vermelding loopt. Is die niet meer actueel, dan verwijderen wij uw gegevens. Wilt u er eerder uit, dan is een mail genoeg.', 'For as long as your request, registration or listing is current. Once it no longer is, we delete your details. If you want to be removed sooner, just send us an email.') . '</p><p>'
                . $this->t('Facturen en de afspraken die daarbij horen, bewaren wij zeven jaar. Dat vraagt de belastingwet.', 'We keep invoices and the agreements that go with them for seven years, as Dutch tax law requires.') . '</p>'],
            'cookies' => ['Cookies', '<p>' . $this->t('Deze site plaatst geen cookies en houdt geen bezoekersstatistieken bij. Wisselt u van taal terwijl u een formulier invult, dan onthoudt uw browser even wat er al stond.', 'This site does not place cookies and does not keep visitor statistics. If you switch language while filling in a form, your browser briefly remembers what you had entered.') . '</p>'],
            'beveiliging' => [$this->t('Hoe beveiligen wij gegevens?', 'How we protect details'), '<p>' . $this->t('De verbinding met deze site is versleuteld. Inzendingen zijn alleen te zien voor wie bij ons met een wachtwoord inlogt.', 'The connection to this site is encrypted. Submissions can only be seen by those of us who log in with a password.') . '</p>'],
            'rechten' => [$this->t('Wat zijn uw rechten?', 'Your rights'), '<p>' . $this->t('U mag uw gegevens inzien, laten verbeteren en laten verwijderen. U mag ze ook meenemen, het gebruik laten beperken of er bezwaar tegen maken.', 'You may view your details and have them corrected or deleted. You may also take them with you, have their use restricted or object to it.')
                . " {$this->t('Mail daarvoor naar', 'To do so, email')} {$this->mail()}. {$this->t('U krijgt binnen een maand antwoord.', 'You will receive an answer within one month.')}</p><p>"
                . $this->t('Bent u het niet eens met hoe wij met uw gegevens omgaan? Dan kunt u een klacht indienen bij de <a href="https://www.autoriteitpersoonsgegevens.nl/" rel="noopener">Autoriteit Persoonsgegevens</a>.', 'Do you disagree with how we handle your details? You can file a complaint with the <a href="https://www.autoriteitpersoonsgegevens.nl/en" rel="noopener">Dutch Data Protection Authority</a>.') . '</p>'],
        ];
        return $this->opening($this->t('Privacyverklaring', 'Privacy statement'), [$this->t('Hier leest u welke gegevens wij bewaren, waarom, en wat uw rechten zijn.', 'Here you can read which details we keep, why, and what your rights are.')])
            . "<div class=\"voorwaarden privacy\"><nav aria-label=\"{$this->t('Onderwerpen', 'Topics')}\"><ol>" . elk($delen, fn($d, $s) => "<li><a href=\"#$s\">$d[0]</a></li>") . '</ol></nav><div>'
            . elk($delen, fn($d, $s) => "<section id=\"$s\"><h2>$d[0]</h2>$d[1]</section>\n") . "<p class=\"uitleg\">{$this->t('Versie van 29 december 2026.', 'Version of 29 December 2026.')}</p></div></div>\n";
    }

    private function p_nieuwe_vraag(): string
    {
        return $this->opening($this->t('Nieuwe vraag', 'New request'), [$this->t('Met dit formulier maakt u uw vraag naar SAP-consultants kenbaar. Dat is gratis.', 'Use this form to tell us which SAP consultants you are looking for. It is free.')])
            . $this->formulier('vraag', $this->t('Nieuwe vraag: {bedrijf}', 'New request: {bedrijf}'), $this->bedrijfsgegevens() . $this->deel($this->t('De vraag', 'Your request'),
                $this->v_vorm($this->t('Wat voor dienstverband kunt u bieden?', 'What type of contract can you offer?'))
                . $this->veld('locatie', $this->t('Locatie', 'Location'), breed: true)
                . $this->veld('van', $this->t('Van', 'From'), hulp: $this->t('Bijvoorbeeld maart 2027', 'For example March 2027'))
                . $this->veld('tot', $this->t('Tot', 'Until'), hulp: $this->t('Leeg laten als dat nog open is', 'Leave empty if still open'))
                . $this->veld('gezocht', $this->t('Gezocht', 'Looking for'), verplicht: $this->t('Beschrijf wie u zoekt.', 'Describe who you are looking for.'), rijen: 6,
                    hulp: $this->t('In algemene termen, zonder e-mailadres, bedrijfsnaam of telefoonnummer. Deze tekst komt in de lijst.', 'In general terms, without email address, company name or phone number. This text appears in the list.'))));
    }

    private function p_nieuw_aanbod(): string
    {
        return $this->opening($this->t('Nieuw aanbod', 'New profile'), [$this->t('Met dit formulier schrijft u zich gratis in bij de SAP Expert Base.', 'Use this form to register with the SAP Expert Base, free of charge.')])
            . $this->formulier('aanbod', $this->t('Nieuw aanbod: {oneliner}', 'New profile: {oneliner}'),
                $this->profielvelden($this->t('Hiermee staat u in de lijst van de SAP Expert Base.', 'This is how you appear in the SAP Expert Base list.'))
                . $this->persoonlijk($this->t('Deze gegevens behandelen wij vertrouwelijk. Ze komen niet in de SAP Expert Base te staan. Wij delen ze alleen met geïnteresseerde bedrijven.', 'We treat these details as confidential. They will not appear in the SAP Expert Base. We only share them with interested companies.')));
    }

    private function p_nieuw_bedrijf(): string
    {
        return $this->opening($this->t('Nieuw bedrijf', 'New company'), [$this->t('Met dit formulier schrijft u uw bedrijf in bij de bedrijvendatabase van de SAP Expert Base.', 'Use this form to add your company to the SAP Expert Base company database.')])
            . $this->formulier('bedrijf', $this->t('Nieuw bedrijf: {bedrijf}', 'New company: {bedrijf}'), $this->bedrijfsgegevens()
                . $this->deel($this->t('Ervaring', 'Experience'), $this->v_branches()
                    . $this->keus('aantal', $this->t('Hoeveel SAP-consultants heeft u?', 'How many SAP consultants do you have?'), AANTALLEN, 'radio', kop: $this->t('Aantal SAP-consultants', 'Number of SAP consultants'))
                    . $this->keus('partner', $this->t('Bent u partner van SAP?', 'Are you an SAP partner?'), PARTNERS, 'radio', kop: 'Partner')
                    . $this->veld('percentage', $this->t('Percentage gecertificeerde consultants', 'Percentage of certified consultants'))
                    . $this->veld('referenties', $this->t('Projectreferenties', 'Project references'), rijen: 4))
                . $this->deel($this->t('Opties', 'Options'), $this->keus('optie', $this->t('Hoe wilt u in de database staan?', 'How would you like to be listed?'), [
                    'logo' => ['Met link, e-mailadres en logo op de bedrijvenpagina', 'With link, email address and logo on the companies page'],
                    'link' => ['Met link en e-mailadres', 'With link and email address'],
                    'gratis' => ['Gratis, zonder link en e-mailadres', 'Free, without link and email address'],
                ], 'radio', kop: $this->t('Vermelding', 'Listing'))));
    }

    private function p_aanbod_op_vraag(): string
    {
        return $this->opening($this->t('Aanbod op vraag', 'Respond'), [
            $this->t("Met dit formulier reageert u op een {$this->a('vraag', 'vraag')} uit de SAP Expert Base.", "Use this form to respond to a {$this->a('vraag', 'request')} in the SAP Expert Base."),
            $this->t("Wij sturen uw gegevens zo snel mogelijk naar de opdrachtgever. Ze komen niet in de SAP Expert Base te staan. Wilt u zich ook inschrijven? Vul dan het formulier {$this->a('nieuw-aanbod', 'nieuw aanbod')} in.",
                "We forward your details to the client as soon as possible. They will not appear in the SAP Expert Base. Would you like to register as well? Fill in the {$this->a('nieuw-aanbod', 'new profile')} form."),
        ]) . $this->formulier('reactie', $this->t('Aanbod op vraag {id}', 'Response to request {id}'),
            $this->deel($this->t('De vraag', 'The request'), $this->veld('id', $this->t('Ik reageer op vraag-ID', 'I am responding to request ID'), verplicht: $this->t('Vul het ID van de vraag in.', 'Enter the ID of the request.'), kop: $this->t('Reactie op vraag', 'Response to request')))
            . $this->profielvelden($this->t('Hiermee presenteert u zich aan de opdrachtgever.', 'This is how you present yourself to the client.'))
            . $this->persoonlijk($this->t('Deze gegevens behandelen wij vertrouwelijk.', 'We treat these details as confidential.')));
    }

    private function p_gevonden(): string
    {
        return $this->opening($this->t('Gevonden', 'Found'), [
            $this->t("Met dit formulier reageert u op {$this->a('aanbod', 'aanbod')} uit de SAP Expert Base.", "Use this form to tell us you have found a {$this->a('aanbod', 'consultant')} in the SAP Expert Base."),
            $this->t("Wij sturen uw gegevens zo snel mogelijk naar de gekozen consultant. Ze komen niet in de SAP Expert Base te staan. Wilt u uw aanvraag wel inschrijven? Vul dan het formulier {$this->a('nieuwe-vraag', 'nieuwe vraag')} in.",
                "We forward your details to the consultant as soon as possible. They will not appear in the SAP Expert Base. Would you like your request to be listed? Fill in the {$this->a('nieuwe-vraag', 'new request')} form."),
        ]) . $this->formulier('interesse', $this->t('Interesse in aanbod {id}', 'Interested in consultant {id}'),
            $this->deel($this->t('De consultant', 'The consultant'), $this->veld('id', $this->t('Aanbod-ID van de gevonden consultant', 'ID of the consultant you found'), verplicht: $this->t('Vul het ID van de consultant in.', 'Enter the ID of the consultant.'), kop: $this->t('Aanbod-ID', 'Consultant ID')))
            . $this->bedrijfsgegevens());
    }

    // ---------- Het geheel ----------
    /** Bestand met een kenmerk van de inhoud, zodat browsers na een wijziging niet de oude versie tonen. */
    private function versie(string $pad): string
    {
        $this->kenmerk[$pad] ??= hash_file('crc32b', SITE . "/$pad");
        return $this->t('', '../') . "$pad?v={$this->kenmerk[$pad]}";
    }

    private function menupunten(array $punten, string $sleutel): string
    {
        $actief = ONDER[$sleutel] ?? $sleutel;
        return elk($punten, fn($n, $s) => "<li><a href=\"{$this->naar($s)}\"" . ($s === $actief ? ' aria-current="' . ($s === $sleutel ? 'page' : 'true') . '"' : '') . ">{$this->k($n)}</a></li>");
    }

    /** Houdt woorden als SAP-consultants op één regel; laat tags, scripts en keuzelijsten met rust. */
    private function bijeen(string $html): string
    {
        return preg_replace_callback('~(<script[^<]*</script>|<option[^<]*</option>|<[^>]+>)|(SAP-\w+)~u', fn($m) => $m[1] ?: "<span class=\"heel\">$m[2]</span>", $html)
            ?? throw new RuntimeException('De pagina kon niet worden gemaakt: ' . preg_last_error_msg());
    }

    private function pagina(string $sleutel): string
    {
        [, $engels, $kop, $omschrijving] = PAGINAS[$sleutel];
        $andere = $this->t('en', 'nl');
        $talen = $engels ? "<link rel=\"alternate\" hreflang=\"$andere\" href=\"{$this->anders($sleutel)}\">\n" : '';
        $extra = $engels ? '' : ' title="Services page in English"';
        $zoeklinks = elk(ZOEK, fn($n, $s) => "<li>{$this->a($s, $this->k($n))}</li>");
        $kvk = KVK ? $this->t('KvK ', 'Company number ') . KVK : $this->t('KvK-nummer volgt', 'Company number to follow');
        $inhoud = $this->bijeen($this->{'p_' . str_replace('-', '_', $sleutel)}());
        [$letters, $ketting, $jaar] = [LETTERS, KETTING, date('Y')];
        return <<<HTML
<!DOCTYPE html>
<html lang="$this->taal">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$this->k($kop)} | The SAP Expert Base</title>
<meta name="description" content="{$this->k($omschrijving)}">
<meta name="theme-color" content="#FFFFFF">
$talen<link rel="icon" href="{$this->t('', '../')}img/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="$letters">
<link rel="stylesheet" href="{$this->versie('css/style.css')}">
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="skip" href="#inhoud">{$this->t('Naar de inhoud', 'Skip to content')}</a>
<header class="balk">
  <a class="merk" href="{$this->naar('home')}">$ketting<span>SAP Expert Base</span></a>
  <button class="menuknop" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
  <div class="menu" id="menu">
    <nav aria-label="{$this->t('Hoofdmenu', 'Main menu')}"><ul>{$this->menupunten(MENU, $sleutel)}</ul></nav>
    <a class="taal" href="{$this->anders($sleutel)}" lang="$andere" hreflang="$andere"$extra>{$this->t('English', 'Nederlands')}</a>
    <details class="plaats"><summary>{$this->t('Gratis plaatsen', 'Post for free')}</summary><ul>{$this->menupunten(NIEUW, $sleutel)}</ul></details>
  </div>
</header>
<main id="inhoud" class="p-$sleutel">
$inhoud</main>
<footer>
  <nav aria-label="{$this->t('Alle pagina’s', 'All pages')}">
    <ul>{$this->menupunten(MENU, $sleutel)}</ul>
    <ul>$zoeklinks</ul>
    <ul>{$this->menupunten(NIEUW, $sleutel)}<li>{$this->a('voorwaarden', $this->t('Algemene voorwaarden', 'Terms and conditions (in Dutch)'))}</li><li>{$this->a('privacy', $this->t('Privacyverklaring', 'Privacy statement'))}</li></ul>
    <ul><li>{$this->mail()}</li><li>{$this->telefoon()}</li><li>$kvk</li></ul>
  </nav>
  <p class="merk" aria-hidden="true">$ketting<span>SAP Expert Base</span></p>
  <p>© 2000–$jaar The SAP Expert Base, {$this->t('een product van', 'a product of')} Available Consultancy</p>
</footer>
<script src="{$this->versie('js/main.js')}"></script>
</body>
</html>

HTML;
    }
}
