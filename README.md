# The SAP Expert Base

Website van The SAP Expert Base, een product van Available Consultancy: vraag en aanbod van SAP-consultants, in het Nederlands en het Engels.

## Aanpassen

De pagina's worden gemaakt door een script. Wijzig de HTML-bestanden dus niet met de hand, want die worden overschreven.

| Wat | Waar |
| --- | --- |
| Lijsten met vraag, aanbod, bedrijven en links | `bouw/gegevens.py` |
| Vaste teksten | `bouw/maak_site.py` |
| Algemene voorwaarden | `bouw/voorwaarden.txt` |
| Kleuren en vormen | `css/style.css` |
| Zoeken, filteren en formulieren | `js/main.js` |

Daarna de pagina's opnieuw maken:

```bash
python3 -B bouw/maak_site.py
```

En lokaal bekijken op http://127.0.0.1:4173:

```bash
python3 -m http.server 4173 --bind 127.0.0.1
```

## Goed om te weten

- De aanvragen, consultants en bedrijven op de site zijn voorbeelden en staan ook zo vermeld.
- De oude databases en inzendingen horen niet in deze repo: ze bevatten persoonsgegevens en de repo is openbaar. `.gitignore` laat daarom alleen de bestanden van de site door.
