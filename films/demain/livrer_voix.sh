#!/bin/bash
# met la voix sur les deux versions livrees (l'image n'est pas reencodee)
set -e; cd "$(dirname "$0")"; . venv/bin/activate; L=livraison
ffmpeg -nostdin -v error -y -i $L/nasir-consulting-demain-45s.mp4 -i out/mix-voix.wav -map 0:v -map 1:a -c:v copy -c:a aac -b:a 256k -ar 48000 -movflags +faststart -t 45 $L/nasir-consulting-demain-45s-voix.mp4
ffmpeg -nostdin -v error -y -i $L/nasir-consulting-demain-45s-whatsapp.mp4 -i out/mix-voix.wav -map 0:v -map 1:a -c:v copy -af "volume=-0.8dB,alimiter=limit=0.76:attack=4:release=80:level=false" -c:a aac -b:a 192k -ar 48000 -movflags +faststart -t 45 $L/nasir-consulting-demain-45s-voix-whatsapp.mp4
ls -la $L | awk '{print $5,$8,$9}'
