#!/bin/bash
# assemble les images finales et le son : version a publier, version legere pour WhatsApp
set -e; cd "$(dirname "$0")"; . venv/bin/activate; mkdir -p livraison
python montage.py out/final video out/demain-image.mkv
F="-map 0:v -map 1:a -pix_fmt yuv420p -colorspace bt709 -color_primaries bt709 -color_trc bt709 -color_range tv -movflags +faststart -t 45"
ffmpeg -nostdin -v error -y -i out/demain-image.mkv -i out/mix.wav $F -vf "scale=in_range=full:out_range=tv:out_color_matrix=bt709:flags=accurate_rnd+full_chroma_int,format=yuv420p" -c:v libx264 -preset slow -crf 19 -maxrate 11M -bufsize 22M -profile:v high -level 4.2 -c:a aac -b:a 256k -ar 48000 livraison/nasir-consulting-demain-45s.mp4 &
ffmpeg -nostdin -v error -y -i out/demain-image.mkv -i out/mix.wav $F -vf "scale=720:1280:in_range=full:out_range=tv:out_color_matrix=bt709:flags=lanczos+accurate_rnd,format=yuv420p" -c:v libx264 -preset slow -crf 23 -maxrate 2500k -bufsize 5M -profile:v high -c:a aac -b:a 160k -ar 48000 livraison/nasir-consulting-demain-45s-whatsapp.mp4 &
wait; ls -la livraison | awk '{print $5,$9}'
