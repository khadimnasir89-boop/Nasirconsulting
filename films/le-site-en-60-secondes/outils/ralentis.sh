#!/bin/bash
# ralentis.sh source.mp4 début durée vitesse dossier : un extrait de film ralenti et fluide, en images
ffmpeg -nostdin -v error -y -ss "$2" -t "$3" -i "$1" -vf "setpts=PTS/$4,minterpolate=fps=30:mi_mode=mci:mc_mode=obmc:me=epzs" -an -q:v 2 "$5/%03d.jpg"
