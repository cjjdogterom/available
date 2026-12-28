"""Alle inzendingen in één SQLite-bestand, met de geschiedenis erbij en het wachtwoord van de beheerder."""
import hashlib
import hmac
import json
import secrets
import sqlite3
from contextlib import contextmanager
from datetime import datetime, timedelta
from pathlib import Path

import omzetten as o

SOORTEN = ('vraag', 'aanbod', 'bedrijf', 'reactie', 'interesse')
STATUSSEN = ('nieuw', 'behandeling', 'klaar', 'archief')
SESSIE = timedelta(hours=12)

SCHEMA = f'''
create table if not exists inzending (
  id integer primary key autoincrement,
  soort text not null check (soort in {SOORTEN}),
  status text not null default 'nieuw' check (status in {STATUSSEN}),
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
'''


def nu():
    return datetime.now().isoformat(timespec='seconds')


def _hash(wachtwoord, zout):
    return hashlib.scrypt(wachtwoord.encode(), salt=zout, n=2 ** 15, r=8, p=1, maxmem=2 ** 26).hex()


class Opslag:
    def __init__(self, pad):
        self.pad = Path(pad)
        self.pad.parent.mkdir(parents=True, exist_ok=True)
        with self._db() as db:
            db.executescript(SCHEMA)
            if not db.execute("select 1 from sqlite_sequence where name = 'inzending'").fetchone():
                db.execute("insert into sqlite_sequence (name, seq) values ('inzending', 300)")
                for soort, bron in (('vraag', o.g.VRAAG), ('aanbod', o.g.AANBOD), ('bedrijf', o.g.BEDRIJVEN)):
                    for d in bron:
                        self._voeg_toe(db, soort, 'voorbeeld', o.uit_voorbeeld(soort, d), {}, id=int(d['id']), status='behandeling', openbaar=1)
        self.pad.chmod(0o600)

    @contextmanager
    def _db(self):
        db = sqlite3.connect(self.pad, timeout=10)
        db.row_factory = sqlite3.Row
        db.execute('pragma foreign_keys = on')
        db.execute('pragma secure_delete = on')
        try:
            with db:
                yield db
        finally:
            db.close()

    # ---------- Inzendingen ----------
    def _voeg_toe(self, db, soort, bron, publiek, contact, *, formulier=(), hoort_bij=None, gemaakt=None, wat='', **extra):
        rij = dict(soort=soort, bron=bron, publiek=json.dumps(publiek, ensure_ascii=False), contact=json.dumps(contact, ensure_ascii=False),
                   formulier=json.dumps(list(formulier), ensure_ascii=False), hoort_bij=hoort_bij, gemaakt=gemaakt, gewijzigd=nu(), **extra)
        nummer = db.execute(f'insert into inzending ({", ".join(rij)}) values ({", ".join("?" * len(rij))})', list(rij.values())).lastrowid
        if wat:
            self._noteer(db, nummer, wat)
        return nummer

    @staticmethod
    def _noteer(db, nummer, wat):
        db.execute('insert into gebeurtenis (inzending, tijd, wat) values (?, ?, ?)', (nummer, nu(), wat))

    def voeg_toe(self, soort, bron, publiek, contact, **extra):
        with self._db() as db:
            return self._voeg_toe(db, soort, bron, publiek, contact, **extra)

    @staticmethod
    def _rij(r):
        d = dict(r)
        d.pop('oude_sleutel')
        for veld in ('publiek', 'contact', 'formulier'):
            d[veld] = json.loads(d[veld])
        d['openbaar'] = bool(d['openbaar'])
        return d

    def alles(self):
        with self._db() as db:
            return [self._rij(r) for r in db.execute('select * from inzending order by coalesce(gemaakt, \'\') desc, id desc')]

    def een(self, nummer):
        with self._db() as db:
            r = db.execute('select * from inzending where id = ?', (nummer,)).fetchone()
            if not r:
                return None
            verloop = db.execute('select tijd, wat from gebeurtenis where inzending = ? order by id desc', (nummer,))
            return self._rij(r) | dict(verloop=[dict(x) for x in verloop])

    def wijzig(self, nummer, wat='', **velden):
        for veld in ('publiek', 'contact'):
            if veld in velden:
                velden[veld] = json.dumps(velden[veld], ensure_ascii=False)
        velden['gewijzigd'] = nu()
        with self._db() as db:
            db.execute(f'update inzending set {", ".join(f"{v} = ?" for v in velden)} where id = ?', [*velden.values(), nummer])
            if wat:
                self._noteer(db, nummer, wat)

    def noteer(self, nummer, wat):
        with self._db() as db:
            self._noteer(db, nummer, wat)

    def verwijder(self, nummer):
        with self._db() as db:
            db.execute('delete from inzending where id = ?', (nummer,))

    def voorbeelden_weg(self):
        with self._db() as db:
            return db.execute("update inzending set openbaar = 0, status = 'archief', gewijzigd = ? where bron = 'voorbeeld' and openbaar = 1", (nu(),)).rowcount

    def voor_site(self):
        """De drie lijsten voor de site. Zodra er iets echts in een lijst staat, verdwijnen de voorbeelden uit die lijst."""
        uit = {}
        with self._db() as db:
            for soort in ('vraag', 'aanbod', 'bedrijf'):
                rijen = [self._rij(r) for r in db.execute('select * from inzending where openbaar = 1 and soort = ? order by id desc', (soort,))]
                echt = [r for r in rijen if r['bron'] != 'voorbeeld']
                uit[soort] = [o.naar_site(r) for r in echt or rijen]
        return uit

    # ---------- Wachtwoord en sessies ----------
    def _instelling(self, db, naam):
        r = db.execute('select waarde from instelling where naam = ?', (naam,)).fetchone()
        return r and r['waarde']

    def heeft_wachtwoord(self):
        with self._db() as db:
            return bool(self._instelling(db, 'wachtwoord'))

    def zet_wachtwoord(self, wachtwoord, *, alleen_eerste=False):
        """Een nieuw wachtwoord maakt alle lopende sessies ongeldig."""
        zout = secrets.token_bytes(16)
        waarde = f'{zout.hex()}:{_hash(wachtwoord, zout)}'
        with self._db() as db:
            soort = 'insert or ignore' if alleen_eerste else 'insert or replace'
            gelukt = db.execute(f"{soort} into instelling (naam, waarde) values ('wachtwoord', ?)", (waarde,)).rowcount
            if gelukt:
                db.execute('delete from sessie')
            return bool(gelukt)

    def klopt(self, wachtwoord):
        with self._db() as db:
            zout, goed = (self._instelling(db, 'wachtwoord') or f'{"00" * 16}:').split(':')
        return hmac.compare_digest(_hash(wachtwoord, bytes.fromhex(zout)), goed)

    def nieuwe_sessie(self):
        sleutel = secrets.token_urlsafe(32)
        with self._db() as db:
            db.execute('delete from sessie where verloopt < ?', (nu(),))
            db.execute('insert into sessie values (?, ?)', (hashlib.sha256(sleutel.encode()).hexdigest(), (datetime.now() + SESSIE).isoformat(timespec='seconds')))
        return sleutel

    def geldig(self, sleutel):
        with self._db() as db:
            return bool(db.execute('select 1 from sessie where sleutel = ? and verloopt > ?', (hashlib.sha256(sleutel.encode()).hexdigest(), nu())).fetchone())

    def stop_sessie(self, sleutel):
        with self._db() as db:
            db.execute('delete from sessie where sleutel = ?', (hashlib.sha256(sleutel.encode()).hexdigest(),))
