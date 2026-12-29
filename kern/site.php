<?php
/* Wat de pagina's, het formulier en het beheer delen: de database, het tonen van een pagina, en het lezen en beantwoorden van verzoeken. */
declare(strict_types=1);

require_once __DIR__ . '/opslag.php';
require_once __DIR__ . '/paginas.php';

date_default_timezone_set('Europe/Amsterdam');

const MAX_VERZOEK = 200_000;
/* Hoe lang Vercel een pagina mag onthouden, in seconden. Daarna krijgt nog één bezoeker de oude terwijl Vercel de nieuwe ophaalt.
   Is de database even weg, dan blijft de laatste goede pagina nog een dag staan. */
const ONTHOUD = 'public, s-maxage=60, stale-while-revalidate=300, stale-if-error=86400';

/** Een fout die de bezoeker te zien krijgt. */
final class Fout extends Exception
{
    public function __construct(int $code, string $melding, public readonly array $meer = [])
    {
        parent::__construct($melding, $code);
    }
}

// ---------- De database ----------
/** Het adres van de online database. Vercel geeft dat door zodra er een database aan het project is gekoppeld.
    Op de eigen computer is het een bestand in de map prive, zie bouw/router.php. */
function database(): string
{
    return (string) (getenv('DATABASE_URL') ?: getenv('POSTGRES_URL') ?: (defined('EIGEN_COMPUTER') ? SITE . '/prive/expertbase.sqlite' : ''));
}

function opslag(): Opslag
{
    static $opslag;
    return $opslag ??= new Opslag(database() ?: throw new Fout(503, 'Er is nog geen database gekoppeld.'));
}

// ---------- Pagina's ----------
/** Laat een pagina van de site zien. Zonder database staan er alleen voorbeelden in de lijsten. */
function toon_pagina(string $naam): never
{
    $naam .= in_array($naam, ['', 'en/'], true) ? 'index.html' : '';
    $goed = true;
    try {
        $lijsten = database() ? opslag()->voor_site() : voorbeelden();
    } catch (PDOException $fout) {
        error_log((string) $fout);
        [$goed, $lijsten] = [false, [[], [], []]];
    }
    $html = (new Paginas(...$lijsten))->alle()[$naam] ?? bestaat_niet();
    http_response_code($goed ? 200 : 503);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: ' . ($goed ? 'public, max-age=0, must-revalidate' : 'no-store'));
    if ($goed) {
        header('Vercel-CDN-Cache-Control: ' . ONTHOUD);
    }
    exit($html);
}

function bestaat_niet(): never
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Deze pagina bestaat niet.');
}

// ---------- Verzoeken ----------
function op_deze_computer(): bool
{
    return defined('EIGEN_COMPUTER') && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true)
        && preg_match('/^(127\.0\.0\.1|localhost)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '');
}

function met_https(): bool
{
    return ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Herkent een bezoeker om te veel pogingen tegen te houden, zonder zijn IP-adres te bewaren. Vercel vult X-Forwarded-For zelf in, dus een bezoeker kan het niet namaken. */
function bezoeker(): string
{
    $ip = (string) @inet_pton(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'])[0]));
    return hash_hmac('sha256', strlen($ip) === 16 ? substr($ip, 0, 8) : $ip, opslag()->sleutel());
}

/** De inhoud van een verzoek. Alleen JSON vanaf de eigen site; zo kan een andere site niets versturen namens de beheerder. */
function lees_json(): array
{
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > MAX_VERZOEK || strlen($ruw = (string) file_get_contents('php://input', length: MAX_VERZOEK + 1)) > MAX_VERZOEK) {
        throw new Fout(413, 'Dit is te veel tekst.');
    }
    $herkomst = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($herkomst !== '' && preg_replace('~^https?://~', '', $herkomst) !== ($_SERVER['HTTP_HOST'] ?? '')) {
        throw new Fout(403, 'Dit verzoek komt niet van deze site.');
    }
    if (trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]) !== 'application/json') {
        throw new Fout(415, 'Alleen JSON.');
    }
    $d = json_decode($ruw, true, 16);
    if (!is_array($d) || !str_starts_with(ltrim($ruw), '{')) {
        throw new Fout(400, 'De gegevens zijn niet leesbaar.');
    }
    return $d;
}

/** Voert iets uit en stuurt het antwoord als JSON. Bij een onverwachte fout staat de oorzaak alleen in het logboek van Vercel. */
function antwoord(callable $doe): never
{
    try {
        [$code, $inhoud] = [200, $doe()];
    } catch (Fout $fout) {
        [$code, $inhoud] = [$fout->getCode(), ['fout' => $fout->getMessage()] + $fout->meer];
    } catch (Throwable $fout) {
        error_log((string) $fout);
        [$code, $inhoud] = [500, ['fout' => 'Er ging iets mis op de server. Probeer het zo nog eens.']];
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    exit(json_encode($inhoud, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
}
