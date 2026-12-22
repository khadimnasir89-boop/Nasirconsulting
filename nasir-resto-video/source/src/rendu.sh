#!/bin/bash
# File de rendu 3D, un plan après l'autre, en priorité basse.
cd "$(dirname "$0")/.."
P="nice -n 10 venv/bin/python src/scene.py"
$P A 0 138 2 1600 900 8 r > r-A.log 2>&1
$P B 0 138 1 1600 900 8 r > r-B.log 2>&1
$P CK 0 52 2 1600 900 8 r > r-CK.log 2>&1
$P CR 0 52 2 1600 900 8 r > r-CR.log 2>&1
$P CS 0 30 1 1600 900 8 r > r-CS1.log 2>&1
$P CS 32 140 2 1600 900 8 r > r-CS2.log 2>&1
$P D 0 138 1 1280 720 8 r > r-D.log 2>&1
echo FINI > r-fini
