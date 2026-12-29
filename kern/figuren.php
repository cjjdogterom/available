<?php
/* De getekende onderdelen: de ketting (het logo) en het branchewiel van de oude site. */
declare(strict_types=1);

const ICOON = [
    'aerospace' => '<path d="M12 2.8c1 0 1.5 1.2 1.5 2.8v4.1l7 4.3v1.9l-7-2.1v4.3l2.1 1.6v1.5L12 20.3l-3.6.9v-1.5l2.1-1.6v-4.3l-7 2.1V14l7-4.3V5.6c0-1.6.5-2.8 1.5-2.8z"/>',
    'automotive' => '<path d="M3.5 16.5v-4l2.2-5.3h12.6l2.2 5.3v4zM3.5 12.5h17M6 16.5v2.2M18 16.5v2.2M6.8 14.5h1.4M15.8 14.5h1.4"/>',
    'banking' => '<path d="M3.5 9.5 12 4l8.5 5.5zM6 9.5v8M10 9.5v8M14 9.5v8M18 9.5v8M3.5 20h17"/>',
    'chemicals' => '<path d="M9.5 3.5h5M10.5 3.5v6L5 19a1 1 0 0 0 .9 1.5h12.2A1 1 0 0 0 19 19l-5.5-9.5v-6M7.9 14.5h8.2"/>',
    'consumer' => '<path d="M3.5 9.5h17l-1.8 10H5.3zM8 9.5l3-6M16 9.5l-3-6M10 13v3M14 13v3"/>',
    'engineering' => '<path d="M7 20.5v-17l13.5 4H3.5M4 20.5h6M17 7.5v5M15.2 12.5h3.6v3.6h-3.6z"/>',
    'healthcare' => '<path d="M9.5 4h5v5.5H20v5h-5.5V20h-5v-5.5H4v-5h5.5z"/>',
    'education' => '<path d="M12 5 2.5 9.5 12 14l9.5-4.5zM6.5 11.6v5c3 2.3 8 2.3 11 0v-5M21.5 9.5v5.5"/>',
    'hightech' => '<path d="M7 7h10v10H7zM10.2 10.2h3.6v3.6h-3.6zM9.5 7V4M14.5 7V4M9.5 20v-3M14.5 20v-3M7 9.5H4M7 14.5H4M20 9.5h-3M20 14.5h-3"/>',
    'insurance' => '<path d="M12 3v2M3.5 13.5a8.5 8.5 0 0 1 17 0zM12 13.5v5a2 2 0 0 1-4 0"/>',
    'media' => '<path d="M3.5 5.5h17v13h-17zM10 9.2v5.6l5-2.8z"/>',
    'mill' => '<path d="M6.5 4.5a2.6 7.5 0 1 0 0 15 2.6 7.5 0 1 0 0-15zM6.5 4.5h11a2.6 7.5 0 0 1 0 15h-11"/>',
    'oilgas' => '<path d="M12 3.5c3.5 4.5 5.8 7.5 5.8 10.6a5.8 5.8 0 0 1-11.6 0C6.2 11 8.5 8 12 3.5zM9.2 14.6a2.8 2.8 0 0 0 2.8 2.8"/>',
    'pharma' => '<g transform="rotate(45 12 12)"><rect x="8" y="3" width="8" height="18" rx="4"/><path d="M8 12h8"/></g>',
    'public' => '<path d="M4 20.5v-8h16v8M3 20.5h18M12 12.5v-9M12 3.5h5.5V7H12M8 20.5v-4M12 20.5v-4M16 20.5v-4"/>',
    'retail' => '<path d="M4.5 12v8.5h15V12M3 10l2-6h14l2 6a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0zM10 20.5v-5h4v5"/>',
    'service' => '<path d="M4.5 13v-1.5a7.5 7.5 0 0 1 15 0V13M4.5 13h3v5h-3zM16.5 13h3v5h-3zM19.5 18c0 2-2 2.7-5 2.7"/>',
    'telecom' => '<path d="M12 11.5v9M8.5 20.5h7M12 8.6a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8zM8.2 13.8a5.3 5.3 0 0 1 0-7.6M15.8 13.8a5.3 5.3 0 0 0 0-7.6M5.5 16.5a9 9 0 0 1 0-13M18.5 16.5a9 9 0 0 0 0-13"/>',
    'transport' => '<path d="M4.5 16.5h-2V6h11v10.5H8.5M13.5 10h4.3l3.7 3.6v2.9H19M15 16.5h-1.5M8.5 17.5a2 2 0 1 1-4 0 2 2 0 0 1 4 0zM19 17.5a2 2 0 1 1-4 0 2 2 0 0 1 4 0z"/>',
    'utilities' => '<path d="M13.5 3 5 13.5h6L10.5 21 19 10.5h-6z"/>',
];

/* De schakels van Available Consultancy; kleur en maat komen uit de stijl. */
const KETTING = '<svg class="ketting" viewBox="0 0 76 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" aria-hidden="true">'
    . '<path d="M2 5h5a7 7 0 0 1 0 14H2M74 5h-5a7 7 0 0 0 0 14h5M10 12h21M45 12h21"/><rect x="27" y="5" width="22" height="14" rx="7"/></svg>';

/* Ring met een punt per branche; de naam en het aantal verschijnen in het midden. */
function wiel(string $doel, string $rust, callable $tel): string
{
    [$r1, $r2, $ri, $stap] = [134, 238, 188, 2 * M_PI / count(BRANCHES)];
    $pt = fn($r, $h) => sprintf('%.1F %.1F', $r * sin($h), -$r * cos($h));
    $delen = '';
    foreach (array_keys(BRANCHES) as $i => $b) {
        [$h0, $h1, $hm] = [($i - .5) * $stap, ($i + .5) * $stap, $i * $stap];
        $delen .= sprintf('<a href="%s?branche=%s" tabindex="-1" data-naam="%s" data-tel="%s">', $doel, $b, htmlspecialchars(BRANCHES[$b]), $tel($b))
            . "<path class=\"punt\" d=\"M{$pt($r1, $h0)}A$r1 $r1 0 0 1 {$pt($r1, $h1)}L{$pt($r2, $h1)}A$r2 $r2 0 0 0 {$pt($r2, $h0)}z\"/>"
            . sprintf('<g class="icoon" transform="translate(%.1F %.1F) scale(1.42)">%s</g></a>', $ri * sin($hm) - 17, -$ri * cos($hm) - 17, ICOON[$b]);
    }
    return "<div class=\"wiel\" aria-hidden=\"true\"><svg viewBox=\"-240 -240 480 480\">$delen<circle r=\"134\"/></svg><p><b data-wielnaam>$rust</b><span data-wieltel></span></p></div>";
}
