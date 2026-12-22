#!/bin/bash
# Développe un plan 3D terminé puis tourne ses images : plan.sh DOSSIER PLAN "debut fin" [largeur hauteur sortie]
F=$1; P=$2; W=${4:-1920}; H=${5:-1080}; O=${6:-m}; cd $F; mkdir -p r$P; for x in r/$P[0-9]*.exr; do [ -s $x ] && ln -sf $F/$x r$P/; done
for k in 0 1 2; do nice -n 6 venv/bin/python src/plaques.py $F r$P p $W $H $k 3 & done; wait
[ $P = CS ] && venv/bin/python src/fond.py $F p
src/tourner.sh $F $O $W $H "$3"
