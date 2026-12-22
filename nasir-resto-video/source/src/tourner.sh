#!/bin/bash
# Rendu des séquences graphiques : tourner.sh DOSSIER sortie l h "a z" ... (3 processus par plage)
F=$1; O=$2; w=$3; h=$4; shift 4
for k in 0 1 2; do ( for r in "$@"; do nice -n 6 node $F/src/tourner.js $F $O $w $h $r $k 3; done ) & done; wait; echo fini; ls $F/$O | wc -l
