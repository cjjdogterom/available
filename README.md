# The SAP Expert Base

Website van The SAP Expert Base, een product van Available Consultancy: vraag en aanbod van SAP-consultants, in het Nederlands en het Engels.

## Starten

Dubbelklik op `Start site en beheer.command`, of:

```bash
python3 beheer/server.py
```

De site staat dan op http://127.0.0.1:4173 en het beheer op http://127.0.0.1:4173/beheer/. De eerste keer kiest u daar een wachtwoord. Er is alleen Python 3.12 of nieuwer nodig, verder niets.

## Beheer

- Wie een formulier op de site invult, krijgt een nummer. De inzending staat meteen in het beheer onder Nieuw, en nog niet op de site.
- In het beheer kunt u een inzending aanpassen, op de site zetten of eraf halen, doormailen, afhandelen, archiveren en verwijderen. Contactgegevens komen nooit op de site.
- Zodra er iets echts in een lijst staat, laat de site de voorbeelden uit die lijst weg.
- Alles staat in `prive/expertbase.sqlite`. Maak daar af en toe een kopie van.
- Wachtwoord vergeten: `python3 beheer/server.py wachtwoord`.
- Een oude Access-database overnemen in het archief: `python3 beheer/inlezen.py seb.mdb`.

| Bestand in `beheer/` | Wat het doet |
| --- | --- |
| `server.py` | Site, formulieren, inloggen en beheer |
| `opslag.py` | De database |
| `omzetten.py` | Van formulier naar velden, en de controle voordat iets op de site mag |
| `access.py`, `inlezen.py` | De oude Access-database lezen en overnemen |
| `pagina/` | Het scherm van het beheer |

Zonder deze server, dus als gewone losse pagina's, werkt de site ook. De formulieren maken dan een e-mail.

### Online zetten

Nodig is een server waarop Python draait, met daarvoor een webserver die https regelt. Zet `ACHTER_PROXY=1` en laat die webserver `X-Forwarded-For` en `X-Forwarded-Proto` zelf invullen. De server toont dan bij het starten een code waarmee u het eerste wachtwoord instelt.

## Aanpassen

De pagina's worden gemaakt door een script. Wijzig de HTML-bestanden dus niet met de hand, want die worden overschreven.

| Wat | Waar |
| --- | --- |
| Links, en de voorbeelden waarmee een nieuwe database begint | `bouw/gegevens.py` |
| Vaste teksten | `bouw/maak_site.py` |
| Algemene voorwaarden | `bouw/voorwaarden.txt` |
| Kleuren en vormen | `css/style.css` |
| Zoeken, filteren en formulieren | `js/main.js` |

Daarna de pagina's opnieuw maken:

```bash
python3 -B bouw/maak_site.py
```

Start daarna de server opnieuw.

## Goed om te weten

- De aanvragen, consultants en bedrijven op de site zijn voorbeelden en staan ook zo vermeld.
- De databases (`prive/` en `*.mdb`) horen niet in deze repo: ze bevatten persoonsgegevens en de repo is openbaar. `.gitignore` laat daarom alleen de bestanden van de site door.
