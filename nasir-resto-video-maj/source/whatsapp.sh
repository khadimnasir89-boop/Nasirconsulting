# whatsapp.sh V : version légère
cd /root/v; N=$([ $1 = 0 ] && echo 16x9 || echo 9x16); S=$([ $1 = 0 ] && echo 1280:720 || echo 720:1280)
ffmpeg -nostdin -v error -y -i f/nasir-resto-nouvelle-version-$N.mp4 -vf "hqdn3d=1:1:3:3,scale=$S:flags=lanczos" -c:v libx264 -preset medium -crf 22 -maxrate 3M -bufsize 6M -pix_fmt yuv420p -colorspace bt709 -color_primaries bt709 -color_trc bt709 -c:a aac -aac_coder fast -b:a 160k -movflags +faststart f/nasir-resto-nouvelle-version-$N-whatsapp.mp4
