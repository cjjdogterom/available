<?php
/* Ontvangt de formulieren van de site en zet ze in het beheer. */
declare(strict_types=1);

antwoord(function (): array {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Fout(405, 'Hier komen alleen formulieren binnen.');
    }
    $d = lees_json();
    if (!empty($d['leeglaten'])) {  // alleen een robot vult dit verborgen veld in
        return ['nummer' => 0];
    }
    ['soort' => $soort, 'waarden' => $waarden, 'regels' => $regels] = $d + ['soort' => null, 'waarden' => null, 'regels' => null];
    if (!in_array($soort, SOORTEN, true) || !is_array($waarden) || !is_array($regels) || count($regels) > 60) {
        throw new Fout(400, 'Het formulier is niet compleet.');
    }
    $regels = array_map(fn($r) => [tekst($r[0]), tekst($r[1])], array_values(array_filter($regels, fn($r) => is_array($r) && isset($r[0], $r[1]))));
    [$publiek, $contact, $hoort_bij] = uit_formulier($soort, $waarden);
    if ($contact['naam'] === '' || !str_contains($contact['email'], '@')) {
        throw new Fout(400, 'Vul uw naam en e-mailadres in.');
    }
    if (!is_array($waarden['akkoord'] ?? null) || array_diff(AKKOORD[$soort], array_filter($waarden['akkoord'], 'is_string'))) {
        throw new Fout(400, 'Zet alle vinkjes om het formulier te versturen.');
    }
    if (!opslag()->mag('formulier', bezoeker(), 20, 3600)) {
        throw new Fout(429, 'Er zijn net al veel formulieren verstuurd.');
    }
    $via = 'Binnengekomen via de ' . (($d['taal'] ?? '') === 'en' ? 'Engelse' : 'Nederlandse') . ' site';
    return ['nummer' => opslag()->voeg_toe($soort, 'site', $publiek, $contact, $via, $regels, $hoort_bij)];
});
