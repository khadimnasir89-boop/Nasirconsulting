# Ouverture de la page TerangaScan

Boucle muette de 10,5 s en haut de la page de la solution : quatre plats sur la table bleu nuit, avec un relief calculé. La gauche et le haut sont sombres pour laisser la place au titre, au texte et au QR code.

- `plats.py` fabrique la vidéo. Il attend à côté de lui `tuiles/` (photos `thieb`, `yassa`, `bissap` et `cover`, fournies avec les sources du film TerangaScan) et `dep/da2s.onnx` (Depth Anything V2 Small, licence Apache 2.0).
- `python plats.py` crée `plats_maitre.mp4`. Encodage pour le site : `ffmpeg -i plats_maitre.mp4 -c:v libx264 -preset veryslow -crf 29 -profile:v high -pix_fmt yuv420p -an -movflags +faststart terangascan-ouverture.mp4`.
- `python plats.py 0 68 75 82` montre quatre images au choix.

Les photos de plats sont créées avec l'intelligence artificielle (Z-Image-Turbo, licence Apache 2.0). Les deux autres boucles du site, `terangascan-etapes.mp4` et `terangascan-extrait.mp4`, sont tirées du film de lancement.
