# Film de présentation TerangaScan

Film de 46 secondes, 30 images par seconde, sans voix, en horizontal (16:9) et en vertical (9:16). Il se comprend aussi sans le son.

- `terangascan-presentation-16x9.mp4` : site, YouTube, Facebook, LinkedIn, écran de présentation (57 Mo).
- `terangascan-presentation-16x9-whatsapp.mp4` : envoi direct sur WhatsApp (8 Mo, 1280 × 720).
- `terangascan-presentation-9x16.mp4` : TikTok, Reels, Shorts et stories (57 Mo).
- `terangascan-presentation-9x16-whatsapp.mp4` : statut et envoi WhatsApp (8 Mo, 720 × 1280).

Les versions pleine qualité sont dans la bibliothèque du projet, pas dans ce dépôt.

Le vertical n'est pas un recadrage : chaque plan 3D a son propre cadrage. Les phrases laissent libres 380 px en bas et 120 px à droite, là où TikTok et Instagram affichent le pseudo, la légende et les boutons.

## Ce que montre le film

1. La nuit tombe sur une terrasse. « Ce soir, la table 5 a faim. »
2. Un téléphone lit le QR code. « Elle scanne. » Le nom TerangaScan apparaît.
3. « Elle choisit. », « Elle commande. » : les vrais écrans du client.
4. « Vous recevez. » : le vrai tableau du gérant.
5. « Elle suit tout, en direct. » : en cuisine, prête, servie.
6. « Elle paie comme elle veut. » : Wave, Orange Money, Mixx by Yas ou espèces.
7. « Et toute la salle avec elle. » : vue du dessus, une couleur par étape.
8. « Un QR code par table. », « Vos plats. », « Vos prix. », « Vous gérez tout. »
9. Carte de fin : QR code, logo, téléphone, e-mail et site.

## Ce qui est réel et ce qui est reconstitué

- Les écrans viennent de l'application installée en local : même code, mêmes textes, mêmes couleurs. Leurs animations sont accélérées pour le film.
- Le restaurant, les tables, le téléphone et le plat sont des images de synthèse.
- « Chez Awa », les prénoms, les plats, les prix et les heures sont des exemples.
- Le QR code de la carte de fin et celui de la table 5 ouvrent https://nasirconsulting.com. Les autres QR codes sont décoratifs.

## Son

- Musique : créée avec ElevenLabs Music depuis le compte de Nasir Consulting. Vérifiez les droits d'usage commercial de votre abonnement avant une diffusion payante.
- Bruitages : synthétisés pour ce film. L'alerte du gérant et le carillon du client sont ceux de l'application.

## Refaire le film

Les sources sont dans `source/`. Ordre des étapes :

1. `textures.js`, `ecrans.py`, `viseur.js` : images posées sur les objets 3D.
2. `rendu.sh` (`scene.py`, `plans.py`) : plans 3D avec Blender (module Python `bpy`).
3. `plaques.py`, `fond.py` : développement, images intermédiaires, vapeur et mise au point.
4. `construire.js`, `tourner.sh` : page du film et rendu des images avec Playwright. `plan.sh` enchaîne les étapes 3 et 4 pour un plan.
   Pour le vertical : `rendu-v.sh`, puis `plan-v.sh`, avec les mêmes sources (elles s'adaptent quand la hauteur dépasse la largeur).
5. `sons.py`, `mixage.py` : bruitages et mixage.
6. `monter.sh` : assemblage final avec ffmpeg.

Le nom et la page de fin ont été refaits seuls pour TerangaScan avec `fin.sh`, à partir des films d'origine (gardés dans l'historique du dépôt).

Les écrans de ce film sont ceux de la première interface de l'application. Le film de lancement (`nasir-resto-video-maj/`) montre l'interface actuelle.

Pour changer un texte ou un contact, modifiez `film.src.js`, puis reprenez à l'étape 4.
