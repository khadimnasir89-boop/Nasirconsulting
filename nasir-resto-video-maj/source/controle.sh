# controle.sh fichier prefixe : planche de 24 images, images noires ou figées, son, durée
F=$1; P=$2
ffprobe -v error -show_entries stream=codec_name,width,height,r_frame_rate,nb_frames,pix_fmt,color_space:format=duration,bit_rate -of compact $F
ffmpeg -nostdin -hide_banner -i $F -an -vf "scale=480:-2,blackdetect=d=0.03:pix_th=0.06,freezedetect=n=-60dB:d=0.35" -f null - 2>&1 | grep -E "black_start|freeze_"
ffmpeg -nostdin -hide_banner -i $F -vn -af ebur128=peak=true -f null - 2>&1 | tail -14 | grep -E "I:|LRA:|Peak:"
ffmpeg -nostdin -v error -y -i $F -vf "select='not(mod(n-30,61))',scale=$3:-2,tile=$4" -frames:v 1 -q:v 3 $P.jpg
