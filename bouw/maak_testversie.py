"""Maakt één bestand waarin alle pagina's werken, om de site te laten zien voordat hij online staat.

Gebruik, vanuit de hoofdmap:  python3 bouw/maak_testversie.py
Resultaat:                    testversie/Available Consultancy testversie.html

Verschil met de echte site: bovenaan staat dat het een testversie is, een formulier toont de
e-mailtekst in plaats van een e-mailprogramma te openen, en zoekmachines slaan het bestand over.
"""
import re
from urllib.parse import quote

import maak_site as m

DOEL = m.SITE / 'testversie' / 'Available Consultancy testversie.html'

LABEL = {'nl': 'Testversie. De aanvragen, consultants en bedrijven zijn voorbeelden.',
         'en': 'Test version. The requests, consultants and companies are samples.'}
KLAAR = {'nl': 'Dit is een testversie, er wordt niets verstuurd. Op de echte site opent nu uw e-mailprogramma met deze tekst, gericht aan {mail}:',
         'en': 'This is a test version, so nothing is sent. On the live site, your email program now opens with this text, addressed to {mail}:'}


def naam(taal, bestand):
    stam = bestand.removesuffix('.html').replace('index', 'home')
    return stam if taal == 'nl' else 'en-' + stam


def vervang(tekst, oud, nieuw, keer=1):
    assert tekst.count(oud) == keer, (tekst.count(oud), oud)
    return tekst.replace(oud, nieuw)


def sjabloon(taal, sleutel):
    m.TAAL = taal
    html = m.pagina(sleutel)
    titel = re.search('<title>(.*?)</title>', html)[1]
    inhoud = re.search(r'<body[^>]*>\n(.*)\n<script', html, re.S)[1]

    def link(x):
        doel = x[2]
        naar = 'en' if doel.startswith('en/') else 'nl' if doel.startswith('../') else taal
        return f'{x[1]}"#{naam(naar, doel.split("/")[-1])}{x[3] or ""}"'
    # Gewone links, het zoekveld, en de adressen in de gegevens voor de zoekers.
    inhoud = re.sub(r'(href=|action=|"(?:doe)?url": )"((?:\.\./|en/)?[a-z-]+\.html)(\?[^"#]*)?"', link, inhoud)
    eigen = re.sub(r'https?://[^"]*', 'https:', inhoud)
    assert not re.search(r'(?:href|src|action)="(?!https?:|mailto:|tel:|#|\?)|\.html', eigen), sleutel
    # Een link naar een ID op dezelfde pagina (aanbevolen bedrijven).
    inhoud = inhoud.replace('href="?', f'href="#{naam(taal, m.PAGINAS[sleutel][taal == "en"])}?')
    inhoud, n = re.subn(r'(</header>\n)', rf'\1<p class="test">{LABEL[taal]}</p>\n', inhoud, count=1)
    assert n == 1, sleutel
    if 'id="klaar"' in inhoud:
        inhoud, n = re.subn(r'<p data-klaar>.*?</p>', f'<p>{KLAAR[taal].format(mail=m.mail())}</p><pre id="proeftekst"></pre>', inhoud, flags=re.S)
        assert n == 1, sleutel
    return f'<template id="p-{naam(taal, m.PAGINAS[sleutel][taal == "en"])}" data-taal="{taal}" data-titel="{titel}">\n{inhoud}\n</template>\n'


ADRES = '''const adres = {
  zoek,
  hier: huidig,
  zet: bewaarAdres,
  anders(a, q) { const naar = a.getAttribute('href').slice(1).split('?')[0]; a.setAttribute('href', `#${naar}${q}`); return naar; },
  mail(link, tekst) { document.getElementById('proeftekst').textContent = tekst; },
  dien: () => Promise.reject(new Error('geen server')),
};
'''


def script():
    js = (m.SITE / 'js/main.js').read_text('utf-8')
    js, n = re.subn(r'/\* ADRES:.*?/\* EINDE ADRES \*/\n', lambda _: ADRES, js, flags=re.S)
    assert n == 1
    return vervang(js, 'sessionStorage', 'geheugen', 3)


ROUTER = '''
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
'''

CSS = '''
/* ---------- Alleen in de testversie ---------- */
#site { display: contents; }
.test { background: var(--ijs); padding: 8px var(--goot); font-size: .9375rem; font-weight: 500; line-height: 1.4; }
#proeftekst { margin: 0; padding: 18px 20px; border-radius: 12px; background: var(--wit); color: var(--inkt); font: inherit; white-space: pre-wrap; overflow-wrap: anywhere; }
'''


def testversie():
    golf = quote((m.SITE / 'img/golf.svg').read_text('utf-8'))
    css = vervang((m.SITE / 'css/style.css').read_text('utf-8'), 'url(../img/golf.svg)', f'url("data:image/svg+xml,{golf}")')
    icoon = quote((m.SITE / 'img/favicon.svg').read_text('utf-8'))
    sjablonen = ''.join(sjabloon(taal, s) for taal in ('nl', 'en') for s, namen in m.PAGINAS.items() if namen[taal == 'en'])
    return f'''<!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<title>Available Consultancy testversie</title>
<meta name="claude:search" content="Testversie van de nieuwe website van The SAP Expert Base, een product van Available Consultancy: vraag en aanbod van SAP-consultants, een bedrijvendatabase, zoeken per module of branche, links, diensten en inschrijfformulieren, in het Nederlands en in het Engels. Dezelfde opbouw als de oude site, met een nieuw uiterlijk. De gegevens in de lijsten zijn voorbeelden.">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#FFFFFF">
<link rel="icon" href="data:image/svg+xml,{icoon}">
<link rel="stylesheet" href="{m.LETTERS}">
<style>
{css}{CSS}</style>
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<div id="site"></div>
{sjablonen}
<script>
{{
function start(zoek) {{
{script()}}}
{ROUTER}}}
</script>
</body>
</html>
'''


if __name__ == '__main__':
    DOEL.parent.mkdir(exist_ok=True)
    DOEL.write_text(testversie(), 'utf-8')
    print(DOEL.name, round(DOEL.stat().st_size / 1024), 'KB')
