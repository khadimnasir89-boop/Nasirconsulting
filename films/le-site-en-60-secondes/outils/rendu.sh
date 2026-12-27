#!/bin/bash
# rendu.sh <dossier> <final|apercu> [plages...] : rend le film sans son, 4 morceaux à la fois ; relance un morceau bloqué
cd "$(dirname "$0")/.."; export D=$1 F=""; [ "$2" = final ] && F="--final"; shift 2; mkdir -p out/$D
export CINETIC_CONCURRENCY=1 CINETIC_TIMEOUT=120000
R=("$@"); [ ${#R[@]} = 0 ] && for ((i=0;i<1800;i+=32)); do R+=("$i-$((i+31<1799?i+31:1799))"); done
un(){ n=$(printf %04d ${1%-*}); for k in 1 2 3; do timeout ${PATIENCE:-700} node scripts/frames.mjs render $F --film soixante --muted --range $1 --out out/$D/$n.mp4 > out/$D/$n.log 2>&1 && return; sleep 2; done; }
export -f un; printf '%s\n' "${R[@]}" | xargs -P4 -I{} bash -c 'un {}'
