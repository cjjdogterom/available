<?php
/* Maakt één bestand waarin alle pagina's werken, om de site te laten zien voordat hij online staat.

   Gebruik, vanuit de hoofdmap:  php bouw/maak_testversie.php
   Resultaat:                    testversie/Available Consultancy testversie.html

   Verschil met de echte site: bovenaan staat dat het een testversie is, een formulier toont de e-mailtekst in plaats van
   iets te versturen, en zoekmachines slaan het bestand over. */
declare(strict_types=1);
require __DIR__ . '/../kern/site.php';

const LABEL = ['nl' => 'Testversie. De aanvragen, consultants en bedrijven zijn voorbeelden.', 'en' => 'Test version. The requests, consultants and companies are samples.'];
const KLAAR = [
    'nl' => 'Dit is een testversie, er wordt niets verstuurd. Op de echte site komt dit formulier in het beheer, of opent uw e-mailprogramma met deze tekst:',
    'en' => 'This is a test version, so nothing is sent. On the live site this form goes to our office, or your email program opens with this text:',
];

/** Vervangt en controleert dat het precies zo vaak gebeurt als verwacht. */
function vervang(string $patroon, callable|string $nieuw, string $tekst, int $keer = 1): string
{
    $uit = is_string($nieuw) ? preg_replace($patroon, $nieuw, $tekst, -1, $n) : preg_replace_callback($patroon, $nieuw, $tekst, -1, $n);
    if ($n !== $keer) {
        throw new RuntimeException("$n keer gevonden in plaats van $keer: $patroon");
    }
    return $uit;
}

/** index.html wordt home, en/requests.html wordt en-requests. */
function naam(string $taal, string $bestand): string
{
    return ($taal === 'en' ? 'en-' : '') . str_replace('index', 'home', basename($bestand, '.html'));
}

function sjabloon(string $pad, string $html): string
{
    $taal = str_starts_with($pad, 'en/') ? 'en' : 'nl';
    $naam = naam($taal, $pad);
    preg_match('~<title>(.*?)</title>~', $html, $titel);
    preg_match('~<body[^>]*>\n(.*)\n<script~s', $html, $inhoud);
    // Gewone links, het zoekveld, en de adressen in de gegevens voor de zoekers.
    $uit = preg_replace_callback('~(href=|action=|"(?:doe)?url":)"((?:\.\./|en/)?[a-z-]+\.html)(\?[^"#]*)?"~', function ($m) use ($taal) {
        $naar = str_starts_with($m[2], 'en/') ? 'en' : (str_starts_with($m[2], '../') ? 'nl' : $taal);
        return "$m[1]\"#" . naam($naar, $m[2]) . ($m[3] ?? '') . '"';
    }, $inhoud[1]);
    // Een link naar een ID op dezelfde pagina (aanbevolen bedrijven).
    $uit = str_replace('href="?', "href=\"#$naam?", $uit);
    if (preg_match('~(?:href|src|action)="(?!https?:|mailto:|tel:|#)|\.html~', preg_replace('~https?://[^"]*~', 'https:', $uit))) {
        throw new RuntimeException("Er staat nog een gewone link in $pad.");
    }
    $uit = vervang('~(</header>\n)~', '$1<p class="test">' . LABEL[$taal] . "</p>\n", $uit);
    if (str_contains($uit, 'id="klaar"')) {
        $uit = vervang('~<p data-klaar>.*?</p>~s', '<p>' . KLAAR[$taal] . '</p><pre id="proeftekst"></pre>', $uit);
    }
    return "<template id=\"p-$naam\" data-taal=\"$taal\" data-titel=\"$titel[1]\">\n$uit\n</template>\n";
}

const ADRES = <<<'JS'
const adres = {
  zoek,
  hier: huidig,
  zet: bewaarAdres,
  anders(a, q) { const naar = a.getAttribute('href').slice(1).split('?')[0]; a.setAttribute('href', `#${naar}${q}`); return naar; },
  mail(link, tekst) { document.getElementById('proeftekst').textContent = tekst; },
  dien: () => Promise.reject(new Error('geen server')),
};

JS;

const ROUTER = <<<'JS'
/* Laat één van de pagina's zien; het adres eindigt op #naam, bijvoorbeeld #vraag of #en-consultants?module=FI. */
const bewaard = {};
const geheugen = { getItem: k => bewaard[k] ?? null, setItem: (k, v) => { bewaard[k] = v; }, removeItem: k => { delete bewaard[k]; } };
const site = document.getElementById('site');
const lees = adres => { const [naam, q] = adres.replace(/^#/, '').split('?'); return [naam, q ? `?${q}` : '']; };
const sjabloon = naam => document.getElementById(`p-${naam}`);
let huidig = '', zoekdeel = '';

function bewaarAdres(q) {
  zoekdeel = q;
  try { history.replaceState(null, '', `#${huidig}${q}`); } catch { /* het adres loopt dan niet mee, de pagina werkt wel */ }
}
function toon(naam, zoek = '') {
  const s = sjabloon(naam);
  huidig = naam;
  zoekdeel = zoek;
  document.documentElement.lang = s.dataset.taal;
  document.title = s.dataset.titel;
  site.replaceChildren(s.content.cloneNode(true));
  scrollTo({ top: 0, behavior: 'instant' });
  start(zoek);
}
document.addEventListener('click', e => {
  const a = e.target.closest?.('a[href^="#"]');
  if (!a || e.metaKey || e.ctrlKey || e.shiftKey) return;
  const [naam, zoek] = lees(a.getAttribute('href'));
  if (!sjabloon(naam)) return;
  e.preventDefault();
  toon(naam, zoek);
  try { history.pushState(null, '', `#${naam}${zoek}`); } catch { /* zie bewaarAdres */ }
});
document.addEventListener('submit', e => {
  const doel = e.target.getAttribute('action');
  if (!doel?.startsWith('#')) return;
  e.preventDefault();
  const [naam] = lees(doel), zoek = `?${new URLSearchParams(new FormData(e.target))}`;
  toon(naam, zoek);
  try { history.pushState(null, '', `#${naam}${zoek}`); } catch { /* zie bewaarAdres */ }
});
addEventListener('popstate', () => {
  const [naam, zoek] = lees(location.hash);
  if (sjabloon(naam) && naam + zoek !== huidig + zoekdeel) toon(naam, zoek);
});

/* Wie iets invult terwijl er een nieuwe testversie komt, raakt dat niet kwijt. */
const invoervelden = () => [...document.querySelectorAll('main form :is(input, textarea)')];
const begin = (d = {}) => {
  const [naam, zoek] = lees(location.hash);
  if (sjabloon(d?.naam)) toon(d.naam, d.zoek); else if (sjabloon(naam)) toon(naam, zoek); else toon('home');
  d?.waarden?.forEach(([w, aan], i) => { const v = invoervelden()[i]; if (v) { v.value = w; v.checked = aan; } });
};
const hot = window.claude?.hot;
hot?.snapshot?.(() => ({ naam: huidig, zoek: zoekdeel, waarden: invoervelden().map(v => [v.value, v.checked]) }));
if (hot?.ready) hot.ready(begin); else begin(hot?.data);

JS;

const EXTRA = <<<'CSS'

/* ---------- Alleen in de testversie ---------- */
#site { display: contents; }
.test { background: var(--ijs); padding: 8px var(--goot); font-size: .9375rem; font-weight: 500; line-height: 1.4; }
#proeftekst { margin: 0; padding: 18px 20px; border-radius: 12px; background: var(--wit); color: var(--inkt); font: inherit; white-space: pre-wrap; overflow-wrap: anywhere; }

CSS;

$lees = fn(string $pad) => file_get_contents(SITE . "/$pad");
$sjablonen = elk((new Paginas(...voorbeelden()))->alle(), fn($html, $pad) => sjabloon($pad, $html));
$css = vervang('~url\(\.\./img/golf\.svg\)~', fn() => 'url("data:image/svg+xml,' . rawurlencode($lees('img/golf.svg')) . '")', $lees('css/style.css')) . EXTRA;
$js = vervang('~/\* ADRES:.*?/\* EINDE ADRES \*/\n~s', fn() => ADRES, $lees('js/main.js'));
$js = vervang('~sessionStorage~', 'geheugen', $js, 3);
[$letters, $icoon, $router] = [LETTERS, rawurlencode($lees('img/favicon.svg')), ROUTER];
$doel = SITE . '/testversie/Available Consultancy testversie.html';
is_dir(dirname($doel)) || mkdir(dirname($doel));
file_put_contents($doel, <<<HTML
<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<title>Available Consultancy testversie</title>
<meta name="claude:search" content=\"Testversie van de nieuwe website van The SAP Expert Base, een product van Available Consultancy: vraag en aanbod van SAP-consultants, een bedrijvendatabase, zoeken per module of branche, links, diensten en inschrijfformulieren, in het Nederlands en in het Engels. Dezelfde opbouw als de oude site, met een nieuw uiterlijk. De gegevens in de lijsten zijn voorbeelden.">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#FFFFFF">
<link rel="icon" href="data:image/svg+xml,$icoon">
<link rel="stylesheet" href="$letters">
<style>
$css</style>
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<div id="site"></div>
$sjablonen
<script>
{
function start(zoek) {
$js}
$router}
</script>
</body>
</html>

HTML);
echo basename($doel), ' ', round(filesize($doel) / 1024), " KB\n";
