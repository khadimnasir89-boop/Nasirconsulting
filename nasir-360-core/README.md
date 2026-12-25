# Nasir 360 Core

Extension WordPress du site Nasir Consulting. Elle contient tout le contenu et les outils ; l'apparence est dans le thème **Nasir 360**.

Il faut WordPress 6.6 ou plus récent et PHP 7.4 ou plus récent. Un hébergement mutualisé cPanel suffit.

## Installer

1. Sauvegardez le site.
2. Installez et activez **Elementor** (version gratuite).
3. **Extensions > Ajouter > Téléverser** : `nasir-360-core.zip`, puis activez.
4. **Apparence > Thèmes > Ajouter > Téléverser** : `nasir-360-theme.zip`, puis activez.
5. **Nasir 360 > Installer le contenu** : cliquez sur « Installer le site ».
6. Si l'extension « Nasir Consulting Core » est encore active, désactivez-la avec le bouton proposé.
7. **Nasir 360 > Contrôle SEO** : lancez le contrôle des dix points.

Les services, réalisations et articles déjà en ligne sont repris à la même adresse, sans doublon. L'ancienne version de chaque page reste dans ses révisions.

## Modifier le site

| Je veux changer | J'ouvre |
| --- | --- |
| Un texte ou l'ordre des blocs d'une page | La page, puis « Modifier avec Elementor » |
| Un service, une réalisation, un film, un logo, un membre | Nasir 360 > la liste correspondante |
| Le téléphone, l'e-mail, les réseaux, l'appel de fin de page | Nasir 360 > Réglages |
| Le menu | Apparence > Menus |
| Le titre et la phrase dans Google, l'image de partage | La boîte « Référencement » de la page |

Dans Elementor, les 20 blocs du site sont dans la catégorie **Nasir 360**.

**Titres « enseigne ».** Écrivez une ligne par rangée : chacune s'étire pour remplir la largeur. Ajoutez `|` pour couper une ligne sur téléphone et `{nc}` pour placer le monogramme.

**Ajouter un film.** Nasir 360 > Films > Ajouter : la vidéo MP4, son format, sa durée, une image à la une et le texte du film. Il apparaît seul sur la page Films, dans le plan du site et dans les données lues par Google.

**Ajouter une réalisation.** Choisissez la couleur du client et la présentation du visuel (logo, capture de site, image, film). L'ordre se règle avec le champ « Ordre ».

## Référencement

L'extension s'occupe des dix points de base : partage (Open Graph), icône, titre unique, description, textes alternatifs, plan du site, adresse officielle, redirections 301, contenu lisible sans JavaScript et données structurées. Elle ajoute un plan des vidéos et un fichier `llms.txt` pour les assistants IA.

Si Yoast, Rank Math, All in One SEO, SEOPress ou The SEO Framework est actif, il garde la main sur les balises. L'extension complète seulement ce qui manque, sans balise en double.

Après la mise en ligne, donnez à la Search Console l'adresse affichée dans le contrôle SEO.

## Demandes de devis

Chaque demande est envoyée par e-mail et gardée dans **Nasir 360 > Demandes reçues** pendant douze mois. L'adresse de réception et la durée se changent dans les réglages. Si les e-mails n'arrivent pas, configurez l'envoi SMTP de l'hébergement ; les demandes restent visibles dans l'administration.

## Sans Elementor

Les pages gardent leur mise en page si Elementor est désactivé : l'extension les affiche elle-même. Il faut le réactiver pour les modifier.

## Pour les développeurs

- `includes/class-n360-sections.php` décrit chaque bloc une seule fois. Cette description sert au widget Elementor, au code court `[n360 section="tour"]` et aux modèles du thème.
- `sections/` : le HTML des blocs. Un thème peut remplacer un bloc avec un fichier du même nom dans son dossier `nasir-360/`.
- `contenu/` : textes et médias de départ.
- Filtre `n360_sections` pour ajouter un bloc, action `n360_demande_recue` après une demande de devis, action `n360_installe` après l'installation du contenu.
- Supprimer l'extension garde les contenus. Pour tout effacer, ajoutez `define( 'N360_TOUT_EFFACER', true );` dans `wp-config.php` avant de la supprimer.
- Police Archivo, licence OFL (`assets/fonts/archivo-LICENCE.txt`).
