"""Neemt de inzendingen uit de oude Access-database over in het beheer.

Gebruik, vanuit de hoofdmap:  python3 beheer/inlezen.py seb.mdb
Alles komt in het archief en staat dus niet op de site. Nog een keer inlezen geeft geen dubbele inzendingen.
"""
import re
import sys
from pathlib import Path

import omzetten as o
from access import Access
from opslag import Opslag

BRANCHE = {'aerospacedefence': 'aerospace', 'consumerproducts': 'consumer', 'engenieeringconstruction': 'engineering', 'engineeringconstruction': 'engineering',
           'highereducationresearch': 'education', 'millproducts': 'mill', 'pharmaceuticals': 'pharma', 'publicsector': 'public', 'serviceprovider': 'service',
           'telecommunications': 'telecom', 'transportation': 'transport'} | {b: b for b in o.BRANCHES}
VORM = {'freelance': 'freelance', 'vast': 'vast', 'tijdelijk': 'tijdelijk'}
AANTAL = {'<25': '25', '0-25': '25', '25-50': '50', '50-100': '100', '100-200': '200', '>200': '200+'}
TABEL = {'Vraag': 'vraag', 'Aanbod': 'aanbod', 'Partner': 'bedrijf', 'Results': 'vraag'}


def tijdstip(r):
    """20-10-99 en 13:01:35 worden 1999-10-20T13:01:35."""
    m = re.fullmatch(r'(\d\d)-(\d\d)-(\d\d)', r.get('Date') or '')
    if not m:
        return r['Timestamp'].isoformat(timespec='seconds') if r.get('Timestamp') else None
    jaar = int(m[3])
    return f'{(1900 if jaar > 50 else 2000) + jaar}-{m[2]}-{m[1]}T{r.get("Time") or "00:00:00"}'


def omgezet(soort, r):
    v = lambda *namen: next((str(r[n]).strip() for n in namen if r.get(n) not in (None, '', True, False)), '')
    contact = dict(naam=v('Naam', 'Contactpersoon', 'Naam_contactpersoon'), bedrijf=v('Bedrijf', 'Naam_bedrijf'), adres=v('Adres'), postcode=v('Postcode'),
                   plaats=v('Plaats', 'Woonplaats'), telefoon=v('Telefoon', 'TelWerk', 'Tel_werk'), telefoon2=v('TelPrive', 'Tel_prive'), email=v('Email'), homepage=v('Homepage'))
    aan = {kolom.lower() for kolom, w in r.items() if w is True or w == 'Yes'}
    keuzes = dict(modules=[m for m in o.MODULES if m.lower() in aan], branches=[b for kolom, b in BRANCHE.items() if kolom in aan])
    if soort == 'vraag':
        gezocht = v('Gezocht', 'Kandidaat')
        p = dict(titel=o.eerste_zin(gezocht), tekst=gezocht, plaats=v('Locatie'), van=v('Van'), tot=v('Tot'), modules=o.modules_in(gezocht),
                 vorm=[x for x in VORM if any(k.startswith(x) for k in aan)])
    elif soort == 'aanbod':
        vormen = ' '.join(v(f'Dienstverband{n}') for n in ('', 1, 2)).lower()
        projecten = [f'{v(f"Van{n}")} tot {v(f"Tot{n}")}: {v(f"Project{n}")}' for n in (1, 2, 3) if v(f'Project{n}')]
        p = dict(titel=v('OneLiner'), van=v('Beschikbaar'), inzet={'fulltime': 'fulltime', 'partime': 'parttime', 'parttime': 'parttime'}.get(v('Inzetbaar').lower(), ''),
                 ervaring='5+' if v('Ervaring').startswith('>') else '', vorm=[x for x in VORM if x in vormen], opleiding=v('Opleiding'), projecten=projecten, **keuzes)
    else:
        p = dict(titel=v('Bedrijf'), plaats=v('Plaats'), aantal=AANTAL.get(v('Aantal').replace(' ', ''), ''), **keuzes)
    formulier = [[kolom, 'Ja' if w is True else str(w).strip()] for kolom, w in r.items() if w not in (None, '', False)]
    return o.schoon(soort, p), contact, formulier


def lees_in(opslag, pad):
    db, nieuw, stond_er_al = Access(pad), 0, 0
    with opslag._db() as doel:
        for tabel in db.namen:
            for r in db.rijen(tabel) if tabel in TABEL else ():
                sleutel = f'{tabel}-{r.get("Nr") or r.get("ID")}'
                if doel.execute('select 1 from inzending where oude_sleutel = ?', (sleutel,)).fetchone():
                    stond_er_al += 1
                    continue
                soort = TABEL[tabel]
                publiek, contact, formulier = omgezet(soort, r)
                opslag._voeg_toe(doel, soort, 'oud', publiek, contact, formulier=formulier, gemaakt=tijdstip(r), status='archief', oude_sleutel=sleutel,
                                 wat='Overgenomen uit de oude database')
                nieuw += 1
    return nieuw, stond_er_al


if __name__ == '__main__':
    opslag = Opslag(Path(__file__).resolve().parent.parent / 'prive/expertbase.sqlite')
    for pad in sys.argv[1:] or sys.exit(__doc__):
        nieuw, stond_er_al = lees_in(opslag, pad)
        print(f'{pad}: {nieuw} overgenomen, {stond_er_al} stonden er al in')
