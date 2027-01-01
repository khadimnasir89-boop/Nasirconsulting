# finir.sh V : monte le format V en 5 morceaux puis pose le son et encode (un morceau déjà fait n'est pas refait)
cd /root/v; V=$1; mkdir -p c f; B=(0 60 400 800 1140 1470)
for i in 0 1 2 3 4; do [ -s c/$V-${B[$i]}.mp4 ] || TH=1 OMP_NUM_THREADS=1 OPENBLAS_NUM_THREADS=1 t/bin/python src/monter.py $V ${B[$i]} ${B[$((i+1))]} c/$V-${B[$i]}.mp4 & done; wait
for i in 0 1 2 3 4; do echo "file '$V-${B[$i]}.mp4'"; done > c/$V.txt
N=$([ $V = 0 ] && echo 16x9 || echo 9x16); C="-colorspace bt709 -color_primaries bt709 -color_trc bt709 -color_range tv"
ffmpeg -nostdin -v error -y -f concat -i c/$V.txt -i a/master.wav -map 0:v -map 1:a -vf "scale=out_color_matrix=bt709:out_range=tv,format=yuv420p" -c:v libx264 -preset slow -crf 17 -maxrate 24M -bufsize 32M -profile:v high $C -c:a aac -aac_coder fast -b:a 320k -t 49 -movflags +faststart f/nasir-resto-nouvelle-version-$N.mp4
