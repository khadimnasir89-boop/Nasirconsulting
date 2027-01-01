# TerangaScan : installation

Extension 2.4.0, thème 1.3.0. Les fichiers gardent le nom technique `nasir-resto` pour que vos données et vos QR codes restent valables.

## Remplacer un essai déjà installé

1. Sauvegardez le site (fichiers et base).
2. Extensions > Ajouter > Téléverser > `nasir-resto-core.zip`, puis « Remplacer ».
3. Apparence > Thèmes > Ajouter > Téléverser > `nasir-resto-theme.zip`, puis « Remplacer ».
4. Videz le cache, puis passez une commande d'essai depuis un QR code déjà imprimé.
5. Dans chaque restaurant : photo de couverture (Réglages), photos des plats et plats conseillés (Menu).

Les restaurants, menus, commandes, accès et QR codes sont conservés. Les textes d'accueil que vous avez modifiés le restent aussi.

Si le site s'appelait exactement « Nasir Resto », son titre devient « TerangaScan ». Sinon, changez-le dans TerangaScan > Réglages du site.

## Première installation

1. **Elementor** (facultatif) : installez-le et activez-le si vous voulez composer les pages avec.
2. **Extension** : Extensions > Ajouter > Téléverser > `nasir-resto-core.zip`, puis Activer.
3. **Thème** : Apparence > Thèmes > Ajouter > Téléverser > `nasir-resto-theme.zip`, puis Activer.
4. **Permaliens** : Réglages > Permaliens > « Titre de la publication ».
5. **Contact** : TerangaScan > Réglages du site, vérifiez le numéro WhatsApp et l'e-mail.
6. **Premier restaurant** : TerangaScan > Restaurants, puis envoyez au gérant le message d'accès affiché.

## Modifier le site

Tout se passe dans le menu **TerangaScan** de l'administration :

- **Page d'accueil** : textes, images et vidéo de chaque section, ordre, sections masquées ou ajoutées. L'aperçu suit vos changements.
- **Pages** : créer, publier, retirer une page, l'ajouter au menu, écrire des articles.
- **Menu du site** : liens du haut et du bas.
- **Images et vidéos** : remplacer un visuel sans ouvrir la section.
- **Réglages du site** : nom, logo, coordonnées, réseaux sociaux, pied de page, texte affiché par Google.

Seul l'administrateur voit ces écrans. Un gérant ne voit que son restaurant.

Vous aviez déjà l'extension « Nasir Resto » (version 1) : ne la supprimez pas avant l'étape 2. Le Core la désactive et reprend toutes les données. Supprimez-la ensuite.

Le détail est dans `nasir-resto-core/README.md` et `nasir-resto-theme/README.md`.

## Reprendre les ventes dans Gestoflow

Dans l'espace restaurant : Caisse > Exporter.

- **Télécharger le catalogue** : plats, catégories et prix, une seule fois puis à chaque changement de carte. Gestoflow annonce créer les articles à partir d'un fichier Excel avec son assistant Mina IA.
- **Télécharger les ventes** : ventes encaissées d'un jour ou d'une période, détaillées par commande, par article et par paiement. À saisir en fin de journée dans Gestoflow.

Il n'y a pas encore d'envoi automatique : il faut pour cela un accès technique (API) fourni par l'éditeur de Gestoflow.
