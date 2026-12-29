# Film « Demain »

Pub verticale de 45 s (1080 x 1920, 24 images par seconde) pour Nasir Consulting et ses six services. Histoire : `BRIEF.md`, `BEATS.md`.
Tout est calculé ici, sans carte graphique : moteur OpenGL logiciel (Mesa llvmpipe), 12 à 48 sous-images par image (flou, reflets, ombres douces).

## Fichiers

- `engine/` : le moteur (`moteur.py`) et les matières (`*.frag`) : ville, car, eau, ciel, Terre, trait de lumière, panneau du site.
- `assets/` : les modèles : `ville.py` (tours), `car.py`, `objets.py` (pirogues, navettes, phare), `terrains.py` (désert, savane, Terre), `tissu.py` (robe, Blender).
- `art/peinture.py` : les peintures du car. Pour un client, changer « VOTRE MARQUE » ici et dans `voiture.py` (`bandeau`).
- `plans.py` : la mise en scène, une classe par plan (A à J). `textes.py` : textes, barre de recherche, logo, carton de fin. `montage.py` : assemblage.
- `audio/compose.py` : musique et bruitages. `audio/voix.py` : pose la voix, phrase par phrase, et baisse la musique dessous. `POST.md` : textes de publication. `CREDITS.md` : licences.

## Refaire le film

1. `apt-get install libegl1 libgl1-mesa-dri libgbm1 fluid-soundfont-gm fluidsynth ffmpeg` ; Python 3.13 : `pip install moderngl numpy scipy numba pillow fonttools brotli scikit-image opencv-python-headless soundfile pyloudnorm pedalboard pyfluidsynth fast-simplification trimesh embreex` ; `bpy` seulement pour la robe.
2. Polices dans `fonts/` : Archivo et Manrope du thème (converties en TTF), Shrikhand et Lilita One (Google Fonts).
3. Modèles : `assets/car.py`, `assets/objets.py`, `assets/terrains.py` (données Natural Earth dans `data/`), `assets/tissu.py`.
4. Images dessinées : `art/peinture.py` puis `art/capture.js` ; `photo.py`, `page/faire.py`, `logo_masques.py`, puis `plans.bulles()`.
5. Essai : `apercu.sh 288 3 6 out/bas`. Final : `final.sh` (reprend les images manquantes), `audio/compose.py`, puis `livrer.sh`.
