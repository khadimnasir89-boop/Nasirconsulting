#!/bin/bash
# controle du fichier livre : format, volume, images noires ou figees, planche
cd "$(dirname "$0")"; . venv/bin/activate; V=livraison/nasir-consulting-demain-45s.mp4
ffprobe -v error -show_entries format=duration,size,bit_rate:stream=codec_name,width,height,r_frame_rate,nb_frames,pix_fmt,color_space,sample_rate,channels -of default=nw=1 $V | tr '\n' ' '; echo
ffmpeg -nostdin -hide_banner -i $V -af ebur128=peak=true -f null - 2>&1 | grep -E "I:|LRA:|Peak:" | tail -3 | tr '\n' ' '; echo
ffmpeg -nostdin -hide_banner -i $V -vf "blackdetect=d=0.08:pix_th=0.05,freezedetect=n=-60dB:d=0.4" -an -f null - 2>&1 | grep -E "black_start|freeze_(start|end)" | sed 's/.*] //' | head
rm -rf out/ctl; mkdir -p out/ctl; ffmpeg -nostdin -v error -i $V -vf "select='not(mod(n\,30))',scale=270:-1,tile=9x4" -frames:v 1 out/ctl/planche.png
