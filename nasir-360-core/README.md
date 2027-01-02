# Nasir 360 Core 1.5

Extension WordPress du site Nasir Consulting. Elle contient tout le contenu et les outils ; l'apparence est dans le thème **Nasir 360**.

Il faut WordPress 6.6 ou plus récent et PHP 7.4 ou plus récent. Un hébergement mutualisé cPanel suffit.

## Installer sur nasirconsulting.com

1. Sauvegardez le site : fichiers et base de données, depuis le panneau de l'hébergeur.
2. Vérifiez qu'**Elementor** (version gratuite) est installé et activé.
3. **Extensions > Ajouter > Téléverser** : `nasir-360-core.zip`, puis activez. Faites de même avec les quatre paquets, de `nasir-360-films-1.zip` à `nasir-360-films-4.zip`.
4. **Apparence > Thèmes > Ajouter > Téléverser** : `nasir-360-theme.zip`, puis activez.
5. **Nasir 360 > Installer le contenu** : cliquez sur « Installer le site ». Les films vont dans la médiathèque et les contenus d'exemple de WordPress à la corbeille. Le nom du site et l'heure de Dakar sont réglés s'ils étaient restés par défaut.
6. Si un message propose de désactiver l'ancienne extension « Nasir Consulting Core », acceptez : Nasir 360 la remplace. Vos services, réalisations et références restent en place.
7. **Nasir 360 > Mise en ligne** : suivez la liste, puis envoyez l'e-mail d'essai.

Les anciennes adresses restent valables ou sont redirigées. Pour revenir en arrière : **Nasir 360 > Mise en ligne > Remettre le site comme avant**, puis réactivez l'ancien thème et l'ancienne extension.

## Mettre à jour depuis la version 1.1, 1.2, 1.3 ou 1.4

1. Sauvegardez le site.
2. **Extensions > Ajouter > Téléverser** : `nasir-360-core.zip`, puis « Remplacer la version actuelle ».
3. Restez sur la page qui suit quelques secondes : un message annonce la fin. Les images sont copiées d'abord, puis les pages changent en une fois. Si la copie est interrompue, le site garde ses pages d'avant et reprend à la prochaine ouverture de l'administration.
4. Facultatif : `nasir-360-films-4.zip`, à installer et activer. Il ajoute la version horizontale du film TerangaScan, lue sur les écrans larges.

Depuis la 1.3 ou une version plus ancienne, mettez aussi le thème à jour dans **Apparence > Thèmes**.

La version 1.5 remplace « Nasir Resto » par **TerangaScan** : page de la solution, film, accueil, page Solutions, formulaire, menus et textes pour Google, Yoast compris. Les adresses `/solutions/nasir-resto/` et `/films/nasir-resto/` mènent aux nouvelles : les liens et les QR codes déjà diffusés restent valables. Vos autres pages ne changent pas.

## Mettre à jour depuis la version 1.0

Même ordre : l'extension, les quatre paquets de films, puis le thème. À chaque téléversement, choisissez « Remplacer la version actuelle ». Ouvrez ensuite **Nasir 360 > Installer le contenu** et cliquez sur « Mettre le contenu à jour ».

La case « Remplacer le contenu… » décide du sort de vos corrections : cochée, les pages prennent les nouveaux textes ; décochée, vos textes restent et seuls les manques sont ajoutés. Dans les deux cas, une copie est gardée : **Nasir 360 > Mise en ligne > Remettre le site comme avant**.

Quand l'administration l'annonce, les paquets de films peuvent être supprimés : les vidéos sont dans la médiathèque.

## Site de test et mise en ligne

Le domaine définitif est écrit dans **Nasir 360 > Réglages** (`nasirconsulting.com`). Sur toute autre adresse, le site se déclare « Site de test » et demande à Google de ne pas l'indexer. Sur le domaine définitif, cette consigne disparaît seule. Il n'y a rien à cocher.

La page **Mise en ligne** réunit :

- l'état du site (domaine, certificat, nom, contenus d'exemple, films, témoignages, mesure d'audience) ;
- un e-mail d'essai pour vérifier que les demandes de devis arrivent ;
- la vitesse : pages prêtes et règles du serveur ;
- l'inventaire des adresses de l'ancien site, avec la redirection de celles qui changent ;
- le remplacement de l'adresse du site de test restée dans les contenus après un transfert ;
- le retour à l'état d'avant l'installation, tant que cette copie n'a pas été effacée.

## Modifier le site

| Je veux changer | J'ouvre |
| --- | --- |
| Un texte ou l'ordre des blocs d'une page | La page, puis « Modifier avec Elementor » |
| Un prix, une formule, une prestation | Nasir 360 > Tarifs |
| Un film : vidéo, image, texte, ordre | Nasir 360 > Films |
| Un service, une réalisation, un logo, un témoignage, un membre | Nasir 360 > la liste correspondante |
| Le téléphone, l'e-mail, les réseaux, la signature, les budgets du formulaire | Nasir 360 > Réglages |
| Le menu | Apparence > Menus |
| Le titre et la phrase dans Google, l'image de partage | La boîte « Référencement » de la page |

Dans Elementor, les 26 blocs du site sont dans la catégorie **Nasir 360**.

**Menu.** Une page de plus dans Apparence > Menus trouve sa place : si la ligne est pleine, le menu passe sur deux lignes.

**Titres « enseigne ».** Écrivez une ligne par rangée : chacune s'étire pour remplir la largeur. Ajoutez `|` pour couper une ligne sur téléphone et `{nc}` pour placer le monogramme.

**Tarifs.** Nasir 360 > Tarifs : changez un prix, un texte ou l'ordre, ajoutez ou retirez une ligne, puis enregistrez. La page Tarifs, les pages de service, l'estimation du devis, Google et `llms.txt` suivent. Un prix vide affiche « Sur devis ». La mention facultative, par exemple « Prix hors taxes », s'affiche partout où il y a un total. « Revenir à la grille d'origine » rétablit les 34 tarifs livrés.

Pour écrire un prix dans un texte, collez `[n360_prix cle="site-vitrine"]` : il suivra la grille. La clé est écrite sous le nom de chaque prestation. Le lien `/contact/?tarifs=site-vitrine,logo` ouvre le formulaire avec ces prestations déjà choisies : pratique dans un e-mail à un client.

**Ajouter un film.** Nasir 360 > Films : déposez la vidéo MP4, puis donnez un titre et une phrase. La durée et le format sont lus dans le fichier, et l'image se choisit dans la vidéo avec un curseur. Le film apparaît seul sur la page Films, sur l'accueil, dans le plan du site et dans les données lues par Google. Déposées à plusieurs, les vidéos sont enregistrées masquées, à compléter une par une.

La vidéo part en morceaux de 2 Mo au plus : la limite d'envoi de l'hébergement ne bloque pas. Après une coupure, choisissez à nouveau le même fichier : l'envoi reprend où il s'était arrêté. Exportez en MP4 (H.264), idéalement sous 20 Mo. Les sous-titres `.srt` sont convertis en `.vtt`.

**Film de l'accueil.** Il porte l'étiquette « Film de l'accueil » dans la liste. Remplacez sa vidéo pour changer le film joué dans le logo. Pour en choisir un autre, modifiez le premier bloc de la page Accueil dans Elementor. Les téléphones reçoivent une version légère (moins de 1 Mo, muette) ; le film complet arrive quand le visiteur active le son. Si vous remplacez la vidéo, ajoutez aussi sa version légère dans la fiche du film : sans elle, un film de plus de 1,5 Mo attend un appui sur téléphone.

**Une solution.** La page TerangaScan se modifie dans Elementor. Le bloc « Simulateur de commande » laisse le visiteur faire avancer un ticket : changez la table, les plats et le total dans ses réglages. Dans « Écrans d'application », une capture d'ordinateur peut avoir une version pour téléphone, plus lisible. Le bloc « Films » sait aussi présenter un seul film en grand.

**Partenaires.** L'accueil montre une sélection de logos et un bouton vers la liste complète, sur la page L'agence. Un logo ajouté dans Nasir 360 > Références apparaît seul dans cette liste.

**Ajouter une étude de cas.** Nasir 360 > Réalisations : client, défi, réflexion, réponse, images des livrables, résultats. Un résultat s'écrit sur une ligne : `11 ans | de suivi du site | 2013 à 2024 | Suivi Nasir Consulting`. Une rubrique vide ne s'affiche pas.

**Témoignages.** Notez dans la fiche la date de l'accord de publication. La page Mise en ligne rappelle ceux qui n'en ont pas.

## Vitesse

Le site garde une copie de chaque page et l'envoie aussitôt, sans attendre WordPress. Chaque modification refait les copies : il n'y a rien à vider à la main. Une personne connectée voit toujours la page du moment.

**Nasir 360 > Mise en ligne > Vitesse** montre l'état. « Préparer toutes les pages » les visite une à une. « Tout effacer et vérifier le serveur » remet tout à zéro, par exemple après un changement d'hébergeur.

L'extension ajoute un bloc « Nasir 360 » en tête du fichier `.htaccess`, essaie le site, et le retire aussitôt si le serveur le refuse. Le bloc disparaît quand l'extension est désactivée. Pour tout couper, décochez « Pages prêtes » dans **Nasir 360 > Réglages**.

Si une autre extension de cache est active (WP Rocket, LiteSpeed Cache, W3 Total Cache…), elle garde la main. Si l'hébergeur a son propre cache, videz-le depuis son panneau quand une modification tarde à apparaître.

Pour les photos, déposez des images larges : WordPress prépare les tailles, et chaque écran reçoit celle qui lui convient.

## Référencement

L'extension s'occupe des dix points de base : partage (Open Graph), icône, titre unique, description, textes alternatifs, plan du site, adresse officielle, redirections 301, contenu lisible sans JavaScript et données structurées. Elle ajoute un plan des vidéos et un fichier `llms.txt` pour les assistants IA.

Si Yoast, Rank Math, All in One SEO, SEOPress ou The SEO Framework est actif, il garde la main sur les balises. L'extension complète seulement ce qui manque, sans balise en double.

Après la mise en ligne, donnez à la Search Console l'adresse affichée dans le contrôle SEO.

## Mesure d'audience

Avec **Site Kit**, il n'y a rien à faire. Sans lui, saisissez l'identifiant GA4 dans les réglages. Trois événements sont envoyés : `demande_devis`, une seule fois après une demande reçue, `clic_telephone` et `clic_whatsapp`. Aucun nom, e-mail ou message n'est transmis. Rien n'est mesuré sur le site de test.

## Demandes de devis

Les services choisis sur la roue, dans une page de service ou une solution suivent le visiteur jusqu'au formulaire. Les prestations cochées sur la page Tarifs aussi, avec leur total : l'e-mail et la fiche reçue reprennent chaque ligne au prix de la grille. Chaque demande est envoyée par e-mail et gardée dans **Nasir 360 > Demandes reçues** pendant douze mois. L'adresse de réception et la durée se changent dans les réglages. Si les e-mails n'arrivent pas, configurez l'envoi SMTP de l'hébergement ; les demandes restent visibles dans l'administration.

## Sans Elementor

Les pages gardent leur mise en page si Elementor est désactivé : l'extension les affiche elle-même. Il faut le réactiver pour les modifier.

Pour alléger les pages, l'extension ne charge les scripts d'Elementor et d'Essential Addons que sur les pages qui s'en servent. Ce réglage se coupe dans **Nasir 360 > Réglages**.

## Pour les développeurs

- `includes/class-n360-sections.php` décrit chaque bloc une seule fois. Cette description sert au widget Elementor, au code court `[n360 section="tour"]` et aux modèles du thème.
- `sections/` : le HTML des blocs. Un thème peut remplacer un bloc avec un fichier du même nom dans son dossier `nasir-360/`.
- `contenu/` : textes et médias de départ.
- `includes/class-n360-vitesse.php` : les pages prêtes, dans `wp-content/cache/nasir-360/`. `define( 'DONOTCACHEPAGE', true );` dans un modèle exclut sa page. `?n360=1` après une adresse affiche la page sans copie. `includes/class-n360-styles.php` place dans la copie les seuls styles dont la page se sert.
- `contenu/tarifs.php` : la grille d'origine. Celle modifiée dans l'administration est dans l'option `n360_tarifs`, et le filtre du même nom permet de la compléter.
- Filtre `n360_sections` pour ajouter un bloc, filtre `n360_paquets_films` pour livrer des vidéos à part, filtre `n360_film_poids_max` pour la taille maximale d'une vidéo (500 Mo), action `n360_demande_recue` après une demande de devis, action `n360_installe` après l'installation du contenu.
- Supprimer l'extension garde les contenus. Pour tout effacer, ajoutez `define( 'N360_TOUT_EFFACER', true );` dans `wp-config.php` avant de la supprimer.
- Polices Archivo et Manrope, licences OFL dans `assets/fonts/`.
