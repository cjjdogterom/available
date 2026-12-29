#!/bin/bash
# Dubbelklik om de gegevens van deze computer één keer naar de online database te zetten. Zie README.md.
cd "$(dirname "$0")" || exit 1
PHP=gereedschap/php
[ -x "$PHP" ] || PHP=$(command -v php) || { echo "PHP ontbreekt. Zie README.md."; exit 1; }
echo
echo "1. Klik bij Vercel, op de pagina van de database, op Copy Snippet."
echo "2. Klik daarna hier en druk op Enter. Plakken hoeft niet."
# Het adres komt van het klembord, zodat het wachtwoord erin nergens op het scherm staat.
while read -rs; do
  ONLINE_DATABASE=$(pbpaste)
  [[ $ONLINE_DATABASE == *postgres*://* ]] && break
  echo "Het adres is nog niet gekopieerd. Klik bij Vercel op Copy Snippet en druk hier weer op Enter."
done
echo "Even geduld."
export ONLINE_DATABASE
"$PHP" bouw/zet_online.php
