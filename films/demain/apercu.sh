#!/bin/bash
# apercu.sh <largeur> <sous-images> <pas> <dossier> [plans] : passe basse definition de tout le film
cd "$(dirname "$0")"; . venv/bin/activate; W=$1 N=$2 P=$3 D=$4; L=${5:-"E A B C F D G H I J"}
declare -A Z=([A]=120 [B]=90 [C]=90 [D]=120 [E]=90 [F]=98 [G]=90 [H]=90 [I]=120 [J]=46)
for p in $L; do echo "$p 0-${Z[$p]}:$P"; done | xargs -P4 -L1 bash -c 'python rendu.py $0 $1 '"$W $N $D"' 2>&1 | grep -v "^$" | tail -2'
