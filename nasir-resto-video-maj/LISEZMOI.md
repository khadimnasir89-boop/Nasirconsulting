# Film de lancement de TerangaScan

Film de 49 secondes, 30 images par seconde, sans voix, en horizontal (16:9) et en vertical (9:16). Il se comprend aussi sans le son. Il présente le produit comme un lancement, sans parler de version.

- `terangascan-film-16x9.mp4` : site, YouTube, Facebook, LinkedIn (1920 × 1080).
- `terangascan-film-9x16.mp4` : TikTok, Reels, Shorts, stories (1080 × 1920).
- `…-whatsapp.mp4` : versions légères (environ 10 Mo).

Les deux versions pleine qualité dépassent 100 Mo, la limite de GitHub : elles sont dans la bibliothèque du projet, pas dans ce dépôt.

Chaque format a ses propres cadrages. En vertical, les phrases restent hors des zones couvertes par TikTok et Instagram.

## Ce que montre le film

1. Les plats en gros plan. « On mange d'abord avec les yeux. »
2. Le menu en photos sort du téléphone. Le logo se construit, le rond jaune prend sa place en dernier. « TerangaScan, la commande à table. »
3. « Le menu, en photos. », « Commandé en trois gestes. »
4. La commande traverse quatre salles, une par étape et par couleur : reçue (bleu), en cuisine (rouge), prête (jaune), servie (vert).
5. « Bon appétit. », puis « Payez comme vous voulez. »
6. Côté restaurant : « En salle, vous voyez tout. », « En cuisine, l'essentiel. », « À la caisse, tout est compté. »
7. « Tout part d'ici. Un QR code par table. »
8. Carte de fin : « Scannez, commandez, payez. », logo, téléphone, e-mail et site.

## Ce qui est réel et ce qui est reconstitué

- Les écrans viennent de l'application installée en local, sans retouche des textes ni des couleurs. Les animations sont accélérées. Sur le téléphone du gérant, la barre du bas est remontée pour dégager l'arrondi de l'écran. Sur la tablette, le bas de la barre de gauche vient des captures au nom TerangaScan.
- « Chez Awa », les prénoms, les prix, les montants et les commandes sont des exemples.
- Les photos de plats sont créées par IA (Z-Image-Turbo, licence Apache 2.0).
- Les décors, le téléphone et la tablette sont des images de synthèse.
- Les QR codes des cartes ouvrent https://nasirconsulting.com.

## Son

Musique et bruitages composés et synthétisés pour ce film (`source/musique.py`, `source/sons.py`) : aucun droit à payer. L'alerte de nouvelle commande est celle de l'application.

## Refaire le film

Python avec `bpy` 5.2 pour la 3D, puis `numpy`, `scipy`, `opencv`, `Pillow`, `OpenEXR`, `soundfile` et `ffmpeg` pour le reste. Les scripts attendent le dossier de travail `/root/v`.

1. `cap.js` : captures de l'application, sur un WordPress de test. Elles pèsent 80 Mo et ne sont pas gardées ici.
2. `profondeur.py` : relief des photos de plats.
3. `ui.py` : écrans posés sur les objets 3D.
4. `rendre.sh 0` (horizontal) et `rendre.sh 1` (vertical) : images 3D, environ 2 h 30 sur 4 cœurs.
5. `marque.py dossier_svg` : prépare le logo, à relancer s'il change.
6. `musique.py`, `sons.py`, puis `mixage.py 0 3`.
7. `finir.sh 0` et `finir.sh 1` : montage, textes, étalonnage et export.

`whatsapp.sh` fait les versions légères, `controle.sh` et `qr.py` vérifient le fichier exporté.

Tous les temps du film sont dans `traj.py`.
