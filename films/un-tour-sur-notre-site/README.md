# Film « Un tour sur notre site »

Vertical 1080 x 1920, 30 images par seconde, 34 secondes. Histoire et découpage : `BEATS.md`. La vidéo et les sons ne sont pas dans ce dépôt.

- `src/films/main/temps.ts` : tout le minutage. Changer un nombre décale l'image ; reporter la même image dans `audio/compose.py`.
- `src/films/main/roue3d.ts`, `ouverture.ts`, `fin.ts` : la roue en 3D.
- `src/films/main/galerie.ts` : la galerie des projets.
- `src/films/main/tour.tsx`, `tarifs.tsx`, `demande.tsx` : les pages du site.
- `src/films/main/site/code.ts` : le code du site, figé.
- `audio/compose.py` : la musique et les bruitages.

## Refaire le film

1. Créer un projet avec le kit cinetic, puis y copier ces dossiers.
2. Copier `manrope.woff2` et `archivo.woff2` (dossier `nasir-360-core/assets/fonts`) dans `public/`.
3. Dans `src/films.ts`, donner au film `main` la taille `width: 1080, height: 1920`.
4. `python audio/compose.py out/musique.wav out/bruits.wav out/audio.wav`
5. `outils/rendu.sh final final`, puis `outils/colle.sh final ../un-tour-sur-notre-site.mp4`
