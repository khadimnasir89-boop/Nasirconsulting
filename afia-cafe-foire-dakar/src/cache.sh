#!/bin/bash
# Images étalonnées, brutes RGB 8 bits, uniquement les plages utilisées : clip début nombre
: "${AFIA_WORK:=/tmp/claude-0/s/347417312609/scratchpad}"; export AFIA_WORK; mkdir -p $AFIA_WORK/cache
one(){ ffmpeg -v error -y -threads 2 -i $AFIA_WORK/raw/$1.mp4 -vf "trim=start_frame=$2:end_frame=$(($2+$3)),setpts=PTS-STARTPTS,scale=in_range=tv:out_range=pc:in_color_matrix=bt709,format=gbrp16le,lut3d=$AFIA_WORK/luts/$1.cube:interp=tetrahedral,format=rgb24" -sws_dither ed -f rawvideo $AFIA_WORK/cache/$1_$2.rgb; }
export -f one
printf '%s\n' "9015 80 70" "9015 185 170" "9020 180 152" "9020 365 57" "9016 92 62" "9017 115 60" "9018 90 60" "9019 50 65" "9019 215 42" "9021 40 60" "9022 8 104" "9023 0 66" | xargs -P 4 -L 1 bash -c 'one $0 $1 $2'
ls -la $AFIA_WORK/cache | awk '{s+=$5; print $5/6220800, $9} END {print s/1e9 " Go"}'
