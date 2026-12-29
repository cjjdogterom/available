<?php
/* Wat het formulier, het beheer en het maken van de pagina's delen: de map met gegevens, het geheime adres,
   het wegschrijven van de pagina's en het lezen en beantwoorden van verzoeken. */
declare(strict_types=1);

require_once __DIR__ . '/opslag.php';
require_once __DIR__ . '/paginas.php';

date_default_timezone_set('Europe/Amsterdam');

const MAX_VERZOEK = 200_000;
const NODIG = ['pdo_sqlite' => 'SQLite (pdo_sqlite)', 'mbstring' => 'mbstring'];
const DICHT = "Require all denied\n";

/** Een fout die de bezoeker te zien krijgt. */
final class Fout extends Exception
{
    public function __construct(int $code, string $melding, public readonly array $meer = [])
    {
        parent::__construct($melding, $code);
    }
}

// ---------- De map met gegevens ----------
/** Op de hosting staat prive/ naast httpdocs, waar geen bezoeker bij kan. Op de eigen computer staat hij in de map van de site. */
function gegevensmap(): string
{
    static $map;
    if ($map) {
        return $map;
    }
    $site = realpath(SITE);
    $naast = preg_match('~^(httpdocs|httpsdocs|public_html|htdocs|www)$~', basename($site)) ? dirname($site) . '/prive' : '';
    foreach (array_filter([(string) getenv('GEGEVENS'), $naast, "$site/prive"]) as $kies) {
        if (@is_dir($kies) || @mkdir($kies, 0700)) {
            if (!file_exists("$kies/.htaccess")) {
                @file_put_contents("$kies/.htaccess", DICHT);
            }
            return $map = $kies;
        }
    }
    throw new RuntimeException('De map prive kan niet worden gemaakt.');
}

/** Waar als de gegevens op de hosting binnen de map van de site staan. */
function gegevens_in_site(): bool
{
    return !op_deze_computer() && str_starts_with((string) realpath(gegevensmap()), realpath(SITE) . '/');
}

function opslag(): Opslag
{
    static $opslag;
    return $opslag ??= new Opslag(gegevensmap() . '/expertbase.sqlite');
}

// ---------- Het geheime adres ----------
/** De sleutel achter beheer/? in het adres. Hij staat alleen in prive/geheime-link.txt en wordt de eerste keer zelf gemaakt. */
function geheime_sleutel(bool $nieuw = false): string
{
    $bestand = gegevensmap() . '/geheime-link.txt';
    if (!$nieuw && is_file($bestand) && preg_match('/\?([0-9a-f]{24})\b/', (string) file_get_contents($bestand), $m)) {
        return $m[1];
    }
    $sleutel = bin2hex(random_bytes(12));
    schrijf($bestand, "beheer/?$sleutel\n", 0600);
    return $sleutel;
}

// ---------- Pagina's ----------
/** Schrijft een bestand in één keer: een bezoeker krijgt het oude of het nieuwe, nooit een half bestand. */
function schrijf(string $pad, string $inhoud, int $rechten = 0644): void
{
    $tijdelijk = "$pad.nieuw";
    if (@file_put_contents($tijdelijk, $inhoud, LOCK_EX) !== strlen($inhoud) || !@chmod($tijdelijk, $rechten) || !@rename($tijdelijk, $pad)) {
        @unlink($tijdelijk);
        throw new RuntimeException('Kan niet schrijven: ' . basename($pad));
    }
}

/** Maakt alle pagina's opnieuw uit de database en schrijft wat veranderd is. Geeft het aantal gewijzigde pagina's. */
function publiceer(): int
{
    $slot = fopen(gegevensmap() . '/publiceren.slot', 'c');
    flock($slot, LOCK_EX);
    try {
        $aantal = 0;
        foreach ((new Paginas(...opslag()->voor_site()))->alle() as $naam => $html) {
            $pad = SITE . "/$naam";
            if (!is_file($pad) || file_get_contents($pad) !== $html) {
                schrijf($pad, $html);
                $aantal++;
            }
        }
        return $aantal;
    } finally {
        fclose($slot);
    }
}

// ---------- Verzoeken ----------
function op_deze_computer(): bool
{
    return PHP_SAPI === 'cli' || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/^(127\.0\.0\.1|localhost)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '');
}

function met_https(): bool
{
    return !in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['', 'off'], true) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Herkent een bezoeker om te veel pogingen tegen te houden, zonder zijn IP-adres te bewaren. */
function bezoeker(): string
{
    $ip = (string) @inet_pton($_SERVER['REMOTE_ADDR'] ?? '');
    return hash_hmac('sha256', strlen($ip) === 16 ? substr($ip, 0, 8) : $ip, geheime_sleutel());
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

/** Voert iets uit en stuurt het antwoord als JSON. Bij een onverwachte fout staat de oorzaak alleen in het logboek van de server. */
function antwoord(callable $doe): never
{
    try {
        foreach (NODIG as $deel => $naam) {
            extension_loaded($deel) || throw new Fout(500, "Op deze server ontbreekt $naam. Zet dit aan bij de PHP-instellingen van de hosting.");
        }
        [$code, $inhoud] = [200, $doe()];
    } catch (Fout $fout) {
        [$code, $inhoud] = [$fout->getCode(), ['fout' => $fout->getMessage()] + $fout->meer];
    } catch (Throwable $fout) {
        error_log((string) $fout);
        [$code, $inhoud] = [500, ['fout' => $fout instanceof RuntimeException && !$fout instanceof PDOException ? $fout->getMessage() : 'Er ging iets mis op de server.']];
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($inhoud, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
