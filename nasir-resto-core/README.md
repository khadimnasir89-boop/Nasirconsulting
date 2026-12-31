# Nasir Resto Core

Extension WordPress : commande à table par QR code, suivi en temps réel et paiement par mobile money ou en espèces, pour plusieurs restaurants sur un seul site.

Elle contient tout le métier : restaurants, menus, tables, commandes, paiements, textes du site et widgets Elementor. L'apparence du site est dans le thème **Nasir Resto**.

- **Le client** scanne le QR code de sa table, choisit ses plats, envoie sa commande et la suit : reçue, en cuisine, prête, servie. Il paie depuis la même page. Aucune application à installer.
- **Le restaurant** reçoit les commandes avec une sonnerie, les fait avancer, encaisse, et gère son menu, ses prix, ses tables et ses QR codes.
- **Vous** créez les restaurants et leurs accès depuis l'administration WordPress.

## Nouveautés de la version 2.1

- Menu du client en photos : couverture du restaurant, plats conseillés, fiche de chaque plat, recherche.
- Suivi en plein écran, dans la couleur de l'étape en cours.
- Espace restaurant redessiné pour ordinateur, tablette et téléphone, avec un écran Cuisine sur fond noir.
- Caisse avec les commandes par heure et les plats les plus commandés.
- Nouvelles cartes QR à imprimer. Les cartes déjà imprimées restent valables.

**Mise à jour depuis la version 2.0** : sauvegardez le site, téléversez le nouveau ZIP et choisissez « Remplacer ». Les restaurants, menus, commandes, accès et QR codes sont conservés. Dans chaque restaurant, ajoutez ensuite une photo de couverture (Réglages), les photos des plats et les plats conseillés (Menu).

## Installer

1. Si vous utilisez Elementor, installez-le et activez-le d'abord. Il est facultatif.
2. **Extensions > Ajouter > Téléverser** : `nasir-resto-core.zip`, puis activez.
3. **Apparence > Thèmes > Ajouter > Téléverser** : `nasir-resto-theme.zip`, puis activez.
4. **Réglages > Permaliens** : choisissez « Titre de la publication ».
5. Vérifiez que le site est en `https://` et que le fuseau horaire est le bon (**Réglages > Général**, « Dakar »).

Il faut WordPress 6.2 ou plus récent et PHP 7.4 ou plus récent. Un hébergement mutualisé cPanel suffit.

> Imprimez les QR codes seulement quand le nom de domaine est définitif : l'adresse du site est inscrite dans chaque code.

**Vous aviez l'extension « Nasir Resto » (version 1) ?** Ne la supprimez pas avant. Activez le Core : il désactive l'ancienne et reprend les restaurants, les menus, les commandes, les accès et les QR codes. Vous pouvez ensuite supprimer l'ancienne, les données restent.

## Changer de thème

Les écrans de commande (menu du client, suivi, espace restaurant, cartes à imprimer) sont dans le Core. Les QR codes déjà imprimés continuent donc de marcher avec n'importe quel thème. Les textes de l'accueil et vos coordonnées restent aussi : ils sont enregistrés par le Core.

## Textes, coordonnées et démonstration

**Restaurants > Textes et contact** ouvre l'outil Personnaliser :

- un volet par section de l'accueil ; videz le titre d'une section pour la masquer ;
- « Coordonnées » : le numéro WhatsApp des boutons, le téléphone, l'e-mail et l'adresse ;
- « Essai » : choisissez une table d'un restaurant de démonstration pour afficher son QR code sur l'accueil.

Pour placer une section ailleurs :

- **Elementor** : les widgets sont dans la catégorie « Nasir Resto » ;
- **éditeur WordPress** : le code court `[nresto_section nom="paiement" titre="Payer à table"]`. Noms possibles : `accueil`, `client`, `simulateur`, `gerant`, `cuisine`, `carte`, `tables`, `paiement`, `caisse`, `essai`, `questions`, `contact`.

## Créer un restaurant

1. Ouvrez **Restaurants** dans le menu de l'administration.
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
| Caisse | Total du jour par moyen de paiement, commandes par heure, plats les plus commandés et liste des commandes. |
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
- Filtres : `nresto_wave_api` et `nresto_paytech_api` pour pointer vers un serveur de test.
- Composants inclus : police Archivo (licence OFL), qrcode-generator 2.0.4 (licence MIT).
