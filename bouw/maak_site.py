"""Maakt alle pagina's van de site, Nederlands en Engels, met de opbouw van de oude SAP Expert Base.

Gebruik, vanuit de hoofdmap:  python3 -B bouw/maak_site.py
Lijsten en links aanpassen:   bouw/gegevens.py
Vaste teksten aanpassen:      dit bestand; t('Nederlands', 'Engels')
Tekeningen:                   bouw/figuren.py
Kleuren en vormen:            css/style.css
De HTML-bestanden zelf niet met de hand wijzigen: die worden overschreven.
"""
import json
import re
import zlib
from datetime import date
from html import escape
from pathlib import Path
from urllib.parse import quote

from figuren import golf, ketting, wiel
from gegevens import (AANBOD, AANTALLEN, BEDRIJVEN, BRANCHES, ERVARING, GROEPEN, LINKS, PARTNERS, VOORBEELD, VORMEN, VRAAG)

HIER = Path(__file__).resolve().parent
SITE = HIER.parent
TAAL = 'nl'

TELEFOON = '020 874 57 01'
EMAIL = 'info@sap-expertbase.nl'
KVK = ''  # nog invullen
LETTERS = 'https://fonts.googleapis.com/css2?family=Funnel+Display:wght@400..800&amp;family=Funnel+Sans:wght@400..700&amp;display=swap'
PER_BLAD = 5  # regels per bladzijde in de lijsten; de oude site had er 10

# sleutel: (Nederlands bestand, Engels bestand)
PAGINAS = {
    'home': ('index.html', 'index.html'),
    'vraag': ('vraag.html', 'requests.html'),
    'aanbod': ('aanbod.html', 'consultants.html'),
    'bedrijven': ('bedrijven.html', 'companies.html'),
    'zoeken': ('zoeken.html', 'search.html'),
    'zoek-module': ('zoeken-module.html', 'search-module.html'),
    'zoek-branche': ('zoeken-branche.html', 'search-industry.html'),
    'zoek-opdracht': ('zoeken-opdracht.html', 'search-assignment.html'),
    'zoek-bedrijf': ('zoeken-bedrijf.html', 'search-company.html'),
    'zoek-tekst': ('zoeken-tekst.html', 'search-text.html'),
    'links': ('links.html', 'links.html'),
    'diensten': ('diensten.html', 'services.html'),
    'voorwaarden': ('voorwaarden.html', None),
    'nieuwe-vraag': ('nieuwe-vraag.html', 'new-request.html'),
    'nieuw-aanbod': ('nieuw-aanbod.html', 'new-profile.html'),
    'nieuw-bedrijf': ('nieuw-bedrijf.html', 'new-company.html'),
    'aanbod-op-vraag': ('aanbod-op-vraag.html', 'respond.html'),
    'gevonden': ('gevonden.html', 'found.html'),
}
MENU = [('home', ('Home', 'Home')), ('vraag', ('Vraag', 'Requests')), ('aanbod', ('Aanbod', 'Consultants')),
        ('bedrijven', ('Bedrijven', 'Companies')), ('zoeken', ('Zoeken', 'Search')), ('links', ('Links', 'Links')),
        ('diensten', ('Diensten', 'Services'))]
NIEUW = [('nieuwe-vraag', ('Nieuwe vraag', 'New request')), ('nieuw-aanbod', ('Nieuw aanbod', 'New profile')), ('nieuw-bedrijf', ('Nieuw bedrijf', 'New company'))]
# Pagina's die in het menu onder een ander onderdeel vallen.
ONDER = {'zoek-module': 'zoeken', 'zoek-branche': 'zoeken', 'zoek-opdracht': 'zoeken', 'zoek-bedrijf': 'zoeken', 'zoek-tekst': 'zoeken',
         'voorwaarden': 'diensten', 'aanbod-op-vraag': 'vraag', 'gevonden': 'aanbod'}

MAANDEN = {'nl': 'januari februari maart april mei juni juli augustus september oktober november december'.split(),
           'en': 'January February March April May June July August September October November December'.split()}


def t(nl, en):
    return nl if TAAL == 'nl' else en


def zin(w):
    """Tekst in de huidige taal; namen die in beide talen gelijk zijn staan er één keer."""
    return w if isinstance(w, str) else t(*w)


def k(w):
    """Hetzelfde als zin(), klaar om in de HTML te zetten."""
    return escape(zin(w), quote=False)


def naar(sleutel):
    nl, en = PAGINAS[sleutel]
    return nl if TAAL == 'nl' else en or f'../{nl}'


def anders(sleutel):
    """Zelfde pagina in de andere taal."""
    nl, en = PAGINAS[sleutel]
    return f'en/{en or PAGINAS["diensten"][1]}' if TAAL == 'nl' else f'../{nl}'


def a(sleutel, tekst, vraag=''):
    return f'<a href="{naar(sleutel)}{vraag}">{tekst}</a>'


def knop(sleutel, tekst, vraag='', klasse=''):
    return f'<a class="knop{klasse}" href="{naar(sleutel)}{vraag}">{tekst}</a>'


def mail(tekst=EMAIL, onderwerp='', klasse=''):
    return f'<a data-mail{f" class={klasse}" if klasse else ""} href="mailto:{EMAIL}{f"?subject={quote(onderwerp)}" if onderwerp else ""}">{tekst}</a>'


def telefoon():
    return f'<a href="tel:+31{TELEFOON[1:].replace(" ", "")}">{t(TELEFOON, "+31 " + TELEFOON[1:])}</a>'


MODULE = {c: n for _, _, ms in GROEPEN for c, n in ms}
GROEP = {c: g for g, _, ms in GROEPEN for c, _ in ms}
BRANCHE, VORM, JAREN, AANTAL, PARTNER = map(dict, (BRANCHES, VORMEN, ERVARING, AANTALLEN, PARTNERS))
NIET = ('Niet opgegeven', 'Not given')


def maandjaar(jm):
    """(2027, 3) wordt maart 2027. Een echte inzending kan ook 'direct' zijn, of leeg."""
    if jm == 'direct':
        return t('Per direct', 'Immediately')
    return f'{MAANDEN[TAAL][jm[1] - 1]} {jm[0]}' if jm else t('In overleg', 'By arrangement')


def vanaf(jm):
    """Voor midden in een zin: vanaf maart 2027, per direct of in overleg."""
    return t('vanaf ', 'from ') + maandjaar(jm) if isinstance(jm, tuple) else klein(maandjaar(jm))


def beschikbaar(d):
    return f'{t("Beschikbaar", "Available")} {vanaf(d["van"])}'


def plaats_vanaf(d):
    return ', '.join(x for x in (zin(d['plaats']), vanaf(d['van'])) if x)


def als_json(gegevens):
    """Gegevens voor in een scripttag."""
    return json.dumps(gegevens, ensure_ascii=False).replace('<', '\\u003c')


def klein(s):
    return s[0].lower() + s[1:]


def opsomming(delen, woord=None):
    woord = woord or t('of', 'or')
    return delen[0] if len(delen) == 1 else f'{", ".join(delen[:-1])} {woord} {delen[-1]}'


def voltijd(d):
    """Fulltime of parttime; bij een inzending staat het aantal dagen er niet altijd bij."""
    soort = d.get('inzet') or (d['dagen'] and ('fulltime' if d['dagen'] == 5 else 'parttime'))
    return {'fulltime': t('Fulltime', 'Full-time'), 'parttime': t('Parttime', 'Part-time')}.get(soort, t('In overleg', 'By arrangement'))


def dagen(d):
    n = d['dagen']
    return t(f'{n} dag{"" if n == 1 else "en"} per week', f'{n} day{"" if n == 1 else "s"} a week') if n else voltijd(d)


def vormen(d):
    return opsomming([klein(k(VORM[v])) for v in d['vorm']]) if d['vorm'] else ''


def tel(lijst, veld, waarde):
    return sum(waarde in d[veld] for d in lijst)


# ---------- Bouwstenen ----------
def opening(kop, *alineas, extra=''):
    """Bovenkant van elke pagina: links de titel, rechts de uitleg. De eerste alinea is groter."""
    tekst = ''.join(f'<p{"" if i else " class=lead"}>{x}</p>' for i, x in enumerate(alineas))
    return f'<section class="opening"><h1>{kop}</h1><div>{tekst}{extra}</div></section>\n'


def kort(code):
    return {'S4': 'S/4'}.get(code, code)


def codes(modules):
    """De modulecodes als labels in de kleur van hun groep; de volledige naam staat in de titel."""
    return '<span class="codes">' + ''.join(f'<abbr class="g-{GROEP[c]}" title="{escape(MODULE[c])}">{kort(c)}</abbr>' for c in modules) + '</span>'


def tegelnaam(code, naam):
    """De naam onder de code, zonder de code tussen haakjes; ABAP heeft geen langere naam."""
    return '' if code == naam else k(re.sub(r' [(].*', '', naam))


def bord(doel, bron):
    """Overzicht van alle modules, in de groepen en volgorde van de oude homepage. Elke tegel is een gewone link."""
    uit = ''
    for g, naam, ms in GROEPEN:
        tegels = ''.join(f'<li><a class="tegel" href="{naar(doel)}?module={c}" data-module="{c}"><b>{kort(c)}</b><i>{tel(bron, "modules", c)}</i><span>{tegelnaam(c, n)}</span></a></li>' for c, n in ms)
        uit += f'<div class="g-{g}"><h3>{k(naam)}</h3><ul>{tegels}</ul></div>\n'
    return f'<div class="bord">{uit}</div>'


def branchelijst(doel, bron):
    return '<ul class="branches">' + ''.join(f'<li>{a(doel, k(n), f"?branche={b}")}<span class="tel">{tel(bron, "branches", b)}</span></li>' for b, n in BRANCHES) + '</ul>'


def branchewiel(doel, bron):
    een, meer = ('consultant', 'consultants') if doel == 'aanbod' else t(('bedrijf', 'bedrijven'), ('company', 'companies'))

    def aantal(b):
        n = tel(bron, 'branches', b)
        return f'{n} {een if n == 1 else meer}'
    return wiel(naar(doel), BRANCHES, 'Industry Solutions', aantal)


def voorbeeld(bron, tekst=None):
    """De regel die zegt dat een lijst uit voorbeelden bestaat. Bij echte gegevens staat hij er niet."""
    tekst = tekst or t('Voorbeeldgegevens. Hier komt de actuele lijst.', 'Sample data. The live list will appear here.')
    return f'<p class="voorbeeld">{tekst}</p>\n' if any(d.get('voorbeeld', VOORBEELD) for d in bron) else ''


def feiten(paren):
    return '<dl class="feiten">' + ''.join(f'<div><dt>{x}</dt><dd>{y}</dd></div>' for x, y in paren if y) + '</dl>'


def rij(d, cellen, detail):
    """Eén regel in een tabel met daaronder de details; het script klapt ze open en dicht."""
    data = ''.join(f' data-{naam}="{" ".join(d[veld])}"' for naam, veld in (('module', 'modules'), ('branche', 'branches'), ('vorm', 'vorm')) if veld in d)
    cel = ''.join(f'<td data-kop="{kop}">{w}</td>' for kop, w in cellen)
    return f'''<tbody data-id="{d['id']}"{data}>
<tr class="rij"><th scope="row">{d['id']}</th><td><button type="button" aria-expanded="true">{k(d['titel'])}</button></td>{cel}</tr>
<tr class="detail"><td colspan="{len(cellen) + 2}"><div>{detail}</div></td></tr>
</tbody>
'''


def modulenamen(d):
    return 'Modules', '<br>'.join(k(MODULE[m]) for m in d['modules'])


def branchenamen(d):
    return t('Branches', 'Industries'), ', '.join(k(BRANCHE[b]) for b in d['branches'])


def rij_vraag(d):
    periode = f'{maandjaar(d["van"])} {t("tot en met", "to the end of")} {maandjaar(d["tot"])}' if d['tot'] else vanaf(d['van'])
    detail = (f'<div class="verhaal"><p>{k(d["tekst"])}</p>{knop("aanbod-op-vraag", t("Reageer op deze vraag", "Respond to this request"), "?id=" + d["id"])}</div>'
              + feiten([(t('Periode', 'Period'), periode), (t('Inzet', 'Time'), dagen(d)), (t('Dienstverband', 'Contract'), vormen(d)), modulenamen(d), branchenamen(d)]))
    return rij(d, [('Modules', codes(d['modules'])), (t('Locatie', 'Location'), k(d['plaats'])), (t('Vanaf', 'From'), maandjaar(d['van']))], detail)


def rij_aanbod(d):
    projecten = ''.join(f'<li>{k(p)}</li>' for p in d['projecten'])
    projecten = f'<h3>{t("Recente projecten", "Recent projects")}</h3><ul>{projecten}</ul>' if projecten else f'<p>{k(d["titel"])}</p>'
    detail = (f'<div class="verhaal">{projecten}{knop("gevonden", t("Ik heb interesse", "I am interested"), "?id=" + d["id"])}</div>'
              + feiten([modulenamen(d), branchenamen(d), (t('Inzet', 'Time'), dagen(d)), (t('Dienstverband', 'Contract'), vormen(d)),
                        (t('Gecertificeerd', 'Certified'), k(d['cert'])), (t('Opleiding', 'Education'), k(d['opleiding']))]))
    return rij(d, [('Modules', codes(d['modules'])), (t('Ervaring', 'Experience'), k(JAREN.get(d['ervaring'], NIET))), (t('Beschikbaar', 'Available'), maandjaar(d['van'])),
                   (t('Inzetbaar', 'Time'), voltijd(d))], detail)


def homepage(d):
    if not d['web']:
        return t('Op aanvraag', 'On request')
    naam = escape(d['web']).replace('.', '.<wbr>', 1)
    return naam if d.get('voorbeeld', VOORBEELD) else f'<a href="https://{escape(d["web"])}" rel="noopener nofollow">{naam}</a>'


def rij_bedrijf(d):
    onderwerp = t(f'Contact met bedrijf {d["id"]}', f'Contact with company {d["id"]}')
    detail = (f'<div class="verhaal"><p>{k(d["tekst"])}</p>{mail(t("Vraag contact aan", "Ask for contact details"), onderwerp, "knop")}</div>' + feiten([branchenamen(d), modulenamen(d)]))
    return rij(d, [(t('Plaats', 'Location'), k(d['plaats'])), (t('Aantal', 'Size'), k(AANTAL.get(d['aantal'], NIET))), ('Partner', k(PARTNER.get(d['partner'], NIET)).replace('iepartner', 'ie&shy;partner')),
                   ('Homepage', homepage(d))], detail)


def keuzelijst(naam, label, paren, alles):
    return f'<label class="keuze">{label}<select data-filter="{naam}"><option value="">{alles}</option>{"".join(f"<option value={chr(34)}{w}{chr(34)}>{k(n)}</option>" for w, n in paren)}</select></label>'


def f_vorm():
    return keuzelijst('vorm', t('Dienstverband', 'Contract'), VORMEN, t('Alle vormen', 'All types'))


def f_branche():
    return keuzelijst('branche', t('Branche', 'Industry'), BRANCHES, t('Alle branches', 'All industries'))


def modulestrook():
    """Filter op module: dezelfde gekleurde codes, als keuzerondjes."""
    alles = t('Alle', 'All')
    vak = f'<label><input type="radio" name="module" value="" checked><span>{alles}</span></label>'
    vak += ''.join(f'<label class="g-{GROEP[c]}" title="{escape(n)}"><input type="radio" name="module" value="{c}" aria-label="{escape(n)}"><span>{kort(c)}</span></label>' for c, n in MODULE.items())
    return f'<fieldset class="strook" data-filter="module"><legend>Module</legend><div>{vak}</div></fieldset>'


PIJL = {'eerste': 'M5 4v12M15 4l-6 6 6 6', 'vorige': 'm13 4-6 6 6 6', 'volgende': 'm7 4 6 6-6 6', 'laatste': 'M15 4v12M5 4l6 6-6 6'}


def lijst(koppen, bron, rij, filter, *, een, meer, leeg, detail):
    blad = dict(zip(PIJL, t(('Eerste bladzijde', 'Vorige bladzijde', 'Volgende bladzijde', 'Laatste bladzijde'), ('First page', 'Previous page', 'Next page', 'Last page'))))
    bladknoppen = ''.join(f'<button type="button" data-blad="{b}" aria-label="{blad[b]}"><svg viewBox="0 0 20 20"><path d="{d}"/></svg></button>' for b, d in PIJL.items())
    return f'''<section class="lijst" data-lijst data-per="{PER_BLAD}" data-een="{een}" data-meer="{meer}" data-voor="{t('voor', 'for')}">
  <div class="filters">{modulestrook()}{filter}</div>
  <div class="lijst-top"><h2 class="stand" aria-live="polite"></h2>{voorbeeld(bron)}</div>
  <table>
<thead><tr>{''.join(f'<th scope="col">{x}</th>' for x in ('ID', *koppen))}</tr></thead>
{''.join(map(rij, bron))}</table>
  <div class="leeg" hidden><p>{leeg}</p><button class="tekstknop" type="button" data-wis>{t('Toon alles', 'Show all')}</button></div>
  <div class="lijst-onder">
    <form class="op-id" data-op-id novalidate>
      <label for="id">{detail}</label>
      <div><input id="id" inputmode="numeric" autocomplete="off" aria-describedby="id-fout" placeholder="ID"><button class="knop" type="submit">Details</button><button class="tekstknop" type="reset">{t('Opnieuw', 'Clear')}</button></div>
      <p class="fout" id="id-fout" role="alert" hidden></p>
    </form>
    <nav class="bladeren" aria-label="{t('Bladzijden', 'Pages')}" hidden><span data-bladstand></span>{bladknoppen}</nav>
  </div>
</section>
'''


# ---------- Formulieren ----------
def veld(naam, label, *, soort='text', auto='off', verplicht='', rijen=0, hulp='', breed=False, kop=''):
    ids = ' '.join(x for x, aan in ((f'hulp-{naam}', hulp), (f'fout-{naam}', verplicht)) if aan)
    b = (f' aria-describedby="{ids}"' if ids else '') + (' required' if verplicht else '')
    el = f'<textarea id="{naam}" name="{naam}" rows="{rijen}"{b}></textarea>' if rijen else f'<input id="{naam}" name="{naam}" type="{soort}" autocomplete="{auto}"{b}>'
    return (f'<div class="veld{" breed" if breed or rijen else ""}{" moet" if verplicht else ""}" data-regel{f" data-kop={chr(34)}{kop}{chr(34)}" if kop else ""}><label for="{naam}">{label}</label>'
            + (f'<p class="hulp" id="hulp-{naam}">{hulp}</p>' if hulp else '') + el + (f'<p class="fout" id="fout-{naam}" hidden>{verplicht}</p>' if verplicht else '') + '</div>\n')


def keus(naam, label, paren, *, soort='checkbox', verplicht='', kop='', raster=False):
    vak = ''.join(f'<label{f" class=g-{GROEP[w]}" if w in GROEP else ""}><input type="{soort}" name="{naam}" value="{w}"><span>{n}</span></label>' for w, n in paren)
    return (f'<fieldset class="veld breed{" moet" if verplicht else ""}" data-regel{f" data-kop={chr(34)}{kop}{chr(34)}" if kop else ""}><legend>{label}</legend>'
            f'<div class="vakjes{" raster" if raster else ""}">{vak}</div>' + (f'<p class="fout" id="fout-{naam}" hidden>{verplicht}</p>' if verplicht else '') + '</fieldset>\n')


def deel(kop, *velden, uitleg=''):
    return f'<section class="deel"><div><h2>{kop}</h2>{f"<p>{uitleg}</p>" if uitleg else ""}</div><div class="velden">\n{"".join(velden)}</div></section>\n'


def v_email():
    return veld('email', 'E-mail', soort='email', auto='email', verplicht=t('Vul een geldig e-mailadres in.', 'Enter a valid email address.'))


def v_id(naam, label, fout):
    return veld('id', label, verplicht=fout, kop=naam)


def bedrijfsgegevens():
    return deel(t('Bedrijfsgegevens', 'Company details'),
                veld('bedrijf', t('Bedrijf', 'Company'), auto='organization', verplicht=t('Vul de naam van het bedrijf in.', 'Enter the company name.')),
                veld('contactpersoon', t('Contactpersoon', 'Contact person'), auto='name', verplicht=t('Vul uw naam in.', 'Enter your name.')),
                veld('adres', t('Adres', 'Address'), auto='street-address'), veld('postcode', t('Postcode', 'Postcode'), auto='postal-code'),
                veld('plaats', t('Plaats', 'City'), auto='address-level2'), veld('telefoon', t('Telefoon', 'Phone'), soort='tel', auto='tel'),
                veld('homepage', 'Homepage', soort='text', auto='url'), v_email())


def profielvelden(oneliner):
    ja_nee = [('ja', t('Ja', 'Yes')), ('nee', t('Nee', 'No'))]

    def project(n):
        return (veld(f'project{n}', f'Project {n}') + veld(f'periode{n}', t('Gedurende', 'Period'), hulp=t('Bijvoorbeeld maart 2024 tot juni 2026', 'For example March 2024 to June 2026'), kop=t(f'Periode project {n}', f'Period of project {n}'))
                + veld(f'werk{n}', t('Werkzaamheden', 'Work done'), rijen=3, kop=t(f'Werkzaamheden project {n}', f'Work on project {n}')))
    return (deel(t('Algemene gegevens', 'General details'),
                 veld('oneliner', 'One-liner', hulp=oneliner, breed=True, verplicht=t('Vat in één regel samen wat u doet.', 'Sum up what you do in one line.')),
                 keus('modules', t('In welke modules heeft u ervaring?', 'Which modules do you have experience with?'), [(c, k(n)) for g, _, ms in GROEPEN if g != 'nieuw' for c, n in ms], kop='Modules', raster=True,
                      verplicht=t('Kies minstens één module.', 'Choose at least one module.')),
                 keus('branches', t('In welke branches (Industry Solutions) heeft u ervaring?', 'Which industries (Industry Solutions) do you have experience in?'), [(b, k(n)) for b, n in BRANCHES], kop=t('Branches', 'Industries'), raster=True),
                 keus('nieuw', t('In welke nieuwe producten heeft u ervaring?', 'Which new products do you have experience with?'), [(c, k(n)) for g, _, ms in GROEPEN if g == 'nieuw' for c, n in ms], kop=t('Nieuwe producten', 'New products'), raster=True))
            + deel(t('Beschikbaarheid en ervaring', 'Availability and experience'),
                   veld('beschikbaar', t('Per wanneer bent u beschikbaar?', 'When are you available?'), kop=t('Beschikbaar', 'Available')),
                   keus('inzet', t('Hoeveel wilt u werken?', 'How much do you want to work?'), [('parttime', t('Parttime', 'Part-time')), ('fulltime', t('Fulltime', 'Full-time'))], soort='radio', kop=t('Inzetbaar', 'Time')),
                   keus('vorm', t('Naar wat voor dienstverband bent u op zoek?', 'What type of contract are you looking for?'), [(v, k(n)) for v, n in VORMEN], kop=t('Dienstverband', 'Contract')),
                   keus('ervaring', t('Hoeveel jaar ervaring heeft u met SAP?', 'How many years of SAP experience do you have?'), [(e, k(n)) for e, n in ERVARING], soort='radio', kop=t('Ervaring met SAP', 'SAP experience')),
                   keus('certificaat', t('Bent u door SAP gecertificeerd?', 'Are you certified by SAP?'), ja_nee, soort='radio', kop=t('Gecertificeerd', 'Certified')),
                   veld('gebied', t('Zo ja, voor welk gebied en welke release?', 'If so, for which area and release?'), kop=t('Certificaat', 'Certificate')))
            + deel(t('Projecten', 'Projects'), project(1), f'<details class="breed meer"><summary>{t("Nog twee projecten toevoegen", "Add two more projects")}</summary><div class="velden">{project(2)}{project(3)}</div></details>\n',
                   uitleg=t('Het meest recente project eerst.', 'Most recent project first.'))
            + deel(t('Opleiding', 'Education'), veld('cursussen', t('Gevolgde SAP-cursussen', 'SAP courses taken'), rijen=3), veld('opleiding', t('Gevolgde opleiding', 'Education'), rijen=3)))


def persoonlijk(uitleg):
    return deel(t('Persoonlijke gegevens', 'Personal details'),
                veld('naam', t('Naam', 'Name'), auto='name', verplicht=t('Vul uw naam in.', 'Enter your name.')), veld('bedrijf', t('Bedrijf, als u dat heeft', 'Company, if any'), auto='organization', kop=t('Bedrijf', 'Company')),
                veld('adres', t('Adres', 'Address'), auto='street-address'), veld('postcode', t('Postcode', 'Postcode'), auto='postal-code'), veld('plaats', t('Woonplaats', 'City'), auto='address-level2'),
                veld('telefoon', t('Telefoon', 'Phone'), soort='tel', auto='tel'), v_email(), uitleg=uitleg)


def formulier(soort, onderwerp, *delen):
    klaar = t('Uw e-mailprogramma opent met de ingevulde gegevens. Gebeurt er niets? Kopieer dan de tekst en mail die naar',
              'Your email program opens with the details filled in. Nothing happening? Copy the text and email it to')
    return f'''<form id="formulier" data-soort="{soort}" data-onderwerp="{onderwerp}" novalidate>
<p class="uitleg">{t('Velden met een sterretje zijn verplicht.', 'Fields with an asterisk are required.')}</p>
{''.join(delen)}<div class="verstuur"><button class="knop" type="submit">{t('Verstuur', 'Send')}</button><button class="tekstknop" type="reset">{t('Opnieuw', 'Clear')}</button></div>
<div class="klaar" id="klaar" tabindex="-1" hidden><p data-klaar>{klaar} {mail()}.</p><button type="button" class="knop licht" id="kopieer">{t('Kopieer de tekst', 'Copy the text')}</button></div>
<div hidden><label>{t('Dit veld leeg laten', 'Leave this field empty')}<input name="leeglaten" tabindex="-1" autocomplete="off"></label></div>
</form>
'''


# ---------- Pagina's ----------
def zoekbalk():
    """Zoeken op tekst; werkt ook zonder script, want het is een gewoon formulier naar de zoekpagina."""
    return f'''<form class="zoekbalk" role="search" action="{naar('zoek-tekst')}"><label for="zoek">{t('Of zoek op tekst', 'Or search by text')}</label><input id="zoek" name="zoek" type="search" autocomplete="off" placeholder="{t('Bijvoorbeeld FI AND Eindhoven', 'For example FI AND Eindhoven')}"><button class="knop" type="submit">{t('Vind', 'Find')}</button></form>'''


def vinder():
    """Het moduleoverzicht met ernaast de uitslag. Zonder script zijn de tegels gewone links naar de lijst."""
    def items(bron, bij):
        return [dict(id=d['id'], titel=zin(d['titel']), modules=d['modules'], bij=bij(d)) for d in bron]
    soorten = {
        'aanbod': dict(kies='Consultants', zin=t('Consultants voor', 'Consultants for'), alle=t('Bekijk in de lijst', 'View in the list'), leeg=t('Op dit moment staat er geen consultant voor deze module in de lijst.', 'There is no consultant for this module in the list right now.'),
                       doe=t('Plaats een nieuwe vraag', 'Post a new request'), doeurl=naar('nieuwe-vraag'), items=items(AANBOD, beschikbaar)),
        'vraag': dict(kies=t('Opdrachten', 'Assignments'), zin=t('Opdrachten in', 'Assignments in'), alle=t('Bekijk in de lijst', 'View in the list'), leeg=t('Op dit moment is er geen vraag naar deze module.', 'There is no request for this module right now.'),
                      doe=t('Schrijf u gratis in', 'Register for free'), doeurl=naar('nieuw-aanbod'), items=items(VRAAG, plaats_vanaf)),
        'bedrijven': dict(kies=t('Bedrijven', 'Companies'), zin=t('Bedrijven voor', 'Companies for'), alle=t('Bekijk in de lijst', 'View in the list'), leeg=t('Op dit moment staat er geen bedrijf voor deze module in de lijst.', 'There is no company for this module in the list right now.'),
                          doe=t('Registreer uw bedrijf', 'Register your company'), doeurl=naar('nieuw-bedrijf'), items=items(BEDRIJVEN, lambda d: zin(d['plaats']))),
    }
    for s in soorten:
        soorten[s]['url'] = naar(s)
    keuzes = ''.join(f'<label><input type="radio" name="soort" value="{s}"{" checked" if s == "aanbod" else ""}><span>{d["kies"]}</span></label>' for s, d in soorten.items())
    zonder = ''.join(f'<li>{a(s, d["kies"])}</li>' for s, d in soorten.items())
    return f'''<div class="vinder" data-vinder>
<fieldset class="soort"><legend>{t('Ik zoek', 'I am looking for')}</legend><div>{keuzes}</div></fieldset>
{bord('aanbod', AANBOD)}<div class="uitslag" data-uitslag aria-live="polite"><ul>{zonder}</ul></div>
<script type="application/json">{als_json(dict(soorten=soorten, namen=MODULE))}</script>
</div>'''


def koppels(aantal):
    """Zoekt bij een vraag de consultant met de meeste modules en branches gemeen; van elke modulegroep hoogstens één."""
    uit, gehad = [], set()
    for v in VRAAG:
        groep = GROEP[v['modules'][0]]
        gelijk = lambda c: (len(set(v['modules']) & set(c['modules'])), len(set(v['branches']) & set(c['branches'])))
        beste = max(AANBOD, key=gelijk, default=None)
        if beste and groep not in gehad and gelijk(beste)[0]:
            gehad.add(groep)
            uit.append((v, beste, [m for m in v['modules'] if m in beste['modules']]))
    return uit[:aantal]


def koppel(v, c, samen):
    """Een aanvraag en een consultant, verbonden door de modules die ze gemeen hebben."""
    return f'''<a href="{naar('vraag')}?id={v['id']}"><b>{k(v['titel'])}</b><span>{k(plaats_vanaf(v))}</span></a>
<div>{ketting()}{codes(samen)}</div>
<a href="{naar('aanbod')}?id={c['id']}"><b>{k(c['titel'])}</b><span>{beschikbaar(c)}</span></a>'''


def proefje(soort, bron):
    """Twee regels uit een lijst, om op de voorpagina te laten zien wat erachter zit."""
    return '<ul class="proefje">' + ''.join(f'<li><a href="{naar(soort)}?id={d["id"]}"><b>{k(d["titel"])}</b>{codes(d["modules"][:2])}</a></li>' for d in bron) + '</ul>'


def twee(bron, *welke):
    """Twee regels voor de voorpagina: liefst de aangewezen regels, anders de eerste twee."""
    return [bron[i] for i in welke] if len(bron) > max(welke) else bron[:2]


def p_home():
    paren = koppels(5)
    match, rest = ''.join(f'<div class="match">{koppel(*x)}</div>' for x in paren[:1]), paren[1:]
    rijen = ''.join(f'<li>{koppel(*x)}</li>' for x in rest)
    vormlijst = ''.join(f'<li><a href="{naar("vraag")}?vorm={v}"><b>{k(n)}</b><span>{aanvragen(tel(VRAAG, "vorm", v))}</span></a></li>' for v, n in VORMEN)
    gekoppeld = f'''<section class="koppels">
  <div class="kopregel"><h2>{t('Wij koppelen vraag aan aanbod', 'We link requests to consultants')}</h2>
  <p>{t('Wat een opdrachtgever zoekt en wie daarbij past: de module is de schakel.', 'What a client needs and who fits the job: the module is the link.')}</p></div>
  <ul>{rijen}</ul>
  {voorbeeld(VRAAG + AANBOD, t('Deze aanvragen en consultants zijn voorbeelden.', 'These requests and consultants are samples.'))}</section>

''' if rest else ''
    return f'''<section class="held">
<div class="held-kop"><div><h1>{t('Vraag en aanbod van SAP-consultants', 'Where SAP requests meet consultants')}</h1>
<p class="lead">{t('De database met de beste SAP-consultants van Nederland. Schrijf u vandaag nog in, dat is gratis.', 'The database with the best SAP consultants in the Netherlands. Register today, it is free.')}</p>
<div class="acties">{knop('nieuwe-vraag', t('Plaats een vraag', 'Post a request'))}{knop('nieuw-aanbod', t('Schrijf u in', 'Register'), klasse=' licht')}</div></div>
{match}</div>
{vinder()}
<div class="held-voet">{zoekbalk()}{voorbeeld(VRAAG + AANBOD + BEDRIJVEN, t('De aantallen en namen zijn voorbeelden.', 'The numbers and names are samples.'))}</div>
</section>

<section class="welkom">
  <h2>{t('Welkom bij de SAP Expert Base', 'Welcome to the SAP Expert Base')}</h2>
  <p class="lead">{t(f'De SAP Expert Base is de plaats op internet waar {a("vraag", "vraag")} en {a("aanbod", "aanbod")} van SAP-consultancy bij elkaar komen.',
                    f'The SAP Expert Base is the place on the internet where {a("vraag", "requests")} for SAP consultancy and available {a("aanbod", "consultants")} come together.')}</p>
  <div class="wegen">
    <div><h3>{t('U zoekt een consultant', 'You need a consultant')}</h3><p>{t(f'Een consultant met de juiste expertise vindt u door te {a("zoek-module", "zoeken per module")} of {a("zoek-branche", "per Industry Solution")}. Staat de juiste expertise er niet bij? Laat ons weten wie u zoekt.',
        f'To find a consultant with the right expertise, {a("zoek-module", "search by module")} or {a("zoek-branche", "by Industry Solution")}. Is the expertise you need not listed? Tell us who you are looking for.')}</p>{knop('nieuwe-vraag', t('Nieuwe vraag', 'New request'), klasse=' licht')}{proefje('aanbod', twee(AANBOD, 3, 5))}</div>
    <div><h3>{t('U bent SAP-consultant', 'You are an SAP consultant')}</h3><p>{t(f'Bekijk de {a("vraag", "actuele vraag")} of {a("zoek-opdracht", "zoek een nieuwe baan of opdracht")}. Met een inschrijving kunnen opdrachtgevers ook u vinden.',
        f'View the {a("vraag", "current requests")} or {a("zoek-opdracht", "search for a new job or assignment")}. Once you register, clients can find you too.')}</p>{knop('nieuw-aanbod', t('Nieuw aanbod', 'New profile'), klasse=' licht')}{proefje('vraag', twee(VRAAG, 3, 6))}</div>
    <div><h3>{t('U heeft een SAP-bedrijf', 'You run an SAP company')}</h3><p>{t(f'Op de {a("bedrijven", "bedrijvenpagina")} staan bedrijven die gespecialiseerd zijn in SAP-implementaties. U kunt uw eigen bedrijf registreren.',
        f'The {a("bedrijven", "companies page")} lists companies that specialise in SAP implementations. You can register your own company.')}</p>{knop('nieuw-bedrijf', t('Nieuw bedrijf', 'New company'), klasse=' licht')}{proefje('bedrijven', BEDRIJVEN[:2])}</div>
  </div>
</section>

{gekoppeld}<section class="gratis">
  <div><h2>{t('No cure, no pay', 'No cure, no pay')}</h2>
  <p class="lead">{t(f'Een {a("nieuwe-vraag", "nieuwe vraag")} of {a("nieuw-aanbod", "nieuw aanbod")} plaatsen is gratis. Wij vragen pas een bemiddelingsfee als opdrachtgever en consultant het eens zijn.',
                    f'Posting a {a("nieuwe-vraag", "new request")} or a {a("nieuw-aanbod", "new profile")} is free. We only charge a placement fee once client and consultant have reached an agreement.')}</p></div>
  <div><h3>{t('Drie vormen van bemiddeling', 'Three types of placement')}</h3><ul class="vormlijst">{vormlijst}</ul></div>
</section>

<section class="gebieden">
  <div><h2>{t('Bedrijven per Industry Solution', 'Companies by Industry Solution')}</h2>{branchelijst('bedrijven', BEDRIJVEN)}</div>
  {branchewiel('bedrijven', BEDRIJVEN)}
</section>

<section class="verder">
  <div><h2>{t('Liever persoonlijk contact?', 'Would you rather talk?')}</h2><p class="groot">{telefoon()}</p><p class="groot">{mail()}</p></div>
  <p>{t(f'Op de {a("links", "linkspagina")} staan interessante SAP-links. Onze algemene voorwaarden en contactgegevens vindt u op de {a("diensten", "dienstenpagina")}.',
        f'The {a("links", "links page")} lists interesting SAP links. Our terms and contact details are on the {a("diensten", "services page")}.')}</p>
</section>
'''


def aanvragen(n):
    return t(f'{n} aanvra{"ag" if n == 1 else "gen"}', f'{n} request{"" if n == 1 else "s"}')


def p_vraag():
    return opening(t('Vraag', 'Requests'),
        t(f'Hieronder ziet u de actuele vraag van de SAP Expert Base. U kunt ook {a("zoek-opdracht", "zoeken naar een bepaald type vraag")}.', f'These are the current requests in the SAP Expert Base. You can also {a("zoek-opdracht", "search for a specific type of request")}.'),
        t(f'Wilt u reageren op een van deze aanvragen? Gebruik dan het {a("aanbod-op-vraag", "formulier aanbod op vraag")}. Ook als uw SAP-expertise hier niet gevraagd wordt, kunt u zich kosteloos {a("nieuw-aanbod", "aanmelden")}.',
          f'Would you like to respond to one of these requests? Use the {a("aanbod-op-vraag", "response form")}. If your SAP expertise is not listed here, you can still {a("nieuw-aanbod", "register")} free of charge.'),
        extra=knop('nieuwe-vraag', t('Plaats gratis een nieuwe vraag', 'Post a new request for free'))) + lijst(
        (t('Gezocht', 'Looking for'), 'Modules', t('Locatie', 'Location'), t('Vanaf', 'From')), VRAAG, rij_vraag, f_vorm(), een=t('aanvraag', 'request'), meer=t('aanvragen', 'requests'),
        leeg=t('Er is geen vraag gevonden die aan uw zoekcriteria voldoet.', 'No request matches your search.'), detail=t('Voor details van een vraag vult u hier het ID in:', 'For the details of a request, enter its ID here:'))


def p_aanbod():
    return opening(t('Aanbod', 'Consultants'),
        t(f'Hieronder ziet u het actuele aanbod van de SAP Expert Base. U kunt ook {a("zoek-module", "consultants zoeken voor een bepaalde module")}.', f'These are the consultants currently in the SAP Expert Base. You can also {a("zoek-module", "search for consultants by module")}.'),
        t(f'Heeft u interesse in een van deze consultants? Laat het ons weten met het {a("gevonden", "formulier gevonden")}. Staat de juiste expertise er niet bij, plaats dan een {a("nieuwe-vraag", "nieuwe vraag")}.',
          f'Are you interested in one of these consultants? Let us know with the {a("gevonden", "consultant found form")}. If the expertise you need is not listed, post a {a("nieuwe-vraag", "new request")}.'),
        extra=knop('nieuw-aanbod', t('Meld u gratis aan als consultant', 'Register as a consultant for free'))) + lijst(
        ('One-liner', 'Modules', t('Ervaring', 'Experience'), t('Beschikbaar', 'Available'), t('Inzetbaar', 'Time')), AANBOD, rij_aanbod, f_branche(), een='consultant', meer='consultants',
        leeg=t('Er is geen consultant gevonden die aan uw zoekcriteria voldoet.', 'No consultant matches your search.'), detail=t('Voor details van een consultant vult u hier het ID in:', 'For the details of a consultant, enter the ID here:'))


def p_bedrijven():
    namen = [d for d in BEDRIJVEN if d.get('aanbevolen', d['partner'] != 'onafhankelijk')][:3]
    logos = ''.join(f'<li><a href="?id={d["id"]}"><b>{k(d["titel"])}</b><span>{k(PARTNER.get(d["partner"], ""))}</span></a></li>' for d in namen)
    return opening(t('Bedrijven', 'Companies'),
        t(f'Op deze pagina vindt u bedrijven die gespecialiseerd zijn in SAP-implementaties. U kunt ook {a("zoek-bedrijf", "een bedrijf zoeken per Industry Solution of branche")}.', f'On this page you will find companies that specialise in SAP implementations. You can also {a("zoek-bedrijf", "search for a company by Industry Solution")}.'),
        t('Zoekt u een goede implementatiepartner? Kijk dan eerst bij de bedrijven die de SAP Expert Base aanbeveelt.', 'Looking for a good implementation partner? Start with the companies recommended by the SAP Expert Base.'),
        extra=knop('nieuw-bedrijf', t('Nieuw bedrijf toevoegen', 'Add a new company'))) + f'''<section class="aanbevolen">
  <h2>{t('Aanbevolen bedrijven', 'Recommended companies')}</h2>
  <ul>{logos}<li class="uw"><a href="{naar('nieuw-bedrijf')}"><b>{t('Hier uw logo?', 'Your logo here?')}</b></a></li></ul>
</section>
''' + lijst((t('Bedrijf', 'Company'), t('Plaats', 'Location'), t('Aantal', 'Size'), 'Partner', 'Homepage'), BEDRIJVEN, rij_bedrijf, f_branche(), een=t('bedrijf', 'company'), meer=t('bedrijven', 'companies'),
            leeg=t('Er is geen bedrijf gevonden dat aan uw zoekcriteria voldoet.', 'No company matches your search.'), detail=t('Voor details van een bedrijf vult u hier het ID in:', 'For the details of a company, enter its ID here:'))


ZOEK = [('zoek-module', ('Consultants zoeken per module', 'Search consultants by module')),
        ('zoek-branche', ('Consultants zoeken per Industry Solution of branche', 'Search consultants by Industry Solution')),
        ('zoek-opdracht', ('Nieuwe baan of nieuwe opdracht zoeken', 'Search for a new job or assignment')),
        ('zoek-bedrijf', ('Bedrijven zoeken per Industry Solution of branche', 'Search companies by Industry Solution')),
        ('zoek-tekst', ('Zoeken op tekst', 'Full-text search'))]


def zoekpagina(sleutel, kop, uitleg, inhoud):
    ook = ''.join(f'<li>{a(s, k(n))}</li>' for s, n in ZOEK if s != sleutel)
    return opening(kop, uitleg) + f'''{inhoud}<section class="ook"><h2>{t('Op een andere manier zoeken', 'Search in another way')}</h2><ul>{ook}</ul></section>
'''


def p_zoeken():
    groepen = [(('Zoeken naar aanbod', 'Search for consultants'), ZOEK[:2]), (('Zoeken naar vraag', 'Search for requests'), ZOEK[2:3]),
               (('Zoeken naar bedrijven', 'Search for companies'), ZOEK[3:4]), (('Op overige manieren zoeken', 'Other ways to search'), ZOEK[4:])]
    rijen = ''.join(f'<div><h2>{k(kop)}</h2><ul>{"".join(f"<li>{a(s, k(n))}</li>" for s, n in p)}</ul></div>' for kop, p in groepen)
    return opening(t('Zoek en vind', 'Search and find'), t('U kunt op verschillende manieren zoeken in de SAP Expert Base.', 'There are several ways to search the SAP Expert Base.'),
                   t(f'Zoekt u persoonlijk contact? Bel dan {telefoon()}.', f'Would you rather talk to someone? Call {telefoon()}.')) + f'''<section class="zoekwijzer">{rijen}</section>
'''


def p_zoek_module():
    return zoekpagina('zoek-module', t('Zoeken per module', 'Search by module'), t(f'Ik zoek consultants gespecialiseerd in een module. Klik op een module, of bekijk {a("aanbod", "alle modules")}.', f'I am looking for consultants specialising in a module. Click a module, or view {a("aanbod", "all modules")}.'),
                      f'<section class="heelbord">{bord("aanbod", AANBOD)}{voorbeeld(AANBOD, t("De aantallen zijn voorbeelden.", "The numbers are samples."))}</section>\n')


def branchezoeker(sleutel, kop, uitleg, doel, bron):
    return zoekpagina(sleutel, kop, uitleg, f'<section class="gebieden"><div>{branchelijst(doel, bron)}{voorbeeld(bron, t("De aantallen zijn voorbeelden.", "The numbers are samples."))}</div>{branchewiel(doel, bron)}</section>\n')


def p_zoek_branche():
    return branchezoeker('zoek-branche', t('Zoeken per branche', 'Search by industry'), t(f'Ik zoek consultants met ervaring in een branche of Industry Solution. Klik op een naam of op het wiel, of bekijk {a("aanbod", "alle consultants")}.',
        f'I am looking for consultants with experience in an industry or Industry Solution. Click a name or the wheel, or view {a("aanbod", "all consultants")}.'), 'aanbod', AANBOD)


def p_zoek_bedrijf():
    return branchezoeker('zoek-bedrijf', t('Bedrijven zoeken', 'Search companies'), t(f'Ik zoek bedrijven gespecialiseerd in een branche of Industry Solution. Klik op een naam of op het wiel, of bekijk {a("bedrijven", "alle bedrijven")}.',
        f'I am looking for companies specialising in an industry or Industry Solution. Click a name or the wheel, or view {a("bedrijven", "all companies")}.'), 'bedrijven', BEDRIJVEN)


def p_zoek_opdracht():
    zin = {'freelance': ('Ik zoek een freelanceopdracht', 'I am looking for a freelance assignment'), 'vast': ('Ik zoek een vast dienstverband', 'I am looking for permanent employment'),
           'tijdelijk': ('Ik zoek een tijdelijk dienstverband', 'I am looking for fixed-term employment')}
    rijen = ''.join(f'<li><a href="{naar("vraag")}?vorm={v}"><b>{k(zin[v])}</b><span>{aanvragen(tel(VRAAG, "vorm", v))}</span></a></li>' for v, _ in VORMEN)
    return zoekpagina('zoek-opdracht', t('Baan of opdracht', 'Job or assignment'), t('Zoek in de SAP Expert Base naar een nieuwe baan of opdracht.', 'Search the SAP Expert Base for a new job or assignment.'),
                      f'<section class="soorten"><ul class="vormlijst">{rijen}</ul>{voorbeeld(VRAAG, t("De aantallen zijn voorbeelden.", "The numbers are samples."))}</section>\n')


def p_zoek_tekst():
    index = []
    for soort, bron, naam in (('vraag', VRAAG, t('Vraag', 'Request')), ('aanbod', AANBOD, 'Consultant'), ('bedrijven', BEDRIJVEN, t('Bedrijf', 'Company'))):
        for d in bron:
            extra = [d[v] for v in ('tekst', 'plaats', 'cert', 'opleiding') if v in d] + d.get('projecten', []) + [VORM[v] for v in d.get('vorm', [])]
            woorden = [zin(d['titel']), *map(zin, extra), *(MODULE[m] for m in d['modules']), *(BRANCHE[b] for b in d['branches']), d['id']]
            index.append(dict(soort=naam, id=d['id'], titel=zin(d['titel']), bij=zin(d['plaats']) if 'plaats' in d else maandjaar(d['van']), url=f'{naar(soort)}?id={d["id"]}', tekst=' '.join(woorden).lower()))
    return zoekpagina('zoek-tekst', t('Zoeken op tekst', 'Full-text search'), t('Zoek naar woorden die in de SAP Expert Base voorkomen. U kunt ze combineren met AND, OR en NOT.', 'Search for words that appear in the SAP Expert Base. You can combine them with AND, OR and NOT.'), f'''<section class="tekstzoeker" data-zoeker>
  <form role="search" novalidate><label for="zoek">{t('Zoek naar', 'Search for')}</label><div><input id="zoek" name="zoek" type="search" autocomplete="off" placeholder="{t('Bijvoorbeeld FI AND Eindhoven', 'For example FI AND Eindhoven')}"><button class="knop" type="submit">{t('Vind', 'Find')}</button><button class="tekstknop" type="reset">{t('Opnieuw', 'Clear')}</button></div></form>
  <p class="stand" aria-live="polite"></p><ul class="treffers"></ul>
  {voorbeeld(VRAAG + AANBOD + BEDRIJVEN)}<script type="application/json">{als_json(index)}</script>
</section>
''')


def p_links():
    rijen = ''
    for kop, links in LINKS:
        uit = ''.join(f'<li><a href="{url}" rel="noopener">{k(n)}</a><span>{k(w)}</span></li>' for url, n, w in links)
        rijen += f'<div><h2>{k(kop)}</h2><ul>{uit}</ul></div>\n'
    return opening('Links', t('Hieronder vindt u een lijst met interessante SAP-sites.', 'Below is a list of interesting SAP sites.')) + f'<section class="linklijst">\n{rijen}</section>\n'


def p_diensten():
    vorm = ''.join(f'<li>{x}</li>' for x in t(('Vast dienstverband', 'Tijdelijk dienstverband', 'Freelanceovereenkomst'), ('Permanent employment', 'Fixed-term employment', 'Freelance contract')))
    sponsor = [t('Uw gegevens met e-mailadres en link in de bedrijvendatabase, plus een logo met link op de bedrijvenpagina.', 'Your details with email address and link in the company database, plus a linked logo on the companies page.'),
               t('Uw gegevens met e-mailadres en link, zonder logo.', 'Your details with email address and link, without a logo.'),
               t('Gratis: alleen uw gegevens, zonder link en e-mailadres.', 'Free: your details only, without link and email address.')]
    vermelding = ''.join(f'<li>{x}</li>' for x in sponsor)
    return opening(t('Diensten', 'Services'),
        t('Op deze pagina vindt u onze diensten, voorwaarden en contactgegevens.', 'On this page you will find our services, terms and contact details.'),
        t('De SAP Expert Base is een product van <strong>Available Consultancy</strong>, een bureau voor arbeidsbemiddeling van automatiseringspersoneel dat volledig gespecialiseerd is in de bemiddeling van SAP-consultants.',
          'The SAP Expert Base is a product of <strong>Available Consultancy</strong>, an agency for the placement of IT staff that specialises entirely in SAP consultants.'),
        t(f'Een {a("nieuwe-vraag", "nieuwe vraag")} of {a("nieuw-aanbod", "nieuw aanbod")} melden is volledig kosteloos. Wij vragen pas een bemiddelingsfee als {a("vraag", "vraag")} (opdrachtgever) en {a("aanbod", "aanbod")} (SAP-consultant) het eens zijn.',
          f'Submitting a {a("nieuwe-vraag", "new request")} or a {a("nieuw-aanbod", "new profile")} is completely free. We only charge a placement fee once {a("vraag", "client")} and {a("aanbod", "SAP consultant")} have reached an agreement.')) + f'''<section class="gratis">
  <div><h2>{t('Drie vormen van bemiddeling', 'Three types of placement')}</h2><p class="lead">{t(f'Zie verder onze {a("voorwaarden", "algemene voorwaarden")}.', f'See also our {a("voorwaarden", "terms and conditions")} (in Dutch).')}</p></div>
  <ul class="vormlijst">{vorm}</ul>
</section>
<section class="extra">
  <h2>{t('Twee extra diensten', 'Two extra services')}</h2>
  <div><h3>{t('Voorkennis bij aanmelding van nieuwe SAP-experts', 'First to hear about new SAP experts')}</h3><p>{t('U krijgt een mail over alle nieuwe SAP-consultants die zich aanmelden bij de SAP Expert Base. Zo kunt u als eerste contact opnemen. Komt u tot overeenstemming met een consultant, dan gaat het bedrag voor deze dienst af van de bemiddelingsfee.',
           'You receive an email about every new SAP consultant who registers with the SAP Expert Base, so you can be the first to get in touch. If you reach an agreement with a consultant, the amount for this service is deducted from the placement fee.')}</p></div>
  <div><h3>{t('Sponsoring en link naar uw eigen site', 'Sponsoring and a link to your own site')}</h3><ul>{vermelding}</ul></div>
  <p>{t(f'Heeft u interesse in een van deze diensten? Stuur ons dan een {mail("mail", "Interesse in een dienst")}, zodat we alles zo snel mogelijk in werking kunnen stellen.', f'Interested in one of these services? Send us an {mail("email", "Interested in a service")} and we will set everything up as soon as possible.')}</p>
</section>
<section class="verder" id="contact">
  <div><h2>Contact</h2><p class="groot">{telefoon()}</p><p class="groot">{mail()}</p></div>
  <p>Staalstraat 46<br>3572 RK Utrecht<br><a href="https://www.openstreetmap.org/search?query=Staalstraat%2046%2C%20Utrecht" rel="noopener">{t('Bekijk op de kaart', 'View on the map')}</a></p>
</section>
'''


def p_voorwaarden():
    artikelen, toc = [], []
    for r in (HIER / 'voorwaarden.txt').read_text('utf-8').splitlines():
        m = re.match(r'Artikel (\d+)\. (.+?)\.?$', r)
        if m:
            artikelen.append([m[1], m[2], ''])
            toc.append(f'<li><a href="#artikel-{m[1]}">{m[1]}. {escape(m[2])}</a></li>')
            continue
        lid = re.match(r'(\d+\.|[a-d]\.|-) (.+)', r)
        if r == 'Toelichting:':
            artikelen[-1][2] += '<h3>Toelichting</h3>'
        elif lid:
            artikelen[-1][2] += f'<p class="{"lid" if lid[1][0].isdigit() else "lid sub"}"><span>{lid[1]}</span>{escape(lid[2])}</p>'
        else:
            artikelen[-1][2] += f'<p>{escape(r)}</p>'
    tekst = ''.join(f'<section id="artikel-{n}"><h2>{n}. {escape(h)}</h2>{b}</section>\n' for n, h, b in artikelen)
    return opening('Algemene voorwaarden', 'Available Consultancy, arbeidsbemiddeling van automatiseringspersoneel') + f'''<div class="voorwaarden"><nav aria-label="Artikelen"><ol>{"".join(toc)}</ol></nav><div>{tekst}</div></div>
'''


def p_nieuwe_vraag():
    return opening(t('Nieuwe vraag', 'New request'), t('Met dit formulier maakt u uw vraag naar SAP-consultants kenbaar. Dat is gratis.', 'Use this form to tell us which SAP consultants you are looking for. It is free.')) + formulier(
        'vraag', t('Nieuwe vraag: {bedrijf}', 'New request: {bedrijf}'), bedrijfsgegevens(),
        deel(t('De vraag', 'Your request'),
             keus('vorm', t('Wat voor dienstverband kunt u bieden?', 'What type of contract can you offer?'), [(v, k(n)) for v, n in VORMEN], kop=t('Dienstverband', 'Contract')),
             veld('locatie', t('Locatie', 'Location'), breed=True), veld('van', t('Van', 'From'), hulp=t('Bijvoorbeeld maart 2027', 'For example March 2027')), veld('tot', t('Tot', 'Until'), hulp=t('Leeg laten als dat nog open is', 'Leave empty if still open')),
             veld('gezocht', t('Gezocht', 'Looking for'), rijen=6, hulp=t('In algemene termen, zonder e-mailadres, bedrijfsnaam of telefoonnummer. Deze tekst komt in de lijst.', 'In general terms, without email address, company name or phone number. This text appears in the list.'),
                  verplicht=t('Beschrijf wie u zoekt.', 'Describe who you are looking for.'))))


def p_nieuw_aanbod():
    return opening(t('Nieuw aanbod', 'New profile'), t('Met dit formulier schrijft u zich gratis in bij de SAP Expert Base.', 'Use this form to register with the SAP Expert Base, free of charge.')) + formulier(
        'aanbod', t('Nieuw aanbod: {oneliner}', 'New profile: {oneliner}'), profielvelden(t('Hiermee staat u in de lijst van de SAP Expert Base.', 'This is how you appear in the SAP Expert Base list.')),
        persoonlijk(t('Deze gegevens behandelen wij vertrouwelijk. Ze komen niet in de SAP Expert Base te staan.', 'We treat these details as confidential. They will not appear in the SAP Expert Base.')))


def p_nieuw_bedrijf():
    return opening(t('Nieuw bedrijf', 'New company'), t('Met dit formulier schrijft u uw bedrijf in bij de bedrijvendatabase van de SAP Expert Base.', 'Use this form to add your company to the SAP Expert Base company database.')) + formulier(
        'bedrijf', t('Nieuw bedrijf: {bedrijf}', 'New company: {bedrijf}'), bedrijfsgegevens(),
        deel(t('Ervaring', 'Experience'),
             keus('branches', t('In welke branches (Industry Solutions) heeft u ervaring?', 'Which industries (Industry Solutions) do you have experience in?'), [(b, k(n)) for b, n in BRANCHES], kop=t('Branches', 'Industries'), raster=True),
             keus('aantal', t('Hoeveel SAP-consultants heeft u?', 'How many SAP consultants do you have?'), [(w, k(n)) for w, n in AANTALLEN], soort='radio', kop=t('Aantal SAP-consultants', 'Number of SAP consultants')),
             keus('partner', t('Bent u partner van SAP?', 'Are you an SAP partner?'), [(w, k(n)) for w, n in PARTNERS], soort='radio', kop='Partner'),
             veld('percentage', t('Percentage gecertificeerde consultants', 'Percentage of certified consultants')), veld('referenties', t('Projectreferenties', 'Project references'), rijen=4)),
        deel(t('Opties', 'Options'),
             keus('optie', t('Hoe wilt u in de database staan?', 'How would you like to be listed?'),
                  [('logo', t('Met link, e-mailadres en logo op de bedrijvenpagina', 'With link, email address and logo on the companies page')),
                   ('link', t('Met link en e-mailadres', 'With link and email address')), ('gratis', t('Gratis, zonder link en e-mailadres', 'Free, without link and email address'))], soort='radio', kop=t('Vermelding', 'Listing'))))


def p_aanbod_op_vraag():
    return opening(t('Aanbod op vraag', 'Respond'), 
        t(f'Met dit formulier reageert u op een {a("vraag", "vraag")} uit de SAP Expert Base.', f'Use this form to respond to a {a("vraag", "request")} in the SAP Expert Base.'),
        t(f'Wij sturen uw gegevens zo snel mogelijk naar de opdrachtgever. Ze komen niet in de SAP Expert Base te staan. Wilt u zich ook inschrijven? Vul dan het formulier {a("nieuw-aanbod", "nieuw aanbod")} in.',
          f'We forward your details to the client as soon as possible. They will not appear in the SAP Expert Base. Would you like to register as well? Fill in the {a("nieuw-aanbod", "new profile")} form.')) + formulier(
        'reactie', t('Aanbod op vraag {id}', 'Response to request {id}'), deel(t('De vraag', 'The request'), v_id(t('Reactie op vraag', 'Response to request'), t('Ik reageer op vraag-ID', 'I am responding to request ID'), t('Vul het ID van de vraag in.', 'Enter the ID of the request.'))),
        profielvelden(t('Hiermee presenteert u zich aan de opdrachtgever.', 'This is how you present yourself to the client.')), persoonlijk(t('Deze gegevens behandelen wij vertrouwelijk.', 'We treat these details as confidential.')))


def p_gevonden():
    return opening(t('Gevonden', 'Found'), 
        t(f'Met dit formulier reageert u op {a("aanbod", "aanbod")} uit de SAP Expert Base.', f'Use this form to tell us you have found a {a("aanbod", "consultant")} in the SAP Expert Base.'),
        t(f'Wij sturen uw gegevens zo snel mogelijk naar de gekozen consultant. Ze komen niet in de SAP Expert Base te staan. Wilt u uw aanvraag wel inschrijven? Vul dan het formulier {a("nieuwe-vraag", "nieuwe vraag")} in.',
          f'We forward your details to the consultant as soon as possible. They will not appear in the SAP Expert Base. Would you like your request to be listed? Fill in the {a("nieuwe-vraag", "new request")} form.')) + formulier(
        'interesse', t('Interesse in aanbod {id}', 'Interested in consultant {id}'), deel(t('De consultant', 'The consultant'), v_id(t('Aanbod-ID', 'Consultant ID'), t('Aanbod-ID van de gevonden consultant', 'ID of the consultant you found'), t('Vul het ID van de consultant in.', 'Enter the ID of the consultant.')),),
        bedrijfsgegevens())


INHOUD = {
    'home': (p_home, ('Vraag en aanbod van SAP-consultants', 'SAP requests and consultants'), ('In de SAP Expert Base komen vraag en aanbod van SAP-consultancy bij elkaar. Plaatsen is gratis: no cure, no pay.', 'The SAP Expert Base brings SAP requests and consultants together. Posting is free: no cure, no pay.')),
    'vraag': (p_vraag, ('Vraag', 'Requests'), ('De actuele vraag naar SAP-consultants.', 'Current requests for SAP consultants.')),
    'aanbod': (p_aanbod, ('Aanbod', 'Consultants'), ('Het actuele aanbod van SAP-consultants, per module en branche.', 'SAP consultants currently available, by module and industry.')),
    'bedrijven': (p_bedrijven, ('Bedrijven', 'Companies'), ('Bedrijven die gespecialiseerd zijn in SAP-implementaties.', 'Companies that specialise in SAP implementations.')),
    'zoeken': (p_zoeken, ('Zoek en vind', 'Search and find'), ('Zoeken in de SAP Expert Base.', 'Search the SAP Expert Base.')),
    'zoek-module': (p_zoek_module, ZOEK[0][1], ('SAP-consultants zoeken per module.', 'Search SAP consultants by module.')),
    'zoek-branche': (p_zoek_branche, ZOEK[1][1], ('SAP-consultants zoeken per Industry Solution of branche.', 'Search SAP consultants by Industry Solution.')),
    'zoek-opdracht': (p_zoek_opdracht, ZOEK[2][1], ('Een nieuwe SAP-baan of SAP-opdracht zoeken.', 'Search for a new SAP job or assignment.')),
    'zoek-bedrijf': (p_zoek_bedrijf, ZOEK[3][1], ('SAP-bedrijven zoeken per Industry Solution of branche.', 'Search SAP companies by Industry Solution.')),
    'zoek-tekst': (p_zoek_tekst, ZOEK[4][1], ('Zoeken op woorden in de SAP Expert Base.', 'Search for words in the SAP Expert Base.')),
    'links': (p_links, ('Links', 'Links'), ('Interessante SAP-sites.', 'Interesting SAP sites.')),
    'diensten': (p_diensten, ('Diensten', 'Services'), ('Diensten, voorwaarden en contactgegevens van Available Consultancy.', 'Services, terms and contact details of Available Consultancy.')),
    'voorwaarden': (p_voorwaarden, ('Algemene voorwaarden', ''), ('Algemene voorwaarden van Available Consultancy.', '')),
    'nieuwe-vraag': (p_nieuwe_vraag, ('Nieuwe vraag', 'New request'), ('Plaats gratis een vraag naar een SAP-consultant.', 'Post a request for an SAP consultant, free of charge.')),
    'nieuw-aanbod': (p_nieuw_aanbod, ('Nieuw aanbod', 'New profile'), ('Schrijf u gratis in als SAP-consultant.', 'Register as an SAP consultant, free of charge.')),
    'nieuw-bedrijf': (p_nieuw_bedrijf, ('Nieuw bedrijf', 'New company'), ('Schrijf uw bedrijf in bij de SAP Expert Base.', 'Add your company to the SAP Expert Base.')),
    'aanbod-op-vraag': (p_aanbod_op_vraag, ('Aanbod op vraag', 'Respond to a request'), ('Reageer op een vraag uit de SAP Expert Base.', 'Respond to a request in the SAP Expert Base.')),
    'gevonden': (p_gevonden, ('Gevonden', 'Consultant found'), ('Laat weten welke consultant u gevonden heeft.', 'Tell us which consultant you have found.')),
}


def versie(pad):
    """Bestand met een kenmerk van de inhoud, zodat browsers na een wijziging niet de oude versie tonen."""
    return f'{pad}?v={zlib.crc32((SITE / pad).read_bytes()):08x}'


def menupunten(paren, sleutel):
    actief = ONDER.get(sleutel, sleutel)
    return ''.join(f'<li><a href="{naar(s)}"{f" aria-current={chr(34)}{chr(112) + "age" if s == sleutel else "true"}{chr(34)}" if s == actief else ""}>{k(n)}</a></li>' for s, n in paren)


def bijeen(html):
    """Houdt woorden als SAP-consultants op één regel; laat tags, scripts en keuzelijsten met rust."""
    return re.sub(r'(<script.*?</script>|<option.*?</option>|<[^>]+>)|(SAP-\w+)', lambda m: m[1] or f'<span class="heel">{m[2]}</span>', html, flags=re.S)


def pagina(sleutel):
    maak, kop, omschrijving = INHOUD[sleutel]
    op = '' if TAAL == 'nl' else '../'
    en_bestaat = PAGINAS[sleutel][1] is not None
    talen = f'<link rel="alternate" hreflang="{"en" if TAAL == "nl" else "nl"}" href="{anders(sleutel)}">\n' if en_bestaat else ''
    andere = 'en' if TAAL == 'nl' else 'nl'
    label = t('English', 'Nederlands')
    extra = '' if en_bestaat else ' title="Services page in English"'
    zoeklinks = ''.join(f'<li>{a(z, k(n))}</li>' for z, n in ZOEK)
    kvk = f'{t("KvK", "Company number")} {KVK}' if KVK else t('KvK-nummer volgt', 'Company number to follow')
    return f'''<!DOCTYPE html>
<html lang="{TAAL}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{k(kop)} | The SAP Expert Base</title>
<meta name="description" content="{k(omschrijving)}">
<meta name="theme-color" content="#FFFFFF">
{talen}<link rel="icon" href="{op}img/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="{LETTERS}">
<link rel="stylesheet" href="{op}{versie('css/style.css')}">
<script>document.documentElement.classList.add('js')</script>
</head>
<body>
<a class="skip" href="#inhoud">{t('Naar de inhoud', 'Skip to content')}</a>
<header class="balk">
  <a class="merk" href="{naar('home')}">{ketting()}<span>SAP Expert Base</span></a>
  <button class="menuknop" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
  <div class="menu" id="menu">
    <nav aria-label="{t('Hoofdmenu', 'Main menu')}"><ul>{menupunten(MENU, sleutel)}</ul></nav>
    <a class="taal" href="{anders(sleutel)}" lang="{andere}" hreflang="{andere}"{extra}>{label}</a>
    <details class="plaats"><summary>{t('Gratis plaatsen', 'Post for free')}</summary><ul>{menupunten(NIEUW, sleutel)}</ul></details>
  </div>
</header>
<main id="inhoud" class="p-{sleutel}">
{bijeen(maak())}</main>
<footer>
  <nav aria-label="{t('Alle pagina’s', 'All pages')}">
    <ul>{menupunten(MENU, sleutel)}</ul>
    <ul>{zoeklinks}</ul>
    <ul>{menupunten(NIEUW, sleutel)}<li>{a('voorwaarden', t('Algemene voorwaarden', 'Terms and conditions (in Dutch)'))}</li></ul>
    <ul><li>{mail()}</li><li>{telefoon()}</li><li>{kvk}</li></ul>
  </nav>
  <p class="merk" aria-hidden="true">{ketting()}<span>SAP Expert Base</span></p>
  <p>© 2000–{date.today().year} The SAP Expert Base, {t('een product van', 'a product of')} Available Consultancy</p>
</footer>
<script src="{op}{versie('js/main.js')}"></script>
</body>
</html>
'''


def alle_paginas(vraag=VRAAG, aanbod=AANBOD, bedrijven=BEDRIJVEN):
    """Alle pagina's als {pad: html}. Het beheer geeft hier de lijsten uit de database mee."""
    global TAAL, VRAAG, AANBOD, BEDRIJVEN
    VRAAG, AANBOD, BEDRIJVEN = vraag, aanbod, bedrijven
    uit = {}
    for TAAL in ('nl', 'en'):
        for sleutel, namen in PAGINAS.items():
            naam = namen[TAAL == 'en']
            if naam:
                uit[f'en/{naam}' if TAAL == 'en' else naam] = pagina(sleutel)
    return uit


if __name__ == '__main__':
    (SITE / 'en').mkdir(exist_ok=True)
    (SITE / 'img/golf.svg').write_text(golf(), 'utf-8')
    paginas = alle_paginas()
    for pad, html in paginas.items():
        (SITE / pad).write_text(html, 'utf-8')
    print(len(paginas), 'pagina’s gemaakt')
