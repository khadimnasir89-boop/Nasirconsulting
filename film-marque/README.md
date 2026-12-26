# « Dimanche » : comment Nasir Consulting vend la marque de ses clients

- **Film :** `dimanche-nasir-consulting.mp4` (1080 x 1920, 30 i/s, 47 s, voix off et musique).
- **Sans voix :** `dimanche-nasir-consulting-sans-voix.mp4`.
- **Refaire le film :** `npm install`, `python audio/compose.py out/mix-musique.wav`, `python audio/voix.py`, `python audio/mixe.py out/mix-musique.wav out/mix.wav`, `outils/rendu.sh fin final`, puis `outils/colle.sh fin <sortie.mp4>`.
- **Répliques et minutage :** `src/films/main/scene.ts`. **Personnages et objets :** `src/films/main/objets.ts`. **Voix, sous-titres et bouches :** `audio/voix.py`. **Textes et logo :** `src/films/main/textes.tsx`.
- Brief, plan, crédits et textes de publication : `BRIEF.md`, `BEATS.md`, `CREDITS.md`, `POST.md`.
