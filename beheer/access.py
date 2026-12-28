"""Leest tabellen uit een oude Access-database (.mdb, Access 2000 tot en met 2003), zonder extra programma’s.

Het bestand wordt alleen gelezen, nooit gewijzigd.
"""
import datetime
import struct
from pathlib import Path

BLAD = 4096


def _tekst(b):
    if b[:2] != b'\xff\xfe':
        return b.decode('utf-16-le', 'replace')
    uit, klein, i, b = [], True, 0, b[2:]
    while i < len(b):
        if klein:
            if b[i] == 0:
                klein = False
            else:
                uit.append(chr(b[i]))
            i += 1
        elif b[i:i + 1] == b'\x00' and (i + 1 >= len(b)):
            i += 1
        else:
            j = i
            while j + 1 < len(b) and b[j:j + 2] != b'\x00\x00' and b[j] != 0:
                j += 2
            uit.append(b[i:j].decode('utf-16-le', 'replace'))
            i, klein = j + 1, True
    return ''.join(uit)


class Access:
    def __init__(self, pad):
        self.b = Path(pad).read_bytes()
        assert self.b[4:19] == b'Standard Jet DB' and self.b[0x14] == 1, 'geen Access 2000-2003'
        self.namen = {r['Name']: r['Id'] & 0xFFFFFF for r in self._rijen(2) if r['Type'] == 1 and not r['Name'].startswith('MSys')}

    def _blad(self, n):
        return self.b[n * BLAD:(n + 1) * BLAD]

    def kolommen(self, blad):
        d = self._blad(blad)
        volgend = struct.unpack_from('<I', d, 4)[0]
        while volgend:
            e = self._blad(volgend)
            d, volgend = d + e[8:], struct.unpack_from('<I', e, 4)[0]
        aantal, idx = struct.unpack_from('<H', d, 45)[0], struct.unpack_from('<I', d, 51)[0]
        p, kol = 63 + idx * 12, []
        for i in range(aantal):
            q = p + i * 25
            kol.append(dict(soort=d[q], nr=struct.unpack_from('<H', d, q + 5)[0], var=struct.unpack_from('<H', d, q + 7)[0], vast=bool(d[q + 15] & 1), plek=struct.unpack_from('<H', d, q + 21)[0], lengte=struct.unpack_from('<H', d, q + 23)[0]))
        p += aantal * 25
        for k in kol:
            n = struct.unpack_from('<H', d, p)[0]
            k['naam'] = d[p + 2:p + 2 + n].decode('utf-16-le')
            p += 2 + n
        return kol

    def _plek(self, blad, rij):
        d = self._blad(blad)
        o = struct.unpack_from('<H', d, 14 + rij * 2)[0]
        eind = struct.unpack_from('<H', d, 12 + rij * 2)[0] & 0x1FFF if rij else BLAD
        return o, d[o & 0x1FFF:eind]

    def _memo(self, b):
        if len(b) < 12:
            return ''
        lengte, vlag = int.from_bytes(b[:3], 'little'), b[3]
        if vlag & 0x80:
            return _tekst(b[12:12 + lengte])
        rij, blad = b[4], int.from_bytes(b[5:8], 'little')
        if vlag & 0x40:
            return _tekst(self._plek(blad, rij)[1][:lengte])
        uit = b''
        while blad:
            d = self._plek(blad, rij)[1]
            rij, blad = d[0], int.from_bytes(d[1:4], 'little')
            uit += d[4:]
        return _tekst(uit[:lengte])

    def _waarde(self, k, b):
        s = k['soort']
        if s == 10: return _tekst(b)
        if s == 12: return self._memo(b)
        if s == 2: return b[0]
        if s == 3: return struct.unpack('<h', b[:2])[0]
        if s == 4: return struct.unpack('<i', b[:4])[0]
        if s == 5: return struct.unpack('<q', b[:8])[0] / 10000
        if s == 6: return struct.unpack('<f', b[:4])[0]
        if s == 7: return struct.unpack('<d', b[:8])[0]
        if s == 8: return datetime.datetime(1899, 12, 30) + datetime.timedelta(days=struct.unpack('<d', b[:8])[0])
        return b

    def _rijen(self, tabel):
        kol = self.kolommen(tabel)
        for blad in range(1, len(self.b) // BLAD):
            d = self._blad(blad)
            if d[0] != 1 or struct.unpack_from('<I', d, 4)[0] != tabel:
                continue
            for rij in range(struct.unpack_from('<H', d, 12)[0]):
                o, r = self._plek(blad, rij)
                if o & 0x8000:
                    continue
                if o & 0x4000:
                    r = self._plek(int.from_bytes(r[1:4], 'little'), r[0])[1]
                n = struct.unpack_from('<H', r, 0)[0]
                mb = (n + 7) // 8
                masker, var = r[-mb:], struct.unpack_from('<H', r, len(r) - mb - 2)[0]
                grens = [struct.unpack_from('<H', r, len(r) - mb - 4 - 2 * i)[0] for i in range(var + 1)] if var or any(not k['vast'] for k in kol) else []
                uit = {}
                for k in kol:
                    er = k['nr'] < n and bool(masker[k['nr'] // 8] >> (k['nr'] % 8) & 1)
                    if k['soort'] == 1:
                        uit[k['naam']] = er
                    elif not er:
                        uit[k['naam']] = None
                    elif k['vast']:
                        uit[k['naam']] = self._waarde(k, r[2 + k['plek']:2 + k['plek'] + max(k['lengte'], 1)])
                    else:
                        uit[k['naam']] = self._waarde(k, r[grens[k['var']]:grens[k['var'] + 1]]) if k['var'] < var else None
                yield uit

    def rijen(self, naam):
        return list(self._rijen(self.namen[naam]))
