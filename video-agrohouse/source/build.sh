#!/usr/bin/env bash
# Reconstruit la vidéo : images (Playwright/Chromium), musique (numpy), encodage (ffmpeg).
set -euo pipefail
cd "$(dirname "$0")"; W="$(mktemp -d)"; trap 'rm -rf "$W"' EXIT
for i in 0 1 2 3 4 5; do node render.js "$PWD/index.html" "$W/f" range $((i*185)) $(((i+1)*185)) & done; wait
python3 music.py "$W/raw.wav"
EQ="bass=g=-2.5:f=110,equalizer=f=2600:t=q:w=0.8:g=3.5,treble=g=5:f=5500"
ffmpeg -v error -y -i "$W/raw.wav" -af "$EQ,volume=-2.9dB,alimiter=limit=0.84:level=false:attack=3:release=60" -ar 48000 "$W/mix.wav"
ffmpeg -v error -y -framerate 30 -i "$W/f/%05d.jpg" -i "$W/mix.wav" \
  -vf "scale=in_range=pc:out_range=tv:out_color_matrix=bt709,noise=c0s=2:c0f=t,format=yuv420p" \
  -c:v libx264 -preset fast -crf 20 -maxrate 7M -bufsize 12M -profile:v high \
  -colorspace bt709 -color_primaries bt709 -color_trc bt709 -color_range tv \
  -c:a aac -b:a 256k -shortest -movflags +faststart ../agrohouse-motion-1080x1920.mp4
