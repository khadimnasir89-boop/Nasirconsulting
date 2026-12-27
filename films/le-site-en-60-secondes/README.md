# Film « Le site en 60 secondes »

Vertical 1080 x 1920, 30 images par seconde, 60 secondes. Histoire et découpage : `BEATS.md`.

- `src/films/soixante/temps.ts` : tout le minutage. Changer un nombre décale l'image ; reporter la même image dans `audio/compose60.py`.
- `accueil.tsx`, `services.tsx`, `galerie.ts`, `cas.tsx`, `films.tsx`, `resto.tsx`, `madia.tsx`, `agence.tsx`, `tarifs.tsx`, `contact.tsx` : une scène par page du site.
- `roue3d.ts`, `ouverture.ts`, `fin.ts` : la roue des pages en 3D.
- `mesures.ts` : relevés faits dans les pages par `outils/pages.js`.

Ce film réutilise `src/films/main` et `public` du dossier `../un-tour-sur-notre-site`. Il lui faut en plus, dans `public/` :

- `tour/` : les captures de pages, refaites par `outils/pages.js` et `outils/pages-entieres.js` sur un site local ;
- `medias/` : les images du même nom de `nasir-360-core/contenu/medias` ;
- `clips/` : les extraits des films, refaits par `outils/ralentis.sh`. Ils ne sont pas dans ce dépôt.

Rendu par morceaux : `outils/rendu.sh`, puis `outils/colle.sh`.
