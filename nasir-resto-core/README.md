# TerangaScan Core

Teranga signifie « hospitalité » en wolof. Les dossiers et les ZIP gardent le nom technique `nasir-resto` : le changer ferait perdre le lien avec une installation existante.

Extension WordPress : commande à table par QR code, suivi en temps réel et paiement par mobile money ou en espèces, pour plusieurs restaurants sur un seul site.

Elle contient tout le métier : restaurants, menus, tables, commandes, paiements, textes du site et widgets Elementor. L'apparence du site est dans le thème **TerangaScan**.

- **Le client** scanne le QR code de sa table, choisit ses plats, envoie sa commande et la suit : reçue, en cuisine, prête, servie. Il paie depuis la même page. Aucune application à installer.
- **Le restaurant** reçoit les commandes avec une sonnerie, les fait avancer, encaisse, et gère son menu, ses prix, ses tables et ses QR codes.
- **Vous** créez les restaurants et leurs accès, et vous modifiez le site, depuis l'administration WordPress.

## Installer

1. Si vous utilisez Elementor, installez-le et activez-le d'abord. Il est facultatif.
2. **Extensions > Ajouter > Téléverser** : `nasir-resto-core.zip`, puis activez.
3. **Apparence > Thèmes > Ajouter > Téléverser** : `nasir-resto-theme.zip`, puis activez.
4. **Réglages > Permaliens** : choisissez « Titre de la publication ».
5. Vérifiez que le site est en `https://` et que le fuseau horaire est le bon (**Réglages > Général**, « Dakar »).

Il faut WordPress 6.2 ou plus récent et PHP 7.4 ou plus récent. Un hébergement mutualisé cPanel suffit.

**Un essai est déjà installé ?** Sauvegardez le site, téléversez les deux ZIP et choisissez « Remplacer ». Les restaurants, menus, commandes, accès et QR codes sont conservés.

> Imprimez les QR codes seulement quand le nom de domaine est définitif : l'adresse du site est inscrite dans chaque code.

**Vous aviez l'extension « Nasir Resto » (version 1) ?** Ne la supprimez pas avant. Activez le Core : il désactive l'ancienne et reprend les restaurants, les menus, les commandes, les accès et les QR codes. Vous pouvez ensuite supprimer l'ancienne, les données restent.

## Changer de thème

Les écrans de commande (menu du client, suivi, espace restaurant, cartes à imprimer) sont dans le Core. Les QR codes déjà imprimés continuent donc de marcher avec n'importe quel thème. Les textes de l'accueil et vos coordonnées restent aussi : ils sont enregistrés par le Core.

## Modifier le site

Le menu **TerangaScan** de l'administration réunit les restaurants et le site. Ces écrans sont réservés à l'administrateur.

| Écran | À quoi il sert |
| --- | --- |
| Restaurants | Créer les restaurants et leurs accès |
| Page d'accueil | Modifier chaque section avec un aperçu, changer l'ordre, masquer, ajouter une section |
| Pages | Créer une page, la publier ou la retirer, l'ajouter au menu, écrire des articles |
| Menu du site | Les liens du haut et du pied de page |
| Images et vidéos | Ajouter des fichiers et remplacer les visuels de l'accueil |
| Réglages du site | Nom, logo, icône, coordonnées, réseaux sociaux, pied de page, description pour Google et les partages |

- **Vidéos** : collez un lien YouTube ou Vimeo, ou choisissez un fichier MP4. Pour YouTube et Vimeo, le lecteur ne se charge qu'au clic. Une vidéo plus lourde que la limite de l'hébergeur va sur YouTube.
- **Masquer une section** : l'interrupteur de la page d'accueil, ou un titre vide. Son lien disparaît aussi du menu de départ.
- **Revenir en arrière** : dans une section, « Rétablir les textes de départ » remet aussi les images de départ.
- **Table de démonstration** : dans la section du même nom, choisissez une table pour afficher son QR code sur l'accueil.

Les mêmes réglages restent disponibles dans **Apparence > Personnaliser**.

Pour placer une section ailleurs :

- **Elementor** : les widgets sont dans la catégorie « TerangaScan » ;
- **éditeur WordPress** : le code court `[nresto_section nom="paiement" titre="Payer à table"]`. Noms possibles : `accueil`, `video`, `client`, `simulateur`, `gerant`, `cuisine`, `carte`, `tables`, `paiement`, `caisse`, `essai`, `questions`, `contact`.

## Créer un restaurant

1. Ouvrez **TerangaScan > Restaurants** dans l'administration.
2. Remplissez le nom, l'e-mail du gérant et le nombre de tables. Cochez « Menu d'exemple » pour ne pas partir d'une page vide.
3. Copiez le message d'accès affiché et envoyez-le au gérant. Le mot de passe n'est montré qu'une fois.

Depuis cette page, vous pouvez aussi ouvrir l'espace d'un restaurant, donner un nouveau mot de passe, ajouter un accès pour un employé, suspendre un restaurant (impayé, fermeture) ou le supprimer.

**Copier un menu** : sur la fiche d'un restaurant, « Télécharger le menu » donne un fichier que vous pouvez importer dans un autre restaurant, à la suite ou à la place du menu existant. Les photos ne sont pas copiées.

Un gérant ne voit que son restaurant et n'a pas accès à l'administration WordPress.

## L'espace du restaurant

Adresse : `https://votre-site/espace-restaurant/`

| Écran | À quoi il sert |
| --- | --- |
| Commandes | Recevoir, envoyer en cuisine, servir, encaisser. À garder ouvert sur la tablette du comptoir. |
| Cuisine | Les plats à préparer, en grand, le plus ancien en premier. Pour un second écran. |
| Menu | Catégories, plats, prix, photos, plats conseillés, ordre, « Épuisé » en un geste. |
| Tables et QR | Ajouter des tables, imprimer les cartes (quatre par feuille A4), changer un code. |
| Caisse | Total du jour par moyen de paiement, commandes par heure, plats les plus commandés et liste des commandes. « Exporter » télécharge les ventes et le catalogue en Excel, pour Gestoflow, un tableur ou un comptable. |
| Réglages | Nom, logo, photo de couverture, couleur, moyens de paiement, mot de passe. |

À l'ouverture, appuyez une fois sur la bande jaune : le navigateur a besoin de ce geste pour autoriser la sonnerie.

## Paiements

Chaque restaurant règle ses moyens de paiement dans **Réglages**. L'argent va directement sur son compte.

| Moyen | Ce qu'il faut | Confirmation |
| --- | --- | --- |
| Espèces | Rien | Le client demande, un serveur vient, le gérant confirme |
| Wave, Orange Money, Mixx by Yas sur numéro | Le numéro du restaurant, ou son lien de paiement | Le client appuie sur « J'ai payé », le gérant vérifie et confirme |
| Wave automatique | Un compte Wave Business avec clé API | Automatique |
| PayTech (Orange Money, Mixx by Yas, Wave, carte) | Un compte marchand PayTech | Automatique |

Pour **Wave automatique**, collez la clé API dans Réglages, puis déclarez à Wave l'adresse de notification affichée, pour l'événement `checkout.session.completed`. Pour **PayTech**, commencez avec « Mode test ».

Faites toujours un vrai paiement d'un petit montant avant d'ouvrir un moyen automatique aux clients.

Les clés sont chiffrées dans la base. Elles dépendent des clés de sécurité de `wp-config.php` : si vous changez ces dernières, il faudra ressaisir les clés de paiement.

## Temps réel

À chaque étape, l'extension réécrit un petit fichier dans `wp-content/uploads/nresto-live/`. Les écrans le relisent toutes les deux secondes, sans solliciter PHP ni la base. Si l'hébergeur bloque ces fichiers, les écrans passent d'eux-mêmes par l'API, avec un délai d'environ cinq secondes.

Le client peut aussi activer des notifications pour être prévenu écran éteint. Sur iPhone, Apple les réserve aux pages ajoutées à l'écran d'accueil ; sans cela, la page ouverte suffit pour suivre.

Avec une extension de cache, excluez `/table/`, `/suivi/`, `/espace-restaurant/` et `/wp-json/nresto/`.

## Questions fréquentes

**Des commandes arrivent sans client à la table.** Quelqu'un a gardé l'adresse du QR code. Dans Tables et QR, choisissez « Changer le code » pour cette table et réimprimez sa carte. Une table ne peut pas avoir plus de six commandes non traitées à la fois.

**Le réseau coupe pendant l'envoi.** Le client peut réessayer sans risque : une seule commande arrive.

**Un prix change pendant qu'un client choisit.** Il voit le nouveau total et doit confirmer.

**Désinstaller.** Supprimer l'extension garde les restaurants, menus et commandes. Pour les effacer aussi, ajoutez `define( 'NRESTO_DELETE_DATA', true );` dans `wp-config.php` avant de la supprimer. Les comptes des gérants restent dans **Utilisateurs**, à supprimer à la main.

## Pour les développeurs

- `includes/` : logique, une classe par sujet. `templates/` : pages. `assets/` : CSS et JavaScript sans compilation.
- `widgets/` : widgets Elementor, chargés seulement si Elementor est actif.
- Un thème peut remplacer une page du Core avec un fichier du même nom dans son dossier `nasir-resto/`, par exemple `nasir-resto/connexion.php`.
- API : `/wp-json/nresto/v1/`, partie `client/` publique (jetons non devinables) et partie `resto/` réservée aux comptes restaurant.
- Thème : le filtre `nresto_home_sections` indique que l'accueil affiche les sections, `nresto_default_menu` donne les liens de départ et `nresto_default_image` les images de départ.
- Filtres : `nresto_wave_api` et `nresto_paytech_api` pour pointer vers un serveur de test.
- Composants inclus : police Archivo (licence OFL), qrcode-generator 2.0.4 (licence MIT).
