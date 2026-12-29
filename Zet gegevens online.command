#!/bin/bash
# Dubbelklik om de gegevens van deze computer één keer naar de online database te zetten. Zie README.md.
cd "$(dirname "$0")" || exit 1
PHP=gereedschap/php
[ -x "$PHP" ] || PHP=$(command -v php) || { echo "PHP ontbreekt. Zie README.md."; exit 1; }
echo "Plak het adres van de database en druk op Enter."
echo "U vindt het bij Vercel onder Storage, achter DATABASE_URL. U ziet hier niets verschijnen, dat hoort zo."
# Wie bij Vercel het hele blok kopieert, plakt meer regels. De eerste met een adres telt.
until [[ $ONLINE_DATABASE == *postgres*://* ]]; do read -rs ONLINE_DATABASE || exit 1; done
export ONLINE_DATABASE
echo "Even geduld."
"$PHP" bouw/zet_online.php
while read -rs -t 1; do :; done
