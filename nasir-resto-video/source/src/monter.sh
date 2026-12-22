#!/bin/bash
# Assemble les images et le son : monter.sh DOSSIER images sortie.mp4 [crf] [filtre]
set -e
F=$1; M=$F/$2; O=$3; C=${4:-16}; X=${5:-}
for f in $(seq 1300 1395); do n=$(printf %05d $f); [ -e $M/$n.png ] || ln -s 01299.png $M/$n.png; done
n=$(ls $M/*.png | wc -l); [ "$n" = 1396 ] || { echo "il manque des images : $n / 1396"; exit 1; }
ffmpeg -v error -y -framerate 30 -i $M/%05d.png -i $F/audio/master.wav -vf "${X}scale=in_range=pc:out_range=tv:out_color_matrix=bt709:flags=lanczos+accurate_rnd,format=yuv420p" -c:v libx264 -preset slow -crf $C -profile:v high -g 60 -bf 2 -color_primaries bt709 -color_trc bt709 -colorspace bt709 -color_range tv -c:a aac -b:a 256k -ar 48000 -movflags +faststart -t 46.5333 $O
ffprobe -v error -show_entries stream=codec_name,width,height,nb_frames,duration,color_space,avg_frame_rate -show_entries format=size -of compact $O
