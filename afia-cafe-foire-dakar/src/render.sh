#!/bin/bash
# Rendu par tranches de 31 images, 4 processus, puis assemblage sans perte
: "${AFIA_WORK:=/tmp/claude-0/s/347417312609/scratchpad}"; export AFIA_WORK; R=$AFIA_WORK/render; mkdir -p $R; rm -f $R/p_*.mkv
for a in $(seq 0 31 1019); do echo $a $((a+31<1020?a+31:1020)); done | shuf --random-source=<(yes) | xargs -P 4 -L 1 bash -c 'python3 film.py part $0 $1 $AFIA_WORK/render/p_$(printf %04d $0).mkv'
ls $R/p_*.mkv | sed "s/.*/file '&'/" > $R/list.txt; ffmpeg -v error -y -f concat -safe 0 -i $R/list.txt -c copy $R/picture.mkv && ffprobe -v error -count_packets -show_entries stream=nb_read_packets,r_frame_rate -of csv $R/picture.mkv
