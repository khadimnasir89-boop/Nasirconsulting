# rendre.sh vertical : calcule tous les plans d'un format
cd /root/v; if [ $1 = 1 ]; then R="648 1152"; else R="1152 648"; fi
for p in "tabs 960 1200" "rooms 480 840" "studio 180 480" "pay 885 960" "cards 1200 1320"; do set -- $1 $p; TH=${TH:-2} b/bin/python -W ignore src/scene.py $2 $3 $4 1 $R 6 r/$2$1 2>&1 | grep "IMG\|Err\|File"; done
