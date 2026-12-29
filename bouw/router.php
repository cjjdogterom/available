<?php
/* Alleen voor op de eigen computer:  php -S 127.0.0.1:4173 bouw/router.php
   Doet wat vercel.json online doet: opmaak, scripts en plaatjes gaan zo naar de bezoeker, de rest gaat naar api/index.php. */
declare(strict_types=1);

const EIGEN_COMPUTER = true;
const SOORT_BESTAND = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml'];

$pad = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('~^/(?:(?:css|js|img)/[a-z-]+|beheer/beheer)\.(css|js|svg)$~D', $pad, $m) && is_file(dirname(__DIR__) . $pad)) {
    header('Content-Type: ' . SOORT_BESTAND[$m[1]] . '; charset=utf-8');
    header('Cache-Control: no-cache');
    readfile(dirname(__DIR__) . $pad);
    return;
}
require __DIR__ . '/../api/index.php';
