<?php
/**
 * Les pages du site, section par section.
 *
 * « @fichier » désigne un média fourni, « #identifiant » un contenu du site.
 * L'installation traduit cette liste en pages Elementor, entièrement modifiables.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

// Une démonstration se demande par le formulaire : la solution est déjà cochée.
$n360_demo_scan  = '/contact/?poles=terangascan&motif=demonstration&de=TerangaScan#devis';
$n360_demo_madia = '/contact/?poles=madia&motif=demonstration&de=Madia#devis';
$n360_wa_scan    = 'Bonjour, je souhaite une démonstration de TerangaScan pour mon restaurant.';

return array(

	/* ---------- Pages ---------- */
	'page'          => array(
		'accueil'          => array(
			'titre'    => 'Accueil',
			'reprend'  => array( 'home' ),
			'champs'   => array(
				'seo_titre'       => 'Agence de communication 360° à Dakar | Nasir Consulting',
				'seo_description' => 'Stratégie, identité visuelle, sites internet, réseaux sociaux et films : Nasir Consulting accompagne les entreprises et les institutions du Sénégal.',
				'seo_image'       => '@partage-nasir-consulting.jpg',
			),
			'sections' => array(
				// 01 Présentation et 02 film de l'agence : le ruban du logo s'ouvre sur le film.
				array( 'hero', array( 'film_lie' => '#n360_film/nasir-consulting' ) ),
				// 03 Références.
				array(
					'logos',
					array(
						'choix'  => array( '#nc_partner/institut-pasteur-de-dakar', '#nc_partner/groupe-teranga', '#nc_partner/agrohouse', '#nc_partner/dakar-mobilite', '#nc_partner/galsenfoot', '#nc_partner/afkaar', '#nc_partner/agropoles-du-senegal', '#nc_partner/maison-bise' ),
						'nombre' => 8,
						'fin'    => '',
					),
				),
				// 04 Réalisations.
				array(
					'projets',
					array(
						'choix'  => array( '#nc_project/agrohouse', '#nc_project/decom-sas', '#nc_project/afkaar', '#nc_project/galsenfoot-sn' ),
						'nombre' => 4,
						'reste'  => '',
						'intro'  => 'Une boutique de smoothies, une entreprise de BTP, une association culturelle, un média sportif : quatre projets, quatre réponses.',
					),
				),
				// 05 Expertises à 360°.
				array( 'tour' ),
				// 06 Films et animation : la liste de Nasir 360 > Films, sans celui déjà joué en haut de page.
				array( 'films', array( 'nombre' => 9 ) ),
				// 07 Solutions digitales.
				array( 'duo-solutions' ),
				// 08 L'agence en chiffres.
				array( 'chiffres' ),
				// 09 Témoignages.
				array( 'temoignages', array( 'nombre' => 2 ) ),
				array( 'journal', array( 'mise' => 'une', 'nombre' => 1 ) ),
				// 10 Contact et devis.
				array( 'appel' ),
			),
		),
		'agence'           => array(
			'titre'    => 'L’agence',
			'champs'   => array(
				'seo_titre'       => 'Notre agence de communication à Dakar | Nasir Consulting',
				'seo_description' => 'Découvrez Nasir Consulting, son équipe basée à Guédiawaye et sa façon de travailler avec les entreprises et les institutions du Sénégal.',
				'seo_image'       => '@partage-nasir-consulting.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Votre allié | pour une\ncommunication | qui produit\ndes résultats",
						'hauteur' => '0.75',
						'intro'   => 'Nasir Consulting est une agence de communication 360° basée à Dakar. Nous réunissons des professionnels expérimentés, animés par la passion de leur métier, qui mettent leur expertise et leur créativité au service de la réussite de leurs clients.',
					),
				),
				array( 'films', array( 'titre' => '', 'intro' => '', 'choix' => array( '#n360_film/nasir-consulting' ), 'mise' => 'grille', 'bouton' => '' ) ),
				array(
					'valeurs',
					array(
						'intro' => 'La stratégie donne le cap, la créativité fait la différence. Image de marque, sites internet, réseaux sociaux, films, marketing digital : nous accompagnons les entreprises comme les institutions à chaque étape, avec des solutions de qualité et une approche personnalisée.',
					),
				),
				array( 'methode' ),
				array( 'equipe', array( 'bios' => '' ) ),
				array( 'logos' ),
				array( 'temoignages' ),
				array( 'appel' ),
			),
		),
		'equipe'           => array(
			'titre'    => 'Équipe',
			'champs'   => array(
				'seo_titre'       => 'L’équipe de Nasir Consulting à Dakar',
				'seo_description' => 'Découvrez les profils de l’équipe de Nasir Consulting à Dakar et les compétences mobilisées pour vos projets de communication et de création digitale.',
				'seo_image'       => '@partage-nasir-consulting.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Des professionnels\nà votre écoute",
						'hauteur' => '0.75',
						'intro'   => 'Une équipe expérimentée, mobilisée pour la réussite de vos projets.',
					),
				),
				array( 'equipe', array( 'titre' => '', 'bios' => 'yes' ) ),
				array( 'appel' ),
			),
		),
		'nos-services'     => array(
			'titre'    => 'Services',
			'champs'   => array(
				'seo_titre'       => 'Services de communication digitale à Dakar | Nasir Consulting',
				'seo_description' => 'Comparez nos six expertises en stratégie, identité visuelle, création web, UX/UI, gestion des réseaux sociaux et référencement à Dakar.',
				'seo_image'       => '@partage-nasir-consulting.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Nos services de\ncommunication | digitale\nà Dakar",
						'hauteur' => '0.75',
						'intro'   => 'Tout ce qu’il faut pour communiquer efficacement : six pôles d’expertise complémentaires, activés ensemble ou séparément selon vos besoins.',
					),
				),
				array(
					'tour',
					array(
						'titre'   => "Composez\nvotre tour",
						'intro'   => 'Chaque pôle répond à une question que vos clients se posent déjà. Ajoutez ceux qui vous concernent, votre demande de devis se prépare toute seule.',
						'details' => 'yes',
					),
				),
				array( 'projets', array( 'titre' => "Le résultat,\nchez nos clients", 'choix' => array( '#nc_project/agrohouse', '#nc_project/afkaar', '#nc_project/galsenfoot-sn' ), 'reste' => '', 'nombre' => 3 ) ),
				array( 'appel' ),
			),
		),
		'solutions'        => array(
			'titre'    => 'Solutions',
			'champs'   => array(
				'seo_titre'       => 'Applications pour restaurants et commerces | Nasir Consulting',
				'seo_description' => 'TerangaScan fait commander à table par QR code, Madia suit factures, stock et créances. Deux applications conçues à Dakar, avec paiement mobile et FCFA.',
				'seo_image'       => '@partage-terangascan.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Des applications\npour servir, vendre\net encaisser",
						'hauteur' => '0.75',
						'intro'   => 'Prendre une commande, établir une facture, relancer un client : ces besoins reviennent d’un commerce à l’autre. Nous avons développé deux applications pour y répondre.',
					),
				),
				array(
					'solution',
					array(
						'titre'    => 'TerangaScan',
						'accroche' => 'La commande à table par QR code',
						'texte'    => 'Teranga, c’est l’hospitalité en wolof. Ici, elle tient dans un QR code : le client commande depuis sa table, la cuisine reçoit une sonnerie et le gérant suit tout sur un écran.',
						'points'   => array( 'Une carte QR à imprimer pour chaque table', 'Menu, photos et prix modifiés en un geste', 'La caisse du jour, par moyen de paiement' ),
						'mise'     => 'film',
						'film'     => '@terangascan-ouverture.mp4',
						'affiche'  => '@terangascan-ouverture-affiche.webp',
						'voile'    => 'leger',
						'fond'     => '#10183F',
						'bouton1'  => 'Découvrir TerangaScan',
						'lien1'    => '/solutions/terangascan/',
						'bouton2'  => 'Demander une démonstration',
						'lien2'    => $n360_demo_scan,
						'qr'       => 'yes',
						'qr_lien'  => '/solutions/terangascan/',
						'qr_titre' => 'Table 5',
						'qr_texte' => 'Scannez, c’est un vrai',
					),
				),
				array(
					'solution',
					array(
						'titre'     => 'Madia',
						'accroche'  => 'La gestion commerciale des commerçants et des PME',
						'texte'     => 'Pour savoir en un coup d’œil ce qui est vendu, ce qui reste en stock et ce que chaque client vous doit, depuis un téléphone ou un ordinateur.',
						'points'    => array( 'Factures, devis, bons de commande et de livraison', 'Créances, acomptes et échéancier', 'Un accès par vendeur, avec des droits adaptés' ),
						'mise'      => 'ecrans',
						'ecran'     => '@madia-tableau-de-bord.webp',
						'telephone' => '@madia-telephone.webp',
						'fond'      => '#0F2E45',
						'accent'    => '#F2A33A',
						'bouton1'   => 'Découvrir Madia',
						'lien1'     => '/solutions/madia/',
						'bouton2'   => 'Demander une démonstration',
						'lien2'     => $n360_demo_madia,
					),
				),
				array(
					'appel',
					array(
						'titre'  => "Une idée | d’application\npour votre | métier ?",
						'texte'  => 'Décrivez-nous une journée type et le moment où vous perdez du temps. Nous vous disons si un outil existant suffit ou s’il faut en développer un.',
						'bouton' => 'Décrire mon besoin',
						'lien'   => '/contact/?de=Solutions#devis',
					),
				),
			),
		),
		'tarifs'           => array(
			'titre'    => 'Tarifs',
			'champs'   => array(
				'seo_titre'       => 'Tarifs agence de communication à Dakar | Nasir Consulting',
				'seo_description' => 'Sites internet, réseaux sociaux, logos, vidéos, référencement : tous nos tarifs de départ en FCFA, à Dakar. Composez votre estimation en quelques clics.',
				'seo_image'       => '@partage-tarifs.jpg',
			),
			'sections' => array(
				array( 'tarifs-tete' ),
				array( 'tarifs' ),
				array( 'appel' ),
			),
		),
		'nos-realisations' => array(
			'titre'    => 'Réalisations',
			'champs'   => array(
				'seo_titre'       => 'Sites web et identités visuelles au Sénégal | Nos réalisations',
				'seo_description' => 'Explorez les sites, identités visuelles et films de Nasir Consulting au Sénégal, d’Agrohouse à Afkaar, Maison Bise et Galsenfoot.sn.',
				'seo_image'       => '@partage-nasir-consulting.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Sites web | et identités\nvisuelles | au Sénégal",
						'hauteur' => '0.75',
						'intro'   => 'Un aperçu des sites internet, des identités visuelles et des films que nous avons conçus.',
					),
				),
				array( 'projets', array( 'titre' => '', 'intro' => '', 'nombre' => 60, 'filtre' => 'yes', 'reste' => '', 'bouton' => '' ) ),
				array( 'missions' ),
				array( 'logos' ),
				array( 'appel' ),
			),
		),
		'films'            => array(
			'titre'    => 'Films',
			'champs'   => array(
				'seo_titre'       => 'Films publicitaires et motion design à Dakar | Nasir Consulting',
				'seo_description' => 'Dix films courts réalisés à Dakar, de 28 à 53 secondes : publicité, motion design et image institutionnelle, pour WhatsApp, Instagram ou votre site.',
				'seo_image'       => '@partage-films.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Films et | motion design\nà Dakar",
						'hauteur' => '0.75',
						'intro'   => 'De 28 à 53 secondes : des films pour raconter un métier, lancer un produit ou présenter une institution. Pour WhatsApp, Instagram, TikTok, votre site ou l’écran de votre stand.',
					),
				),
				array( 'films', array( 'titre' => '', 'intro' => '', 'nombre' => 60, 'mise' => 'grille', 'bouton' => '' ) ),
				array(
					'appel',
					array(
						'titre'  => "Quelle histoire\nraconte | votre produit ?",
						'texte'  => 'Un plat qui arrive, une commande qui part, un client qui revient : donnez-nous la scène, nous en faisons un film.',
						'bouton' => 'Parler de mon film',
						'lien'   => '/contact/?poles=films-motion-design&motif=film&de=Films#devis',
					),
				),
			),
		),
		'contact'          => array(
			'titre'    => 'Contact',
			'champs'   => array(
				'seo_titre'       => 'Contact et demande de devis à Dakar | Nasir Consulting',
				'seo_description' => 'Un projet de site, de communication ou de référencement au Sénégal ? Décrivez votre besoin à Nasir Consulting ou appelez le +221 77 592 43 33.',
				'seo_image'       => '@partage-nasir-consulting.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Parlons de\nvotre projet",
						'hauteur' => '0.6',
						'largeur' => '60',
						'intro'   => 'Décrivez votre besoin en quelques lignes, ou appelez-nous directement.',
					),
				),
				array( 'contact' ),
			),
		),
		'blog'             => array(
			'titre'    => 'Blog',
			'champs'   => array(
				'seo_titre'       => 'Blog communication et web à Dakar | Nasir Consulting',
				'seo_description' => 'Comparer deux devis de site, choisir un forfait de community management, recevoir plus d’appels depuis Google : nos conseils pour les entreprises de Dakar.',
				'seo_image'       => '@partage-nasir-consulting.jpg',
			),
			'sections' => array(),
		),
		'mentions-legales' => array(
			'titre'    => 'Mentions légales',
			'champs'   => array(
				'seo_titre'       => 'Mentions légales | Nasir Consulting',
				'seo_description' => 'Éditeur du site, propriété intellectuelle et traitement des données personnelles transmises à Nasir Consulting, agence de communication à Dakar.',
			),
			'sections' => array(
				array( 'entete', array( 'titre' => "Mentions\nlégales", 'hauteur' => '0.6' ) ),
				array( 'texte', array( 'fichier' => 'page-mentions-legales.html' ) ),
			),
		),
	),

	/* ---------- Pages des solutions ---------- */
	'n360_solution' => array(
		'terangascan' => array(
			'sections' => array(
				array(
					'solution',
					array(
						'titre'    => "Vos clients | commandent\ndepuis | leur table",
						'balise'   => 'h1',
						'logo'     => '@terangascan-logo-clair.webp',
						'accroche' => 'La commande à table par QR code',
						'texte'    => 'Ils scannent le QR code, choisissent leurs plats et suivent leur commande jusqu’au service. Vous recevez tout sur un seul écran.',
						'points'   => array(),
						'mise'     => 'film',
						'film'     => '@terangascan-ouverture.mp4',
						'affiche'  => '@terangascan-ouverture-affiche.webp',
						'voile'    => 'leger',
						'fond'     => '#10183F',
						'bouton1'  => 'Demander une démonstration',
						'lien1'    => $n360_demo_scan,
						'bouton2'  => 'Voir le film',
						'lien2'    => '/films/terangascan/',
						'qr'       => 'yes',
						'qr_lien'  => 'whatsapp:' . $n360_wa_scan,
						'qr_titre' => 'Table 5',
						'qr_texte' => 'Scannez pour une démonstration',
					),
				),
				array( 'comptoir' ),
				array(
					'ecrans',
					array(
						'titre'  => "Tout se passe\nsur le téléphone | du client",
						'intro'  => 'Le menu s’ouvre dans le navigateur. Il n’y a pas d’application à installer.',
						'fond'   => '#FFFFFF',
						'ecrans' => array(
							array( 'titre' => 'Il choisit en photo', 'texte' => 'Il voit vos plats, vos prix et ceux que vous conseillez. Il peut aussi chercher un plat par son nom.', 'image' => '@terangascan-plats.webp', 'format' => 'tel' ),
							array( 'titre' => 'Il précise', 'texte' => '« Sans piment », « bien cuit » : la cuisine lit sa demande sous le nom du plat.', 'image' => '@terangascan-precision.webp', 'format' => 'tel' ),
							array( 'titre' => 'Il suit sa commande', 'texte' => 'Reçue, en cuisine, prête, servie : son écran change de couleur à chaque étape.', 'image' => '@terangascan-suivi.webp', 'format' => 'tel' ),
							array( 'titre' => 'Il paie', 'texte' => 'Par mobile money ou en espèces, tout de suite ou à la fin du repas.', 'image' => '@terangascan-paiement.webp', 'format' => 'tel' ),
						),
					),
				),
				array(
					'films',
					array(
						'titre'   => "TerangaScan\nen 49 secondes",
						'intro'   => 'Des plats qui donnent faim, une commande qui traverse quatre pièces, une caisse à jour. Touchez l’image pour lancer le film avec le son.',
						'choix'   => array( '#n360_film/terangascan' ),
						'mise'    => 'une',
						'extrait' => '@terangascan-etapes.mp4',
						'vue'     => '@terangascan-etapes-affiche.webp',
						'bouton'  => '',
					),
				),
				array(
					'ecrans',
					array(
						'titre'  => "Le restaurant voit\ntoutes ses tables | sur un écran",
						'intro'  => 'Une tablette au comptoir suffit.',
						'fond'   => '#FFFFFF',
						'ecrans' => array(
							array( 'titre' => '', 'texte' => "Une sonnerie à chaque commande | La table, les plats et les précisions du client s’affichent aussitôt.\nUn bouton par étape | Envoyer en cuisine, commande prête, servie à table. Le client le voit en même temps.\nLe temps d’attente sur chaque ticket | Il passe au rouge quand une table attend trop longtemps.", 'image' => '@terangascan-commandes.webp', 'petite' => '@terangascan-commandes-telephone.webp', 'format' => 'large' ),
							array( 'titre' => 'La cuisine sait quoi préparer d’abord', 'texte' => 'Sur un second écran, la commande la plus ancienne passe en premier. Les plats sont écrits en grand, avec les précisions du client.', 'image' => '@terangascan-cuisine.webp', 'petite' => '@terangascan-cuisine-telephone.webp', 'format' => 'ordi' ),
							array( 'titre' => 'Un prix change, le menu est à jour tout de suite', 'texte' => 'Le gérant modifie lui-même ses plats, ses prix et ses photos. Quand un plat est fini, il le marque « Épuisé » et personne ne peut plus le commander.', 'image' => '@terangascan-menu.webp', 'petite' => '@terangascan-menu-telephone.webp', 'format' => 'ordi' ),
							array( 'titre' => 'Une carte à imprimer par table', 'texte' => 'Les cartes sont aux couleurs du restaurant, quatre par feuille A4. Vous pouvez changer le menu et les prix sans les réimprimer.', 'image' => '@terangascan-cartes.webp', 'format' => 'ordi' ),
							array( 'titre' => 'La caisse du jour se remplit toute seule', 'texte' => 'Le total encaissé par moyen de paiement, les heures les plus chargées et les plats les plus commandés. Les ventes se téléchargent en Excel.', 'image' => '@terangascan-caisse.webp', 'petite' => '@terangascan-caisse-telephone.webp', 'format' => 'ordi' ),
						),
					),
				),
				array(
					'valeurs',
					array(
						'titre'  => "Chaque restaurant\nencaisse sur son\npropre compte",
						'intro'  => 'Le client paie depuis la page où il suit sa commande. Le restaurant choisit les moyens qu’il accepte.',
						'points' => array(
							array( 'titre' => 'Sur le numéro du restaurant', 'texte' => 'Wave, Orange Money et Mixx by Yas. Le client paie, le gérant vérifie et confirme. Aucun compte à ouvrir.' ),
							array( 'titre' => 'Avec confirmation automatique', 'texte' => 'Avec un compte Wave Business ou PayTech, la commande passe à « payée » sans intervention.' ),
							array( 'titre' => 'En espèces', 'texte' => 'Le client prévient depuis son téléphone et un serveur vient encaisser.' ),
						),
					),
				),
				array(
					'faq',
					array(
						'titre'     => "Avant de vous\nlancer",
						'questions' => array(
							array( 'question' => 'Faut-il installer une application ?', 'reponse' => 'Non. Le client scanne le QR code avec son appareil photo et le menu s’ouvre. Le restaurant utilise une page web, sur une tablette, un téléphone ou un ordinateur.' ),
							array( 'question' => 'Faut-il une connexion internet ?', 'reponse' => 'Oui, pour le restaurant comme pour le client : le réseau mobile ou le Wi-Fi du restaurant. Vos serveurs peuvent toujours prendre une commande comme d’habitude.' ),
							array( 'question' => 'Qui peut changer le menu et les prix ?', 'reponse' => 'Le gérant, depuis son espace, quand il veut. Il n’a besoin de personne.' ),
							array( 'question' => 'Peut-on arrêter les commandes un moment ?', 'reponse' => 'Oui. Un bouton ferme les commandes. Le menu reste visible et un message prévient les clients.' ),
							array( 'question' => 'Que se passe-t-il si le réseau coupe pendant l’envoi ?', 'reponse' => 'Le client réessaie sans risque : une seule commande arrive en cuisine.' ),
							array( 'question' => 'Et si un client garde l’adresse du QR code ?', 'reponse' => 'Le gérant change le code de la table et imprime une nouvelle carte. L’ancien code ne marche plus.' ),
							array( 'question' => 'Peut-on équiper plusieurs restaurants ?', 'reponse' => 'Oui. Chaque restaurant a son menu, ses tables, ses QR codes et son accès. Un gérant ne voit que le sien.' ),
						),
					),
				),
				array(
					'appel',
					array(
						'titre'    => "Essayez-le\nà votre table",
						'texte'    => 'Nous vous montrons TerangaScan avec quelques plats de votre carte. Envoyez le nom de votre restaurant et le nombre de tables.',
						'bouton'   => 'Demander un devis',
						'lien'     => '/contact/?poles=terangascan&de=TerangaScan#devis',
						'whatsapp' => $n360_wa_scan,
					),
				),
			),
		),
		'madia'       => array(
			'sections' => array(
				array(
					'solution',
					array(
						'titre'     => "Factures, stock\net créances\nau même endroit",
						'balise'    => 'h1',
						'accroche'  => 'Madia, la gestion commerciale en FCFA',
						'texte'     => 'Facturez en quelques secondes, suivez ce que vos clients vous doivent et relancez par WhatsApp ou SMS, depuis votre téléphone ou votre ordinateur.',
						'points'    => array(),
						'mise'      => 'ecrans',
						'ecran'     => '@madia-tableau-de-bord.webp',
						'telephone' => '@madia-telephone.webp',
						'fond'      => '#0F2E45',
						'accent'    => '#F2A33A',
						'bouton1'   => 'Demander une démonstration',
						'lien1'     => $n360_demo_madia,
						'bouton2'   => 'Demander un devis',
						'lien2'     => '/contact/?poles=madia&de=Madia#devis',
					),
				),
				array(
					'ecrans',
					array(
						'titre'  => "Moins de cahiers,\nplus d’argent | encaissé",
						'intro'  => 'Pensé pour les boutiques, quincailleries, grossistes et prestataires qui vendent au comptant comme à crédit.',
						'fond'   => '#EDF0FA',
						'ecrans' => array(
							array( 'titre' => 'Une facture claire', 'texte' => 'Remises, TVA, acomptes et avoirs. Un devis accepté devient une facture en un clic, avec un PDF à votre en-tête.', 'image' => '@madia-facture.webp', 'format' => 'ordi' ),
							array( 'titre' => 'Qui vous doit quoi', 'texte' => 'Créances ouvertes, en retard ou soldées, paiements partiels et reste à encaisser.', 'image' => '@madia-creances.webp', 'format' => 'ordi' ),
							array( 'titre' => 'Une relance en un geste', 'texte' => 'Madia prépare le message avec le montant et le lien de la facture. Vous gardez la main sur l’envoi.', 'image' => '@madia-partage-whatsapp.webp', 'format' => 'tel' ),
							array( 'titre' => 'Le mois dans la poche', 'texte' => 'Chiffre d’affaires, trésorerie, échéances proches et alertes de stock.', 'image' => '@madia-telephone.webp', 'format' => 'tel' ),
						),
					),
				),
				array(
					'methode',
					array(
						'titre'  => "Prêt en\ntrois étapes",
						'intro'  => 'Vous pouvez saisir vos données au fil de l’eau ou importer votre liste de clients et de produits.',
						'etapes' => array(
							array( 'titre' => 'Votre espace est ouvert', 'texte' => 'Nous créons votre compte. Vous ajoutez votre logo, vos coordonnées et vos taux de TVA.' ),
							array( 'titre' => 'Clients et produits', 'texte' => 'Les prix et le stock sont prêts pour vos documents.' ),
							array( 'titre' => 'Vous facturez', 'texte' => 'Vous enregistrez les paiements en espèces, Wave ou Orange Money, et vous relancez quand il le faut.' ),
						),
					),
				),
				array(
					'faq',
					array(
						'titre'     => "Vos questions\nsur Madia",
						'questions' => array(
							array( 'question' => 'Faut-il installer un logiciel ?', 'reponse' => 'Non. Madia s’utilise dans le navigateur de votre téléphone, de votre tablette ou de votre ordinateur. Sur mobile, vous pouvez l’ajouter à l’écran d’accueil.' ),
							array( 'question' => 'Les montants sont-ils en FCFA ?', 'reponse' => 'Oui. Les documents, les totaux, la TVA et les tableaux de bord sont en francs CFA.' ),
							array( 'question' => 'Comment fonctionnent les rappels WhatsApp et SMS ?', 'reponse' => 'Madia prépare le message avec le montant, le numéro de facture et le lien vers le PDF, puis l’ouvre dans WhatsApp. Vous relisez et vous envoyez.' ),
							array( 'question' => 'Plusieurs personnes peuvent-elles l’utiliser ?', 'reponse' => 'Oui. Chaque collaborateur a son accès, avec un rôle qui limite ce qu’il peut voir ou modifier.' ),
							array( 'question' => 'Mes données sont-elles séparées de celles des autres entreprises ?', 'reponse' => 'Oui. Chaque entreprise dispose de son propre espace, et l’accès est contrôlé à chaque requête.' ),
						),
					),
				),
				array(
					'appel',
					array(
						'titre'    => "Mettez | de l’ordre\ndans vos | ventes",
						'texte'    => 'Nous vous ouvrons un accès et vous accompagnons pour la prise en main.',
						'bouton'   => 'Demander un devis',
						'lien'     => '/contact/?poles=madia&de=Madia#devis',
						'whatsapp' => 'Bonjour, je souhaite une démonstration de Madia.',
					),
				),
			),
		),
	),

	/* ---------- Compléments des pages de service ---------- */
	'nc_service'    => array(
		'strategie-conseil-communication' => array(
			array( 'missions' ),
			array( 'films', array( 'titre' => "Votre image\nsur le terrain", 'intro' => '', 'choix' => array( '#n360_film/image-institutionnelle' ), 'mise' => 'grille', 'bouton' => 'Tous les films' ) ),
		),
		'branding-identite-visuelle'      => array(
			array( 'projets', array( 'titre' => "Des marques | que nous\navons dessinées", 'choix' => array( '#nc_project/groupe-teranga', '#nc_project/decom-sas', '#nc_project/fadl', '#nc_project/esmp' ), 'reste' => '' ) ),
			array( 'films', array( 'titre' => "Reconnue\nde loin", 'intro' => '', 'choix' => array( '#n360_film/reconnue-de-loin' ), 'mise' => 'grille', 'bouton' => 'Tous les films' ) ),
		),
		'creation-sites-internet'         => array(
			array( 'projets', array( 'titre' => "Des sites | que nous\navons mis | en ligne", 'choix' => array( '#nc_project/agrohouse', '#nc_project/afkaar', '#nc_project/decom-sas', '#nc_project/wesaywedo' ), 'reste' => '' ) ),
			array( 'films', array( 'titre' => "Votre site\nne ferme jamais", 'intro' => '', 'choix' => array( '#n360_film/la-boutique-reste-ouverte' ), 'mise' => 'grille', 'bouton' => 'Tous les films' ) ),
		),
		'ux-design'                       => array( array( 'projets', array( 'titre' => "Des parcours | que nous\navons dessinés", 'choix' => array( '#nc_project/wesaywedo', '#nc_project/ikfini-sn', '#nc_project/nazir-footwear', '#nc_project/galsenfoot-sn' ), 'reste' => '' ) ) ),
		'reseaux-sociaux'                 => array( array( 'films', array( 'titre' => "Des films prêts\nà publier", 'choix' => array( '#n360_film/vous-voyez-une-veste', '#n360_film/afia-cafe-foire-de-dakar', '#n360_film/groupe-teranga-oumrah', '#n360_film/agrohouse', '#n360_film/terangascan' ) ) ) ),
		'web-marketing-seo'               => array(
			array( 'films', array( 'titre' => "Le référencement\nen deux films", 'intro' => '', 'choix' => array( '#n360_film/nasir-consulting', '#n360_film/une-table-pour-deux' ), 'mise' => 'grille', 'bouton' => 'Tous les films' ) ),
			array( 'journal', array( 'titre' => "Nos conseils\nsur le blog" ) ),
		),
	),
);
