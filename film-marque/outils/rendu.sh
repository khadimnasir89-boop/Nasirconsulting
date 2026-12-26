#!/bin/bash
# rendu.sh <dossier> <final|apercu> [plages...] : rend le film sans son, 4 parties à la fois ; relance une partie bloquée
cd "$(dirname "$0")/.."; export CINETIC_GL=swangle CINETIC_BROWSER=/opt/pw-browsers/chromium-1243/chrome-linux64/chrome CINETIC_CONCURRENCY=1 CINETIC_TIMEOUT=120000
export D=$1 F=""; [ "$2" = final ] && F="--final"; shift 2; mkdir -p out/$D
R=("$@"); [ ${#R[@]} = 0 ] && for ((i=0;i<1380;i+=115)); do R+=("$i-$((i+114))"); done
un(){ n=$(printf %04d ${1%-*}); sleep $(( (10#$n / 115) % 4 )); for k in 1 2 3; do timeout 420 node scripts/frames.mjs render $F --muted --range $1 --out out/$D/$n.mp4 > out/$D/$n.log 2>&1 && return; done; }
export -f un; printf '%s\n' "${R[@]}" | xargs -P4 -I{} bash -c 'un {}'; echo fini > out/$D/fini
