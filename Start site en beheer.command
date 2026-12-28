#!/bin/bash
# Dubbelklik om de site en het beheer te starten. Sluit het venster om te stoppen.
cd "$(dirname "$0")" || exit 1
(sleep 2; open "http://127.0.0.1:4173/beheer/") &
python3 beheer/server.py
