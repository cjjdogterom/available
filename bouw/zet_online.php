<?php
/* Zet de gegevens van deze computer in de online database, met de geheime link en het wachtwoord erbij. Dat kan één keer:
   staat er online al iets eigens, dan verandert er niets en komt alleen de geheime link op het scherm. */
declare(strict_types=1);
const EIGEN_COMPUTER = true;
const ONLINE = 'https://www.sap-expertbase.nl';
require __DIR__ . '/../kern/site.php';

if (!preg_match('~postgres(?:ql)?://[^\s\'"]+~', (string) getenv('ONLINE_DATABASE'), $adres)) {
    exit("Dit is geen adres van een database. Het hoort te beginnen met postgresql://\n");
}
try {
    $online = new Opslag($adres[0]);
    $aantal = $online->neem_over(opslag());
    echo $aantal ? "Gelukt: er staan nu $aantal inzendingen online.\n" : "Er stonden online al eigen gegevens. Er is niets veranderd.\n";
    echo "\nUw geheime link:\n", ONLINE, '/beheer/?', $online->sleutel(), "\n\nBewaar deze link als bladwijzer en deel hem niet.\n";
} catch (PDOException $fout) {
    exit("De online database is niet bereikbaar, of het adres klopt niet.\n" . preg_replace('~\s+~', ' ', $fout->getMessage()) . "\n");
}
