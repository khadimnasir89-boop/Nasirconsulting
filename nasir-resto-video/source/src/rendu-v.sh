#!/bin/bash
# File de rendu 3D du format vertical 9:16.
cd "$(dirname "$0")/.."
P="nice -n 10 venv/bin/python src/scene.py"
$P A 0 138 2 810 1440 8 rv > v-A.log 2>&1
$P CK 0 52 2 810 1440 8 rv > v-CK.log 2>&1
$P CR 0 52 2 810 1440 8 rv > v-CR.log 2>&1
$P CS 0 26 1 810 1440 8 rv > v-CS1.log 2>&1
$P CS 28 140 2 810 1440 8 rv > v-CS2.log 2>&1
$P B 0 138 1 810 1440 8 rv > v-B.log 2>&1
$P D 0 138 1 720 1280 8 rv > v-D.log 2>&1
echo FINI > rv-fini
