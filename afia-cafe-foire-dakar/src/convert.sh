#!/bin/bash
# Rushs iPhone HLG -> SDR Rec.709 10 bits. Usage : convert.sh <dossier des rushs>
: "${AFIA_WORK:=/tmp/claude-0/s/347417312609/scratchpad}"; mkdir -p $AFIA_WORK/raw; export AFIA_WORK
one(){ n=$(basename "$1" | sed -E 's/.*IMG_([0-9]+)\.mov/\1/'); ffmpeg -v error -y -i "$1" -an -vf "fps=30,zscale=t=linear:npl=203,format=gbrpf32le,zscale=p=bt709,tonemap=tonemap=mobius:param=0.3:desat=0,zscale=t=bt709:m=bt709:r=tv:d=error_diffusion,format=yuv422p10le" -c:v libx264 -preset veryfast -crf 8 -g 1 -threads 2 -color_primaries bt709 -color_trc bt709 -colorspace bt709 $AFIA_WORK/raw/$n.mp4; }
export -f one; ls "$1"/*IMG_*.mov | xargs -P 4 -I{} bash -c 'one {}'
