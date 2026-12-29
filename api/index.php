<?php
/* De ingang van de site. Vercel stuurt alles hierheen, behalve opmaak, scripts en plaatjes (zie vercel.json). */
declare(strict_types=1);
ini_set('display_errors', '0');
require __DIR__ . '/../kern/site.php';

$pad = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
match ($pad) {
    '/inzending.php' => require __DIR__ . '/../kern/inzending.php',
    '/beheer/' => require __DIR__ . '/../kern/beheer.php',
    '/en' => header('Location: /en/', true, 308),
    default => toon_pagina(ltrim($pad, '/')),
};
