#!/bin/bash
# rendu final par morceaux ; reprend ce qui manque
cd "$(dirname "$0")"; . venv/bin/activate; D=out/final; mkdir -p $D
declare -A Z=([A]=120 [B]=90 [C]=90 [D]=120 [E]=90 [F]=98 [G]=90 [H]=90 [I]=120 [J]=46); P=${P:-15}
L=${1:-F E D A B C G H I J}
for p in $L; do for ((i=0;i<${Z[$p]};i+=P)); do e=$((i+P)); [ $e -gt ${Z[$p]} ] && e=${Z[$p]}; echo "$p $i-$e"; done; done | xargs -P${J:-3} -L1 bash -c 'python rendu.py $0 $1 1080 0 out/final 2>&1 | grep -v "^$" | tail -2'
echo FINI
