<?php
/* Ingang van het beheer. De code staat in kern/beheer.php; dit bestand moet ook op een oude PHP-versie een nette melding geven. */
if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('Hiervoor is PHP 8.1 of nieuwer nodig. Kies bij de hosting een nieuwere PHP-versie voor dit domein.');
}
require __DIR__ . '/../kern/beheer.php';
