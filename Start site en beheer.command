#!/bin/bash
# Dubbelklik om de site en het beheer op deze computer te starten. Sluit het venster om te stoppen.
cd "$(dirname "$0")" || exit 1
PHP=gereedschap/php
[ -x "$PHP" ] || PHP=$(command -v php) || { echo "PHP ontbreekt. Zie README.md."; exit 1; }
"$PHP" bouw/maak_site.php || exit 1
echo "Site:   http://127.0.0.1:4173/"
echo "Beheer: http://127.0.0.1:4173/$(cat prive/geheime-link.txt)"
(sleep 1; open "http://127.0.0.1:4173/$(cat prive/geheime-link.txt)") &
"$PHP" -q -S 127.0.0.1:4173 bouw/router.php
