# Afia Café · Foire de Dakar — film vertical 34 s

1080 × 1920, 30 i/s, H.264 / AAC, −14 LUFS. Montage calé sur 120 BPM (1 temps = 15 images).

| Temps | Plan | Rush |
|---|---|---|
| 0:00 | La main range les sachets, l’étagère ; mention « Réalisation Nasir Consulting » | IMG_9022, IMG_9021 |
| 0:02 | Plongée dans le logo, la fente du grain s'ouvre | IMG_9015 |
| 0:04 | Le stand, « FOIRE DE DAKAR » en café liquide au sol | IMG_9020 |
| 0:08 | 1 goût, 2 goûts, 3 goûts : le logo reste fixe, le bac change | IMG_9016, 9017, 9018 |
| 0:11 | 4 goûts, 5 goûts : panoramique du comptoir | IMG_9015 |
| 0:14 | « Tous les goûts sont permis » | IMG_9019, 9022 |
| 0:17 | Quatre plans rapides | IMG_9021, 9020, 9018, 9017 |
| 0:19 | Le sachet en main devient le visuel produit | IMG_9023 |
| 0:22 | Visuel produit animé | image fournie |
| 0:25 | La fente se referme, logo, Foire de Dakar, téléphone | — |
| 0:30 | « Vidéo réalisée par Nasir Consulting », nasirconsulting.com | `logo.png` |

## Reconstruire

Les rushs, la musique et les fichiers intermédiaires ne sont pas dans le dépôt. Convertir les rushs avec `convert.sh`
puis placer la musique dans `$AFIA_WORK/audio/score.wav`, puis dans `src/` :
`track.py`, `solve.py`, `assets.py`, `logo_hd.py`, `geo.py`, `look.py`, `layers.py`, `cache.sh`, `render.sh`, `sound.py`.
Textes, minutage et couleurs : `film.py`. Mention d’ouverture et carton Nasir Consulting : `signature.py` (`SIGNATURE=0` pour rendre le film sans signature).

## Crédits

- Musique : création originale générée avec ElevenLabs Music pour ce film. Bruitages : synthèse (`sound.py`).
- Polices : Jost et Montserrat (SIL Open Font License). Logo et slogan : relevés sur le comptoir du stand.
