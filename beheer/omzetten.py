"""Zet inzendingen om: van formulier of oude database naar de opslag, en van de opslag naar een regel op de site.

Elke inzending heeft twee delen die nooit door elkaar lopen:
  publiek  wat op de site mag staan
  contact  naam, adres, telefoon en e-mail; alleen zichtbaar in het beheer
Teksten in het publieke deel zijn [Nederlands, Engels]; zonder Engels toont de Engelse site het Nederlands.
"""
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent / 'bouw'))
import gegevens as g  # noqa: E402

MODULES = [c for _, _, ms in g.GROEPEN for c, _ in ms]
BRANCHES = [b for b, _ in g.BRANCHES]
INZET = ['fulltime', 'parttime', '1', '2', '3', '4', '5']
KEUZES = dict(vorm=[v for v, _ in g.VORMEN], ervaring=[e for e, _ in g.ERVARING], aantal=[a for a, _ in g.AANTALLEN],
              partner=[p for p, _ in g.PARTNERS], inzet=INZET, modules=MODULES, branches=BRANCHES)
CONTACT = ['bedrijf', 'naam', 'adres', 'postcode', 'plaats', 'telefoon', 'telefoon2', 'email', 'homepage']

# Welke velden een soort op de site heeft. t = tekst, d = maand, k = één keuze, m = meer keuzes, l = regels, j = ja/nee
VELDEN = {
    'vraag': dict(titel='t', tekst='t', plaats='t', van='d', tot='d', inzet='k', vorm='m', modules='m', branches='m'),
    'aanbod': dict(titel='t', van='d', inzet='k', ervaring='k', vorm='m', modules='m', branches='m', cert='t', opleiding='t', projecten='l'),
    'bedrijf': dict(titel='t', tekst='t', plaats='t', aantal='k', partner='k', web='w', aanbevolen='j', modules='m', branches='m'),
}
VELDEN['reactie'] = VELDEN['aanbod']
VELDEN['interesse'] = {}

MAANDEN = {'jan': 1, 'feb': 2, 'maa': 3, 'mrt': 3, 'mar': 3, 'apr': 4, 'mei': 5, 'may': 5, 'jun': 6, 'jul': 7, 'aug': 8, 'sep': 9,
           'okt': 10, 'oct': 10, 'nov': 11, 'dec': 12}


def lees_maand(tekst):
    """'maart 2027', '1-3-2027' en '2027-03' worden '2027-03'; 'direct' blijft 'direct'. Anders leeg."""
    s = str(tekst or '').strip().lower()
    if re.search(r'\b(direct|per direct|immediately|nu|now)\b', s):
        return 'direct'
    m = re.search(r'([a-z]{3})[a-z]*\.?\s+(\d{4})\b', s)
    if m and m[1] in MAANDEN:
        return f'{m[2]}-{MAANDEN[m[1]]:02}'
    m = re.fullmatch(r'(\d{4})-(\d{1,2})(?:-\d{1,2})?', s)
    jaar, maand = (m[1], m[2]) if m else (None, None)
    m = re.fullmatch(r'(?:\d{1,2}[-/. ])?(\d{1,2})[-/. ](\d{4})', s)
    if m:
        jaar, maand = m[2], m[1]
    return f'{jaar}-{int(maand):02}' if jaar and 1 <= int(maand) <= 12 else ''


def modules_in(tekst):
    """Modulecodes die letterlijk in een tekst staan, bijvoorbeeld FI/CO."""
    gevonden = set(re.findall(r'(?<![A-Za-z0-9])(?:S/4HANA|S/4|[A-Z]{2,4})(?![A-Za-z0-9])', tekst))
    return [m for m in MODULES if m in gevonden or (m == 'S4' and gevonden & {'S/4', 'S/4HANA'})]


def eerste_zin(tekst, lengte=80):
    zin = re.split(r'(?<=[.!?])\s|\n', tekst.strip(), maxsplit=1)[0].rstrip('.')
    return zin if len(zin) <= lengte else zin[:lengte].rsplit(' ', 1)[0]


def webadres(tekst):
    """Alleen de naam van de site, zonder http:// ervoor; leeg als het geen webadres is."""
    s = re.sub(r'^https?://', '', str(tekst or '').strip().lower()).rstrip('/')
    return s if re.fullmatch(r'(?:[a-z0-9-]+\.)+[a-z]{2,}(?:/[\w./%~-]*)?', s) else ''


def _tekst(w, lengte=4000):
    return ' '.join(str(w or '').split())[:lengte] if lengte < 1000 else str(w or '').strip()[:lengte]


def uit_formulier(soort, w):
    """Maakt van de ingevulde velden een voorstel voor de site en houdt de contactgegevens apart."""
    def v(naam):
        x = w.get(naam, '')
        return x if isinstance(x, str) else ''

    def meer(naam):
        x = w.get(naam, [])
        return [c for c in x if isinstance(c, str)] if isinstance(x, list) else []

    contact = {n: _tekst(v(n), 300) for n in CONTACT}
    contact['naam'] = _tekst(v('naam') or v('contactpersoon'), 300)
    publiek = {}
    if soort == 'vraag':
        gezocht = v('gezocht')
        publiek = dict(titel=eerste_zin(gezocht), tekst=gezocht, plaats=v('locatie'), van=lees_maand(v('van')), tot=lees_maand(v('tot')),
                       vorm=meer('vorm'), modules=modules_in(gezocht))
    elif soort in ('aanbod', 'reactie'):
        projecten = [': '.join(x for x in (v(f'periode{n}'), v(f'project{n}')) if x) for n in (1, 2, 3)]
        cert = {'ja': ', '.join(x for x in ('Ja', v('gebied')) if x), 'nee': 'Nee'}.get(v('certificaat'), '')
        publiek = dict(titel=v('oneliner'), modules=meer('modules') + meer('nieuw'), branches=meer('branches'), van=lees_maand(v('beschikbaar')),
                       inzet=v('inzet'), vorm=meer('vorm'), ervaring=v('ervaring'), cert=cert, projecten=[p for p in projecten if p], opleiding=v('opleiding'))
    elif soort == 'bedrijf':
        publiek = dict(titel=v('bedrijf'), plaats=v('plaats'), aantal=v('aantal'), partner=v('partner'), branches=meer('branches'),
                       web=v('homepage') if v('optie') in ('logo', 'link') else '', aanbevolen=v('optie') == 'logo')
    nummer = re.sub(r'\D', '', v('id'))[:9] if soort in ('reactie', 'interesse') else ''
    return schoon(soort, publiek), contact, int(nummer) if nummer else None


def schoon(soort, nieuw, oud=None):
    """Laat alleen bekende velden en geldige keuzes door. Bestaand Engels blijft staan zolang het Nederlands gelijk blijft."""
    oud, uit = oud or {}, {}

    def paar(w, was):
        nl, en = w if isinstance(w, (list, tuple)) and len(w) == 2 else (w, None)
        nl = _tekst(nl)
        if en is None:
            en = was[1] if was and was[0] == nl else ''
        return [nl, _tekst(en)]

    for naam, vorm in VELDEN[soort].items():
        if naam not in nieuw:
            uit[naam] = oud.get(naam, {'t': ['', ''], 'm': [], 'l': [], 'j': False}.get(vorm, ''))
            continue
        w = nieuw[naam]
        if vorm == 't':
            uit[naam] = paar(w, oud.get(naam))
        elif vorm == 'd':
            uit[naam] = lees_maand(w)
        elif vorm == 'k':
            uit[naam] = w if w in KEUZES[naam] else ''
        elif vorm == 'm':
            uit[naam] = [c for c in KEUZES[naam] if isinstance(w, list) and c in w]
        elif vorm == 'l':
            was = {p[0]: p for p in oud.get(naam, [])}
            regels = w if isinstance(w, list) else str(w).splitlines()
            uit[naam] = [p for p in (paar(r, was.get(r.strip() if isinstance(r, str) else '')) for r in regels[:12]) if p[0]]
        elif vorm == 'w':
            uit[naam] = webadres(w)
        else:
            uit[naam] = bool(w)
    return uit


def wat_mist(soort, publiek, contact):
    """Wat er nog moet gebeuren voordat een inzending op de site kan; leeg als alles goed is."""
    if soort not in ('vraag', 'aanbod', 'bedrijf'):
        return ['Reacties en interesse komen niet op de site.']
    mist = []
    if not publiek['titel'][0]:
        mist.append('Vul een titel in.')
    if soort != 'bedrijf' and not publiek['modules']:
        mist.append('Kies minstens één module.')
    if soort != 'bedrijf':
        # Het formulier belooft dat deze gegevens niet op de site komen.
        alles = ' '.join([*publiek['titel'], *publiek.get('tekst', []), *publiek.get('plaats', []), *publiek.get('cert', []), *publiek.get('opleiding', []),
                          *(x for p in publiek.get('projecten', []) for x in p)])
        laag, cijfers = alles.lower(), re.sub(r'\D', '', alles)
        if re.search(r'[\w.+-]+@[\w-]+\.\w', alles):
            mist.append('Er staat een e-mailadres in de tekst voor de site. Haal dat eerst weg.')
        for naam, wat in (('naam', 'de naam van de inzender'), ('bedrijf', 'de bedrijfsnaam')):
            w = contact.get(naam, '').lower().strip()
            if len(w) > 2 and re.search(rf'(?<!\w){re.escape(w)}(?!\w)', laag):
                mist.append(f'In de tekst voor de site staat {wat}. Haal die eerst weg.')
        if any(len(n) >= 9 and n in cijfers for n in (re.sub(r'\D', '', contact.get(t, '')) for t in ('telefoon', 'telefoon2'))):
            mist.append('Er staat een telefoonnummer in de tekst voor de site. Haal dat eerst weg.')
    return mist


def naar_site(rij):
    """Een inzending in de vorm die bouw/maak_site.py verwacht. De contactgegevens gaan hier niet mee."""
    p, uit = rij['publiek'], dict(id=str(rij['id']), voorbeeld=rij['bron'] == 'voorbeeld')

    def paar(x):
        return x[0], x[1] or x[0]

    def maand(x):
        return tuple(map(int, x.split('-'))) if re.fullmatch(r'\d{4}-\d\d', x) else x or None

    for naam, vorm in VELDEN[rij['soort']].items():
        w = p[naam]
        uit[naam] = paar(w) if vorm == 't' else maand(w) if vorm == 'd' else [paar(x) for x in w] if vorm == 'l' else w
    if 'inzet' in uit:
        uit['dagen'] = int(p['inzet']) if p['inzet'].isdigit() else None
        uit['inzet'] = '' if uit['dagen'] else p['inzet']
    return uit


def uit_voorbeeld(soort, d):
    """Omgekeerd: een voorbeeld uit bouw/gegevens.py in de vorm van de opslag."""
    p = {}
    for naam, vorm in VELDEN[soort].items():
        w = d.get(naam)
        if naam == 'inzet':
            w = str(d['dagen'])
        elif naam == 'aanbevolen':
            w = d['partner'] != 'onafhankelijk'
        elif vorm == 'd':
            w = f'{w[0]}-{w[1]:02}' if w else ''
        elif vorm == 't':
            w = [w, w] if isinstance(w, str) else list(w)
        elif vorm == 'l':
            w = [[x, x] if isinstance(x, str) else list(x) for x in w]
        p[naam] = w
    return p
