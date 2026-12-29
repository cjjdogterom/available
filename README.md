# The SAP Expert Base

Website van The SAP Expert Base, een product van Available Consultancy: vraag en aanbod van SAP-consultants, in het Nederlands en het Engels, met een beheer voor de inzendingen.

De site draait op Vercel, met PHP (`vercel-php`, zie `vercel.json`). De inzendingen staan in een Postgres-database van Neon, die in Vercel aan het project is gekoppeld. Wat op de branch `main` komt, zet Vercel vanzelf online.

## Beheer

- Het beheer heeft een geheime link, `beheer/?` met daarachter een lange code. Die link staat nergens op de site. Zonder de juiste code bestaat de pagina niet, en daarna is ook een wachtwoord nodig. Onder Geheime link kunt u hem kopiëren of vervangen.
- Wie een formulier op de site invult, krijgt een nummer. De inzending staat meteen in het beheer onder Nieuw, en nog niet op de site.
- In het beheer kunt u een inzending aanpassen, op de site zetten of eraf halen, doormailen, afhandelen, archiveren en verwijderen. Contactgegevens komen nooit op de site.
- Een wijziging is binnen een paar minuten voor iedereen op de site te zien. Zo lang onthoudt Vercel een pagina.
- Zodra er iets echts in een lijst staat, laat de site de voorbeelden uit die lijst weg.
- Is de database niet bereikbaar, dan opent een formulier een e-mail met de ingevulde gegevens.

## De database koppelen (één keer)

1. Open bij Vercel het project en kies Storage, Create Database, Neon. Kies de regio Frankfurt en het gratis plan, en koppel de database aan dit project.
2. Dubbelklik op deze computer op `Zet gegevens online.command`. Klik op de pagina van de database op Copy Snippet, en druk daarna in het venster op Enter. De inzendingen en de geheime link van deze computer staan dan online. In wat u kopieert zit een wachtwoord: plak het nergens anders.
3. Kies bij Vercel onder Deployments bij de bovenste regel Redeploy. Vanaf dan gebruikt de site de database.
4. Open de geheime link en kies een wachtwoord.

Wachtwoord vergeten: maak bij Vercel onder Settings, Environment Variables de variabele `WACHTWOORD_VERGETEN` met een zelfgekozen woord, en kies Redeploy. Bij de geheime link kiest u dan een nieuw wachtwoord. Elk woord werkt één keer; neem de volgende keer dus een ander woord.

## Op de eigen computer

Dubbelklik op `Start site en beheer.command`. De site staat dan op http://127.0.0.1:4173 en het beheer opent vanzelf. Dat is een versie om iets uit te proberen, met eigen gegevens in `prive/expertbase.sqlite`. Die staat los van wat er online staat. Het bestand gebruikt PHP uit `gereedschap/php`, of anders de PHP die op de computer staat.

## Aanpassen

| Wat | Waar |
| --- | --- |
| Vaste teksten | `kern/paginas.php` |
| Links, keuzelijsten, en de voorbeelden waarmee een nieuwe database begint | `kern/gegevens.php` |
| Algemene voorwaarden | `kern/voorwaarden.txt` |
| Welke vinkjes onder welk formulier staan | `AKKOORD` in `kern/gegevens.php` |
| Kleuren en vormen | `css/style.css` |
| Zoeken, filteren en formulieren in de browser | `js/main.js` |
| Het scherm van het beheer | `beheer/beheer.js`, `beheer/beheer.css` |
| Inloggen en bewaren | `kern/beheer.php`, `kern/opslag.php` |
| Van formulier naar velden, en de controle voordat iets op de site mag | `kern/inzending.php`, `kern/omzetten.php` |
| Welk adres bij welk onderdeel hoort | `vercel.json`, `api/index.php` |

Een wijziging is meteen te zien na het verversen van de pagina. Eén bestand om de site te laten zien maakt u met `php bouw/maak_testversie.php`.

## Goed om te weten

- De aanvragen, consultants en bedrijven op de site zijn voorbeelden en staan ook zo vermeld.
- De mappen `prive` en `uploaden` en de oude databases (`*.mdb`) horen niet in deze repo: ze bevatten persoonsgegevens en de repo is openbaar. `.gitignore` laat daarom alleen de bestanden van de site door.
