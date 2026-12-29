# The SAP Expert Base

Website van The SAP Expert Base, een product van Available Consultancy: vraag en aanbod van SAP-consultants, in het Nederlands en het Engels, met een beheer voor de inzendingen.

De site bestaat uit gewone HTML-pagina's. Alleen de formulieren en het beheer gebruiken PHP (8.1 of nieuwer, met SQLite en mbstring). Er is geen MySQL-database nodig.

## Beheer

- Het beheer heeft een geheime link, `beheer/?` met daarachter een lange code. Die link staat nergens op de site. Zonder de juiste code bestaat de pagina niet, en daarna is ook een wachtwoord nodig.
- De link staat in `prive/geheime-link.txt`. In het beheer kunt u hem onder Geheime link kopiëren of vervangen.
- Wie een formulier op de site invult, krijgt een nummer. De inzending staat meteen in het beheer onder Nieuw, en nog niet op de site.
- In het beheer kunt u een inzending aanpassen, op de site zetten of eraf halen, doormailen, afhandelen, archiveren en verwijderen. Contactgegevens komen nooit op de site.
- Zodra er iets echts in een lijst staat, laat de site de voorbeelden uit die lijst weg.
- Wachtwoord vergeten: zet in de map `prive` een leeg bestand met de naam `wachtwoord-vergeten` en open de geheime link. U kiest dan een nieuw wachtwoord.
- Alles staat in `prive/expertbase.sqlite`. Maak daar af en toe een kopie van.

## Op de hosting zetten (Yourhosting, Plesk)

1. Dubbelklik op `Maak pakket voor de hosting.command`. In de map `uploaden` staan daarna twee zipbestanden. Upload nooit de hele projectmap: daar staan ook de oude databases in.
2. Kies in Plesk bij de PHP-instellingen van het domein versie 8.1 of nieuwer, en zet SSL aan.
3. Open Bestandsbeheer. Bewaar eerst een kopie van de oude site en maak `httpdocs` dan leeg.
4. Zet `1 site.zip` in `httpdocs` en pak hem daar uit.
5. Ga één map omhoog, naast `httpdocs`. Zet daar `2 gegevens, alleen de eerste keer.zip` neer en pak hem uit. Er staat nu een map `prive` naast `httpdocs`.
6. Verwijder beide zipbestanden van de hosting.
7. Open de geheime link op het eigen domein: het adres van de site, met daarachter de regel uit `prive/geheime-link.txt`. Kies een wachtwoord.

Bij een nieuwe versie van de site uploadt u alleen `1 site.zip`, en opent u daarna het beheer één keer. De lijsten staan dan weer goed. Het bestand met gegevens uploadt u niet opnieuw, want dat overschrijft de inzendingen die intussen zijn binnengekomen.

## Op de eigen computer

Dubbelklik op `Start site en beheer.command`. De site staat dan op http://127.0.0.1:4173 en het beheer opent vanzelf. Het bestand gebruikt PHP uit `gereedschap/php`, of anders de PHP die op de computer staat.

## Aanpassen

De pagina's worden gemaakt door een script. Wijzig de HTML-bestanden dus niet met de hand, want die worden overschreven.

| Wat | Waar |
| --- | --- |
| Vaste teksten | `kern/paginas.php` |
| Links, keuzelijsten, en de voorbeelden waarmee een nieuwe database begint | `kern/gegevens.php` |
| Algemene voorwaarden | `kern/voorwaarden.txt` |
| Kleuren en vormen | `css/style.css` |
| Zoeken, filteren en formulieren in de browser | `js/main.js` |
| Het scherm van het beheer | `beheer/beheer.js`, `beheer/beheer.css` |
| Inloggen en bewaren | `kern/beheer.php`, `kern/opslag.php` |
| Van formulier naar velden, en de controle voordat iets op de site mag | `inzending.php`, `kern/omzetten.php` |

Daarna de pagina's opnieuw maken met `php bouw/maak_site.php`. Eén bestand om de site te laten zien maakt u met `php bouw/maak_testversie.php`.

## Goed om te weten

- De aanvragen, consultants en bedrijven op de site zijn voorbeelden en staan ook zo vermeld.
- De mappen `prive` en `uploaden` en de oude databases (`*.mdb`) horen niet in deze repo: ze bevatten persoonsgegevens en de repo is openbaar. `.gitignore` laat daarom alleen de bestanden van de site door.
