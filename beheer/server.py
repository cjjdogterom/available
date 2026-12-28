"""De site met het beheer erachter.

Starten, vanuit de hoofdmap:  python3 beheer/server.py            site op http://127.0.0.1:4173, beheer op /beheer/
Wachtwoord vergeten:          python3 beheer/server.py wachtwoord

De inzendingen staan in prive/expertbase.sqlite. Alleen de pagina's, de stijl, het script en de afbeeldingen zijn op te vragen;
andere bestanden in de map geeft de server nooit.

Instellingen via de omgeving, voor als de site op een echte server staat:
  HOST, PORT      waar de server luistert (standaard 127.0.0.1 en 4173)
  GEGEVENS        map voor de database (standaard prive/)
  ACHTER_PROXY=1  als er een webserver met https voor staat die X-Forwarded-For en X-Forwarded-Proto zelf invult
"""
import getpass
import hmac
import json
import os
import secrets
import sys
import threading
import time
import traceback
from collections import defaultdict, deque
from http.cookies import SimpleCookie
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from urllib.parse import urlsplit

import omzetten as o
from opslag import SOORTEN, STATUSSEN, Opslag, nu

import maak_site  # staat in bouw/; omzetten.py zet die map op het zoekpad

HIER = Path(__file__).resolve().parent
SITE = HIER.parent
PROXY = os.environ.get('ACHTER_PROXY') == '1'
MAX_VERZOEK = 200_000
MIN_WACHTWOORD = 10
STATUSNAAM = {'nieuw': 'Nieuw', 'behandeling': 'In behandeling', 'klaar': 'Afgehandeld', 'archief': 'Archief'}

BESTANDEN = {f'/{p.relative_to(SITE).as_posix()}': (p, soort) for map_, patroon, soort in (
    ('css', '*.css', 'text/css'), ('js', '*.js', 'text/javascript'), ('img', '*.svg', 'image/svg+xml')) for p in (SITE / map_).glob(patroon)}
BEHEER = {'/beheer/': (HIER / 'pagina/index.html', 'text/html'), '/beheer/beheer.css': (HIER / 'pagina/beheer.css', 'text/css'),
          '/beheer/beheer.js': (HIER / 'pagina/beheer.js', 'text/javascript')}
VEILIG = {'X-Content-Type-Options': 'nosniff', 'X-Frame-Options': 'DENY', 'Referrer-Policy': 'same-origin'}
CSP = ("default-src 'none'; script-src 'self'; connect-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; "
       "font-src https://fonts.gstatic.com; base-uri 'none'; form-action 'none'; frame-ancestors 'none'")


class Fout(Exception):
    def __init__(self, code, melding, **meer):
        super().__init__(melding)
        self.code, self.inhoud = code, dict(fout=melding, **meer)


class Rem:
    """Telt pogingen per bezoeker en houdt ze tegen als het er te veel worden."""
    def __init__(self, aantal, seconden):
        self.aantal, self.seconden, self.tijden, self.slot = aantal, seconden, defaultdict(deque), threading.Lock()

    def vol(self, wie):
        with self.slot:
            tijden, grens = self.tijden[wie], time.monotonic() - self.seconden
            while tijden and tijden[0] < grens:
                tijden.popleft()
            if not tijden:
                del self.tijden[wie]
                return False
            return len(tijden) >= self.aantal

    def tel(self, wie):
        with self.slot:
            self.tijden[wie].append(time.monotonic())

    def wis(self, wie):
        with self.slot:
            self.tijden.pop(wie, None)


class Site:
    """De pagina's, gemaakt uit de database. Na elke wijziging aan de site worden ze opnieuw gemaakt."""
    def __init__(self, opslag):
        self.opslag, self.slot = opslag, threading.Lock()
        self.ververs()

    def ververs(self):
        with self.slot:
            lijsten = self.opslag.voor_site()
            paginas = maak_site.alle_paginas(lijsten['vraag'], lijsten['aanbod'], lijsten['bedrijf'])
            self.paginas = {f'/{pad}': html.encode() for pad, html in paginas.items()}
            self.paginas |= {'/': self.paginas['/index.html'], '/en/': self.paginas['/en/index.html']}


class Server(ThreadingHTTPServer):
    daemon_threads = True
    request_queue_size = 128

    def __init__(self, adres, opslag):
        self.opslag, self.site = opslag, Site(opslag)
        self.inlog_rem, self.form_rem = Rem(5, 600), Rem(20, 3600)
        self.code = None if opslag.heeft_wachtwoord() else secrets.token_hex(4)
        super().__init__(adres, Verzoek)


class Verzoek(BaseHTTPRequestHandler):
    protocol_version = 'HTTP/1.1'
    server_version, sys_version = 'ExpertBase', ''
    timeout = 30

    # ---------- Hulp ----------
    def log_message(self, *_):
        pass

    @property
    def bezoeker(self):
        door = self.headers.get('X-Forwarded-For', '') if PROXY else ''
        return door.split(',')[-1].strip() or self.client_address[0]

    @property
    def eigen_computer(self):
        """Waar als de browser op dezelfde computer draait en er geen webserver tussen zit."""
        naam = urlsplit(f'//{self.headers.get("Host", "")}').hostname
        return (self.client_address[0] in ('127.0.0.1', '::1') and naam in ('127.0.0.1', 'localhost')
                and not any(h.lower().startswith('x-forwarded') or h.lower() == 'forwarded' for h in self.headers))

    @property
    def sleutel(self):
        koek = SimpleCookie(self.headers.get('Cookie', '')).get('beheer')
        return koek.value if koek else ''

    def stuur(self, code, inhoud, soort='application/json', **koppen):
        if not isinstance(inhoud, bytes):
            inhoud = json.dumps(inhoud, ensure_ascii=False).encode()
        self.send_response(code)
        self.send_header('Content-Type', soort if soort.startswith('image/') else f'{soort}; charset=utf-8')
        self.send_header('Content-Length', len(inhoud))
        for naam, waarde in (VEILIG | {n.replace('_', '-'): w for n, w in koppen.items()}).items():
            self.send_header(naam, waarde)
        self.end_headers()
        if self.command != 'HEAD':
            self.wfile.write(inhoud)

    def koekje(self, waarde, duur):
        veilig = '; Secure' if PROXY and self.headers.get('X-Forwarded-Proto') == 'https' else ''
        return f'beheer={waarde}; Path=/; Max-Age={duur}; HttpOnly; SameSite=Strict{veilig}'

    def lees(self):
        """De inhoud van een verzoek. Alleen JSON vanaf de eigen site; zo kan een andere site niets versturen namens de beheerder."""
        herkomst = self.headers.get('Origin')
        lengte = int(self.headers.get('Content-Length') or 0) if (self.headers.get('Content-Length') or '0').isdigit() else MAX_VERZOEK + 1
        if lengte > MAX_VERZOEK:
            self.close_connection = True
            raise Fout(413, 'Dit is te veel tekst.')
        ruw = self.rfile.read(lengte)
        if herkomst and urlsplit(herkomst).netloc != self.headers.get('Host'):
            raise Fout(403, 'Dit verzoek komt niet van deze site.')
        if (self.headers.get('Content-Type') or '').split(';')[0] != 'application/json':
            raise Fout(415, 'Alleen JSON.')
        try:
            d = json.loads(ruw or b'{}')
        except ValueError:
            d = None
        if not isinstance(d, dict):
            raise Fout(400, 'De gegevens zijn niet leesbaar.')
        return d

    # ---------- Ophalen ----------
    def do_GET(self):
        pad = urlsplit(self.path).path
        try:
            if pad in self.server.site.paginas:
                self.stuur(200, self.server.site.paginas[pad], 'text/html', Cache_Control='no-cache')
            elif pad in BESTANDEN:
                bestand, soort = BESTANDEN[pad]
                duur = 'max-age=31536000, immutable' if '?v=' in self.path else 'no-cache'
                self.stuur(200, bestand.read_bytes(), soort, Cache_Control=duur)
            elif pad in BEHEER:
                bestand, soort = BEHEER[pad]
                self.stuur(200, bestand.read_bytes(), soort, Cache_Control='no-cache', Content_Security_Policy=CSP, X_Robots_Tag='noindex')
            elif pad in ('/beheer', '/en'):
                self.stuur(301, b'', 'text/plain', Location=f'{pad}/')
            elif pad.startswith('/api/beheer/'):
                self.antwoord(self.beheer_ophalen, pad.removeprefix('/api/beheer/'))
            else:
                self.stuur(404, b'Deze pagina bestaat niet. Ga naar de voorpagina: /', 'text/plain')
        except (BrokenPipeError, ConnectionResetError):
            pass

    do_HEAD = do_GET

    def do_POST(self):
        pad = urlsplit(self.path).path
        try:
            if pad == '/api/inzending':
                self.antwoord(self.inzending)
            elif pad.startswith('/api/beheer/'):
                self.antwoord(self.beheer_wijzigen, pad.removeprefix('/api/beheer/'))
            else:
                self.close_connection = True
                self.stuur(404, dict(fout='Dit adres bestaat niet.'))
        except (BrokenPipeError, ConnectionResetError):
            pass

    def antwoord(self, doe, *args):
        try:
            code, inhoud, koppen = 200, *doe(*args)
        except Fout as f:
            code, inhoud, koppen = f.code, f.inhoud, {}
        except Exception:
            traceback.print_exc()
            code, inhoud, koppen = 500, dict(fout='Er ging iets mis op de server.'), {}
        self.stuur(code, inhoud, Cache_Control='no-store', **koppen)

    # ---------- Formulieren van de site ----------
    def inzending(self):
        d = self.lees()
        if d.get('leeglaten'):  # alleen een robot vult dit verborgen veld in
            return dict(nummer=0), {}
        if self.server.form_rem.vol(self.bezoeker):
            raise Fout(429, 'Er zijn net al veel formulieren verstuurd.')
        soort, waarden, regels = d.get('soort'), d.get('waarden'), d.get('regels')
        if soort not in SOORTEN or not isinstance(waarden, dict) or not isinstance(regels, list) or len(regels) > 60:
            raise Fout(400, 'Het formulier is niet compleet.')
        regels = [[str(x)[:4000] for x in r] for r in regels if isinstance(r, list) and len(r) == 2]
        publiek, contact, hoort_bij = o.uit_formulier(soort, waarden)
        if not contact['naam'] or '@' not in contact['email']:
            raise Fout(400, 'Vul uw naam en e-mailadres in.')
        self.server.form_rem.tel(self.bezoeker)
        taal = 'Engelse' if d.get('taal') == 'en' else 'Nederlandse'
        nummer = self.server.opslag.voeg_toe(soort, 'site', publiek, contact, formulier=regels, hoort_bij=hoort_bij, gemaakt=nu(),
                                             wat=f'Binnengekomen via de {taal} site')
        return dict(nummer=nummer), {}

    # ---------- Beheer ----------
    def moet_ingelogd(self):
        if not (self.sleutel and self.server.opslag.geldig(self.sleutel)):
            raise Fout(401, 'Log eerst in.')

    def inzending_of_404(self, nummer):
        rij = self.server.opslag.een(int(nummer)) if nummer.isdigit() and len(nummer) < 10 else None
        if not rij:
            raise Fout(404, 'Deze inzending bestaat niet meer.')
        return rij | dict(mist=o.wat_mist(rij['soort'], rij['publiek'], rij['contact']))

    def beheer_ophalen(self, wat):
        opslag = self.server.opslag
        if wat == 'stand':
            return dict(wachtwoord=opslag.heeft_wachtwoord(), ingelogd=bool(self.sleutel and opslag.geldig(self.sleutel)), code=not self.eigen_computer), {}
        self.moet_ingelogd()
        if wat == 'inzendingen':
            lijst = opslag.alles()
            for r in lijst:
                del r['formulier']
            g = o.g
            return dict(inzendingen=lijst, keuzes=dict(
                modules=[[c, n, groep] for groep, _, ms in g.GROEPEN for c, n in ms], branches=[[b, n] for b, n in g.BRANCHES], vorm=[[v, n[0]] for v, n in g.VORMEN],
                ervaring=[[v, n[0]] for v, n in g.ERVARING], aantal=[[v, n[0]] for v, n in g.AANTALLEN], partner=[[v, n[0]] for v, n in g.PARTNERS],
                inzet=[['fulltime', 'Fulltime'], ['parttime', 'Parttime']] + [[str(n), f'{n} dag{"en" if n > 1 else ""} per week'] for n in range(1, 6)])), {}
        if wat.startswith('inzending/'):
            return self.inzending_of_404(wat.removeprefix('inzending/')), {}
        raise Fout(404, 'Dit adres bestaat niet.')

    def beheer_wijzigen(self, wat):
        d, opslag = self.lees(), self.server.opslag
        if wat == 'instellen':
            return self.stel_in(d)
        if wat == 'inloggen':
            return self.log_in(d)
        self.moet_ingelogd()
        if wat == 'uitloggen':
            opslag.stop_sessie(self.sleutel)
            return {}, dict(Set_Cookie=self.koekje('', 0))
        if wat == 'wachtwoord':
            self.controleer(d.get('oud'))
            opslag.zet_wachtwoord(self.nieuw_wachtwoord(d.get('nieuw')))
            return {}, dict(Set_Cookie=self.koekje(opslag.nieuwe_sessie(), 43200))
        if wat == 'nieuw':
            if d.get('soort') not in ('vraag', 'aanbod', 'bedrijf'):
                raise Fout(400, 'Kies een vraag, aanbod of bedrijf.')
            nummer = opslag.voeg_toe(d['soort'], 'beheer', o.schoon(d['soort'], {}), {}, gemaakt=nu(), wat='Toegevoegd in het beheer')
            return self.inzending_of_404(str(nummer)), {}
        if wat == 'voorbeelden-weg':
            aantal = opslag.voorbeelden_weg()
            self.server.site.ververs()
            return dict(aantal=aantal), {}
        delen = wat.split('/')
        if delen[0] != 'inzending' or len(delen) != 3:
            raise Fout(404, 'Dit adres bestaat niet.')
        rij = self.inzending_of_404(delen[1])
        doe = {'bewaar': self.bewaar, 'actie': self.actie, 'verwijder': self.verwijder}.get(delen[2])
        if not doe:
            raise Fout(404, 'Dit adres bestaat niet.')
        return doe(rij, d) or self.inzending_of_404(delen[1]), {}

    def bewaar(self, rij, d):
        velden, op_site = {}, rij['openbaar']
        if d.get('gewijzigd') and d['gewijzigd'] != rij['gewijzigd']:
            raise Fout(409, 'Deze inzending is intussen ergens anders gewijzigd. Laad hem opnieuw en probeer het nog eens.')
        if isinstance(d.get('publiek'), dict):
            velden['publiek'] = o.schoon(rij['soort'], d['publiek'], rij['publiek'])
            for naam, vorm in o.VELDEN[rij['soort']].items():
                if vorm in 'dw' and str(d['publiek'].get(naam) or '').strip() and not velden['publiek'][naam]:
                    raise Fout(400, 'Schrijf een maand als maart 2027, of vul direct in.' if vorm == 'd' else 'Dit webadres klopt niet. Schrijf het als www.voorbeeld.nl.', veld=naam)
        if isinstance(d.get('contact'), dict):
            velden['contact'] = {n: str(d['contact'].get(n, rij['contact'].get(n, '')) or '').strip()[:300] for n in o.CONTACT}
        if isinstance(d.get('notitie'), str):
            velden['notitie'] = d['notitie'].strip()[:10000]
        velden = {n: w for n, w in velden.items() if w != rij[n]}
        if not velden:
            return None
        if op_site:
            mist = o.wat_mist(rij['soort'], velden.get('publiek', rij['publiek']), velden.get('contact', rij['contact']))
            if mist:
                raise Fout(400, f'Deze inzending staat op de site, dus dit kan niet zo blijven. {" ".join(mist)}')
        namen = {'publiek': 'de tekst voor de site', 'contact': 'de contactgegevens', 'notitie': 'de notitie'}
        self.server.opslag.wijzig(rij['id'], f'Gewijzigd: {" en ".join(namen[n] for n in velden)}', **velden)
        if op_site:
            self.server.site.ververs()
        return None

    def actie(self, rij, d):
        opslag, wat = self.server.opslag, d.get('actie')
        if wat == 'plaats':
            if rij['mist']:
                raise Fout(400, ' '.join(rij['mist']))
            opslag.wijzig(rij['id'], 'Op de site gezet', openbaar=1, status='behandeling')
        elif wat == 'haal-weg':
            opslag.wijzig(rij['id'], 'Van de site gehaald', openbaar=0)
        elif wat == 'status' and d.get('status') in STATUSSEN:
            dicht = d['status'] in ('klaar', 'archief')
            extra = ' en van de site gehaald' if dicht and rij['openbaar'] else ''
            opslag.wijzig(rij['id'], f'Naar {STATUSNAAM[d["status"]].lower()}{extra}', status=d['status'], openbaar=int(rij['openbaar'] and not dicht))
        elif wat == 'mail' and d.get('aan') in ('inzender', 'opdrachtgever', 'consultant'):
            opslag.noteer(rij['id'], f'E-mail aan de {d["aan"]} klaargezet')
            return None
        else:
            raise Fout(400, 'Deze actie bestaat niet.')
        if rij['soort'] in ('vraag', 'aanbod', 'bedrijf'):
            self.server.site.ververs()
        return None

    def verwijder(self, rij, _):
        self.server.opslag.verwijder(rij['id'])
        if rij['openbaar']:
            self.server.site.ververs()
        return dict(verwijderd=rij['id'])

    # ---------- Inloggen ----------
    @staticmethod
    def nieuw_wachtwoord(w):
        if not isinstance(w, str) or not MIN_WACHTWOORD <= len(w) <= 200:
            raise Fout(400, f'Kies een wachtwoord van minstens {MIN_WACHTWOORD} tekens.')
        return w

    def controleer(self, wachtwoord):
        rem = self.server.inlog_rem
        if rem.vol(self.bezoeker):
            raise Fout(429, 'Te vaak geprobeerd. Wacht tien minuten en probeer het dan opnieuw.')
        rem.tel(self.bezoeker)
        if not isinstance(wachtwoord, str) or len(wachtwoord) > 200 or not self.server.opslag.klopt(wachtwoord):
            raise Fout(403, 'Dit wachtwoord klopt niet.')
        rem.wis(self.bezoeker)

    def log_in(self, d):
        self.controleer(d.get('wachtwoord'))
        return {}, dict(Set_Cookie=self.koekje(self.server.opslag.nieuwe_sessie(), 43200))

    def stel_in(self, d):
        """Het eerste wachtwoord. Op een andere computer is daarvoor de code nodig die de server bij het starten laat zien."""
        opslag, rem = self.server.opslag, self.server.inlog_rem
        if opslag.heeft_wachtwoord():
            raise Fout(403, 'Er is al een wachtwoord ingesteld.')
        if not self.eigen_computer:
            if rem.vol(self.bezoeker):
                raise Fout(429, 'Te vaak geprobeerd. Wacht tien minuten en probeer het dan opnieuw.')
            if not (self.server.code and hmac.compare_digest(str(d.get('code', '')).strip().encode(), self.server.code.encode())):
                rem.tel(self.bezoeker)
                raise Fout(403, 'Deze code klopt niet. De juiste code staat in het venster waarin de server is gestart.')
        if not opslag.zet_wachtwoord(self.nieuw_wachtwoord(d.get('wachtwoord')), alleen_eerste=True):
            raise Fout(403, 'Er is al een wachtwoord ingesteld.')
        self.server.code = None
        return {}, dict(Set_Cookie=self.koekje(opslag.nieuwe_sessie(), 43200))


def vraag_wachtwoord(opslag):
    w = getpass.getpass(f'Nieuw wachtwoord voor het beheer (minstens {MIN_WACHTWOORD} tekens): ')
    if len(w) < MIN_WACHTWOORD or w != getpass.getpass('Nog een keer: '):
        sys.exit('Te kort, of de twee wachtwoorden zijn niet gelijk. Er is niets veranderd.')
    opslag.zet_wachtwoord(w)
    print('Het nieuwe wachtwoord is ingesteld.')


if __name__ == '__main__':
    opslag = Opslag(Path(os.environ.get('GEGEVENS') or SITE / 'prive') / 'expertbase.sqlite')
    if sys.argv[1:] == ['wachtwoord']:
        vraag_wachtwoord(opslag)
        sys.exit()
    host, poort = os.environ.get('HOST', '127.0.0.1'), int(os.environ.get('PORT', 4173))
    try:
        server = Server((host, poort), opslag)
    except OSError:
        sys.exit(f'Poort {poort} is al in gebruik. Waarschijnlijk staat de site al aan: http://{host}:{poort}/')
    print(f'Site:   http://{host}:{poort}/\nBeheer: http://{host}:{poort}/beheer/', flush=True)
    if server.code and (PROXY or host not in ('127.0.0.1', 'localhost')):
        print(f'Code om het eerste wachtwoord in te stellen: {server.code}', flush=True)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        print('\nGestopt.')
