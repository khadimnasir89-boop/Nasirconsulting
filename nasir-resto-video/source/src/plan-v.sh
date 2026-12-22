#!/bin/bash
# Format 9:16 : développe un plan 3D vertical puis tourne ses images. plan-v.sh DOSSIER PLAN "debut fin"
F=$1; P=$2; cd $F; mkdir -p rv$P; for x in rv/$P[0-9]*.exr; do [ -s $x ] && ln -sf $F/$x rv$P/; done
for k in 0 1 2; do nice -n 6 venv/bin/python src/plaques.py $F rv$P pv 1080 1920 $k 3 & done; wait
[ $P = CS ] && venv/bin/python src/fond.py $F pv
src/tourner.sh $F ${4:-mv} 1080 1920 "$3"
