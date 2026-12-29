<?php
/* Zet inzendingen om: van formulier naar de opslag, en controleert wat er op de site mag.

   Elke inzending heeft twee delen die nooit door elkaar lopen:
     publiek  wat op de site mag staan
     contact  naam, adres, telefoon en e-mail; alleen zichtbaar in het beheer
   Teksten in het publieke deel zijn [Nederlands, Engels]; zonder Engels toont de Engelse site het Nederlands. */
declare(strict_types=1);

require_once __DIR__ . '/gegevens.php';

const CONTACT = ['bedrijf', 'naam', 'adres', 'postcode', 'plaats', 'telefoon', 'telefoon2', 'email', 'homepage'];

/* Welke velden een soort op de site heeft. t = tekst, d = maand, k = één keuze, m = meer keuzes, l = regels, w = webadres, j = ja/nee */
const VELDEN_AANBOD = ['titel' => 't', 'van' => 'd', 'inzet' => 'k', 'ervaring' => 'k', 'vorm' => 'm', 'modules' => 'm', 'branches' => 'm', 'cert' => 't', 'opleiding' => 't', 'projecten' => 'l'];
const VELDEN = [
    'vraag' => ['titel' => 't', 'tekst' => 't', 'plaats' => 't', 'van' => 'd', 'tot' => 'd', 'inzet' => 'k', 'vorm' => 'm', 'modules' => 'm', 'branches' => 'm'],
    'aanbod' => VELDEN_AANBOD,
    'bedrijf' => ['titel' => 't', 'tekst' => 't', 'plaats' => 't', 'aantal' => 'k', 'partner' => 'k', 'web' => 'w', 'aanbevolen' => 'j', 'modules' => 'm', 'branches' => 'm'],
    'reactie' => VELDEN_AANBOD,
    'interesse' => [],
];
const LEEG = ['t' => ['', ''], 'd' => '', 'k' => '', 'm' => [], 'l' => [], 'w' => '', 'j' => false];
const MAANDNUMMER = ['jan' => 1, 'feb' => 2, 'maa' => 3, 'mrt' => 3, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9,
    'okt' => 10, 'oct' => 10, 'nov' => 11, 'dec' => 12];

/** De geldige waarden per keuzeveld. */
function keuzes(string $veld): array
{
    static $lijst;
    $lijst ??= array_map(fn($waarden) => array_map('strval', $waarden), [
        'vorm' => array_keys(VORMEN), 'ervaring' => array_keys(ERVARING), 'aantal' => array_keys(AANTALLEN), 'partner' => array_keys(PARTNERS),
        'inzet' => ['fulltime', 'parttime', 1, 2, 3, 4, 5], 'modules' => array_keys(array_merge(...array_column(GROEPEN, 1))), 'branches' => array_keys(BRANCHES),
    ]);
    return $lijst[$veld];
}

/** Alles wat geen gewone tekst is wordt leeg. Korte teksten komen op één regel. */
function tekst(mixed $w, int $lengte = 4000): string
{
    $s = is_string($w) || is_int($w) ? (string) $w : '';
    return mb_substr(trim($lengte < 1000 ? preg_replace('/\s+/u', ' ', $s) : $s), 0, $lengte);
}

/** 'maart 2027', '1-3-2027' en '2027-03' worden '2027-03'; 'direct' blijft 'direct'. Anders leeg. */
function lees_maand(mixed $w): string
{
    $s = mb_strtolower(tekst($w, 300));
    if (preg_match('/\b(direct|immediately|nu|now)\b/u', $s)) {
        return 'direct';
    }
    if (preg_match('/([a-z]{3})[a-z]*\.?\s+([0-9]{4})\b/u', $s, $m) && isset(MAANDNUMMER[$m[1]])) {
        return sprintf('%s-%02d', $m[2], MAANDNUMMER[$m[1]]);
    }
    if (preg_match('/^([0-9]{4})-([0-9]{1,2})(?:-[0-9]{1,2})?$/D', $s, $m)) {
        [, $jaar, $maand] = $m;
    } elseif (preg_match('~^(?:[0-9]{1,2}[-/. ])?([0-9]{1,2})[-/. ]([0-9]{4})$~D', $s, $m)) {
        [, $maand, $jaar] = $m;
    } else {
        return '';
    }
    return $maand >= 1 && $maand <= 12 ? sprintf('%s-%02d', $jaar, $maand) : '';
}

/** Modulecodes die letterlijk in een tekst staan, bijvoorbeeld FI/CO. */
function modules_in(string $tekst): array
{
    preg_match_all('~(?<![A-Za-z0-9])(?:S/4HANA|S/4|[A-Z]{2,4})(?![A-Za-z0-9])~', $tekst, $m);
    $gevonden = array_map(fn($c) => str_starts_with($c, 'S/4') ? 'S4' : $c, $m[0]);
    return array_values(array_intersect(keuzes('modules'), $gevonden));
}

function eerste_zin(string $tekst, int $lengte = 80): string
{
    $zin = rtrim(preg_split('/(?<=[.!?])\s|\n/u', trim($tekst), 2)[0], '.');
    return mb_strlen($zin) <= $lengte ? $zin : preg_replace('/\s\S*$/u', '', mb_substr($zin, 0, $lengte));
}

/** Alleen de naam van de site, zonder http:// ervoor; leeg als het geen webadres is. */
function webadres(mixed $w): string
{
    $s = rtrim(preg_replace('~^https?://~', '', mb_strtolower(tekst($w, 300))), '/');
    return preg_match('~^(?:[a-z0-9-]+\.)+[a-z]{2,}(?:/[a-z0-9_./%\~-]*)?$~D', $s) ? $s : '';
}

/** Maakt van de ingevulde velden een voorstel voor de site en houdt de contactgegevens apart: [publiek, contact, hoort bij]. */
function uit_formulier(string $soort, array $w): array
{
    $v = fn(string $naam) => is_string($w[$naam] ?? null) ? $w[$naam] : '';
    $meer = fn(string $naam) => is_array($w[$naam] ?? null) ? $w[$naam] : [];

    $contact = [];
    foreach (CONTACT as $naam) {
        $contact[$naam] = tekst($v($naam), 300);
    }
    $contact['naam'] = $contact['naam'] ?: tekst($v('contactpersoon'), 300);
    $publiek = [];
    if ($soort === 'vraag') {
        $gezocht = $v('gezocht');
        $publiek = ['titel' => eerste_zin($gezocht), 'tekst' => $gezocht, 'plaats' => $v('locatie'), 'van' => $v('van'), 'tot' => $v('tot'), 'vorm' => $meer('vorm'), 'modules' => modules_in($gezocht)];
    } elseif ($soort === 'aanbod' || $soort === 'reactie') {
        $publiek = ['titel' => $v('oneliner'), 'modules' => [...$meer('modules'), ...$meer('nieuw')], 'branches' => $meer('branches'), 'van' => $v('beschikbaar'),
            'inzet' => $v('inzet'), 'vorm' => $meer('vorm'), 'ervaring' => $v('ervaring'), 'opleiding' => $v('opleiding'),
            'cert' => match ($v('certificaat')) {
                'ja' => implode(', ', array_filter(['Ja', $v('gebied')])),
                'nee' => 'Nee',
                default => '',
            },
            'projecten' => array_map(fn($n) => implode(': ', array_filter([$v("periode$n"), $v("project$n")])), [1, 2, 3])];
    } elseif ($soort === 'bedrijf') {
        $publiek = ['titel' => $v('bedrijf'), 'plaats' => $v('plaats'), 'aantal' => $v('aantal'), 'partner' => $v('partner'), 'branches' => $meer('branches'),
            'web' => in_array($v('optie'), ['logo', 'link'], true) ? $v('homepage') : '', 'aanbevolen' => $v('optie') === 'logo'];
    }
    $nummer = in_array($soort, ['reactie', 'interesse'], true) ? (int) substr(preg_replace('/[^0-9]/', '', $v('id')), 0, 9) : 0;
    return [schoon($soort, $publiek), $contact, $nummer ?: null];
}

/** Laat alleen bekende velden en geldige keuzes door. Bestaand Engels blijft staan zolang het Nederlands gelijk blijft. */
function schoon(string $soort, array $nieuw, array $oud = []): array
{
    $paar = function (mixed $w, array $was): array {
        if (is_array($w)) {
            return [tekst($w[0] ?? ''), tekst($w[1] ?? '')];
        }
        $nl = tekst($w);
        return [$nl, $nl === $was[0] ? $was[1] : ''];
    };
    $uit = [];
    foreach (VELDEN[$soort] as $naam => $vorm) {
        $was = $oud[$naam] ?? LEEG[$vorm];
        $w = $nieuw[$naam] ?? null;
        $uit[$naam] = !array_key_exists($naam, $nieuw) ? $was : match ($vorm) {
            't' => $paar($w, $was),
            'd' => lees_maand($w),
            'k' => in_array($w, keuzes($naam), true) ? $w : '',
            'm' => array_values(array_intersect(keuzes($naam), is_array($w) ? array_filter($w, 'is_string') : [])),
            'l' => regels($w, $was, $paar),
            'w' => webadres($w),
            'j' => (bool) $w,
        };
    }
    return $uit;
}

/** Hoogstens twaalf regels, elk als [Nederlands, Engels]; lege regels vallen weg. */
function regels(mixed $w, array $was, callable $paar): array
{
    $was = array_column($was, null, 0);
    $regels = is_array($w) ? array_values($w) : preg_split('/\R/u', tekst($w));
    $uit = array_map(fn($r) => $paar($r, is_string($r) ? $was[trim($r)] ?? LEEG['t'] : LEEG['t']), array_slice($regels, 0, 12));
    return array_values(array_filter($uit, fn($p) => $p[0] !== ''));
}

/** Wat er nog moet gebeuren voordat een inzending op de site kan; leeg als alles goed is. */
function wat_mist(string $soort, array $publiek, array $contact): array
{
    if (!in_array($soort, ['vraag', 'aanbod', 'bedrijf'], true)) {
        return ['Reacties en interesse komen niet op de site.'];
    }
    $mist = $publiek['titel'][0] === '' ? ['Vul een titel in.'] : [];
    if ($soort === 'bedrijf') {
        return $mist;
    }
    if (!$publiek['modules']) {
        $mist[] = 'Kies minstens één module.';
    }
    // Het formulier belooft dat deze gegevens niet op de site komen.
    $teksten = [];
    foreach (VELDEN[$soort] as $naam => $vorm) {
        array_push($teksten, ...match ($vorm) {
            't' => $publiek[$naam],
            'l' => array_merge(...$publiek[$naam]),
            default => [],
        });
    }
    $alles = implode(' ', $teksten);
    $cijfers = fn(string $s) => preg_replace('/[^0-9]/', '', $s);
    if (preg_match('/[\w.+-]+@[\w-]+\.\w/u', $alles)) {
        $mist[] = 'Er staat een e-mailadres in de tekst voor de site. Haal dat eerst weg.';
    }
    foreach (['naam' => 'de naam van de inzender', 'bedrijf' => 'de bedrijfsnaam'] as $veld => $wat) {
        $w = trim($contact[$veld] ?? '');
        if (mb_strlen($w) > 2 && preg_match('/(?<!\w)' . preg_quote($w, '/') . '(?!\w)/iu', $alles)) {
            $mist[] = "In de tekst voor de site staat $wat. Haal die eerst weg.";
        }
    }
    foreach (['telefoon', 'telefoon2'] as $veld) {
        $nummer = $cijfers($contact[$veld] ?? '');
        if (strlen($nummer) >= 9 && str_contains($cijfers($alles), $nummer)) {
            $mist[] = 'Er staat een telefoonnummer in de tekst voor de site. Haal dat eerst weg.';
            break;
        }
    }
    return $mist;
}
