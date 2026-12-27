#!/bin/bash
# colle.sh <dossier> <sortie.mp4> : assemble les morceaux et pose out/audio.wav (fait par audio/compose60.py)
cd "$(dirname "$0")/../out/$1" && ls [0-9]*.mp4 | sort -n | sed "s/.*/file '&'/" > l.txt
ffmpeg -nostdin -v error -y -f concat -safe 0 -i l.txt -i ../audio.wav -map 0:v -map 1:a -c:v copy -c:a aac -b:a 256k -shortest -movflags +faststart -metadata title="Le site de Nasir Consulting en 60 secondes" "$2"
