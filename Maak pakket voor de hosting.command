#!/bin/bash
# Dubbelklik om de bestanden voor de hosting klaar te zetten in de map uploaden/. Zie README.md voor het uploaden.
cd "$(dirname "$0")" || exit 1
PHP=gereedschap/php
[ -x "$PHP" ] || PHP=$(command -v php) || { echo "PHP ontbreekt. Zie README.md."; exit 1; }
"$PHP" bouw/maak_site.php || exit 1
SITE="uploaden/1 site.zip"
GEGEVENS="uploaden/2 gegevens, alleen de eerste keer.zip"
mkdir -p uploaden && rm -f "$SITE" "$GEGEVENS"
zip -qr "$SITE" ./*.html en css js img kern inzending.php beheer/index.php beheer/beheer.css beheer/beheer.js -x '*.DS_Store' || exit 1
zip -qr "$GEGEVENS" prive/.htaccess prive/expertbase.sqlite prive/geheime-link.txt || exit 1
echo "Klaar. Deze bestanden staan in de map uploaden:"
ls uploaden
open uploaden
