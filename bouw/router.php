<?php
/* Alleen voor op de eigen computer:  php -S 127.0.0.1:4173 bouw/router.php
   De ingebouwde server van PHP zou anders elk bestand in deze map laten zien, ook de databases. */
declare(strict_types=1);

$pad = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '');
$pad .= in_array($pad, ['/en', '/beheer'], true) ? '/' : '';
$bestand = dirname(__DIR__) . $pad;
if ($pad === '/inzending.php' || $pad === '/beheer/') {
    $_SERVER['SCRIPT_NAME'] = $pad === '/beheer/' ? '/beheer/index.php' : $pad;
    require $pad === '/beheer/' ? "{$bestand}index.php" : $bestand;
    return;
}
$bestand .= str_ends_with($pad, '/') ? 'index.html' : '';
$soort = ['html' => 'text/html', 'css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml'][pathinfo($bestand, PATHINFO_EXTENSION)] ?? '';
if ($soort && preg_match('~^/((en/)?([a-z-]+\.html)?|(css|js|img)/[a-z-]+\.(css|js|svg)|beheer/beheer\.(css|js))$~D', $pad) && is_file($bestand)) {
    header("Content-Type: $soort; charset=utf-8");
    header('Cache-Control: no-cache');
    readfile($bestand);
    return;
}
http_response_code(404);
echo 'Deze pagina bestaat niet.';
