# Thème TerangaScan

L'apparence du site TerangaScan : en-tête, pied de page, accueil, connexion des restaurants, pages et articles. Tout le métier est dans l'extension **TerangaScan Core**, à installer avant.

## Installer

1. Elementor, si vous l'utilisez (facultatif).
2. L'extension `nasir-resto-core.zip`.
3. Ce thème : **Apparence > Thèmes > Ajouter > Téléverser**, `nasir-resto-theme.zip`.

L'accueil s'affiche tout de suite avec des textes prêts à l'emploi.

## Modifier le site

| Quoi | Où |
| --- | --- |
| Textes, images et vidéos de l'accueil | **TerangaScan > Page d'accueil** |
| Pages et articles | **TerangaScan > Pages** |
| Menu du haut et du bas | **TerangaScan > Menu du site** |
| Nom, logo, icône, coordonnées, réseaux sociaux | **TerangaScan > Réglages du site** (le logo TerangaScan s'affiche par défaut) |
| Ajout dans le pied de page (horaires, plan) | **Apparence > Widgets** |
| Accueil composé par vous | Créez une page, composez-la avec Elementor ou l'éditeur, puis choisissez-la dans **Réglages > Lecture** |

Tant que la page choisie comme accueil est vide, le thème affiche ses propres sections. Pour une page composée sur toute la largeur, choisissez le modèle « Pleine largeur ».

## Pour les développeurs

- `style.css` : tous les styles, sans compilation. `theme.json` : couleurs et police de l'éditeur.
- `nasir-resto/connexion.php` et `nasir-resto/sections/` : pages et sections du Core dessinées par le thème.
- Avec Elementor Pro, l'en-tête, le pied de page, les articles et les archives peuvent être remplacés.
- Police Archivo, licence OFL (`assets/fonts/`).
- `assets/img/` : captures de l'application avec un restaurant fictif. Les photos de plats ont été créées par IA (modèle Z-Image-Turbo, licence Apache 2.0) ; la photo d'accueil se remplace dans **TerangaScan > Images et vidéos**.
