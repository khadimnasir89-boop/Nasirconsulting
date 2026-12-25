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

$n360_demo_resto = 'whatsapp:Bonjour, je souhaite une démonstration de Nasir Resto.';
$n360_demo_madia = 'whatsapp:Bonjour, je souhaite une démonstration de Madia.';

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
				array(
					'hero',
					array(
						'film'     => '@film-accueil-nasir-consulting.mp4',
						'affiche'  => '@film-accueil-affiche.webp',
						'film_lie' => '#n360_film/nasir-resto',
						'legende'  => 'Une salle de restaurant où chaque table a la couleur de sa commande : c’est notre film pour Nasir Resto.',
					),
				),
				array( 'logos' ),
				array( 'tour' ),
				array(
					'solution',
					array(
						'titre'    => "Nasir\nResto",
						'accroche' => 'Le client scanne, la cuisine reçoit, la salle suit.',
						'texte'    => 'Un QR code par table. Le client ouvre la carte sur son téléphone, commande, suit son plat et paie. Il n’a aucune application à installer.',
						'points'   => array( 'Commande suivie en direct : reçue, en cuisine, prête, servie', 'Paiement par Wave, Orange Money, Mixx by Yas ou en espèces', 'Plats, prix et tables modifiés par le restaurant' ),
						'mise'     => 'film',
						'film'     => '@nasir-resto-salle-en-direct.mp4',
						'affiche'  => '@nasir-resto-salle-affiche.webp',
						'fond'     => '#10183F',
						'bouton1'  => 'Découvrir Nasir Resto',
						'lien1'    => '/solutions/nasir-resto/',
						'bouton2'  => 'Demander une démonstration',
						'lien2'    => $n360_demo_resto,
						'qr'       => 'yes',
						'qr_lien'  => '/solutions/nasir-resto/',
						'qr_titre' => 'Table 5',
						'qr_texte' => 'Scannez, c’est un vrai',
					),
				),
				array(
					'solution',
					array(
						'titre'     => 'Madia',
						'accroche'  => 'Vos factures, votre stock et vos créances, enfin au même endroit.',
						'texte'     => 'L’application de gestion des boutiques, quincailleries, grossistes et prestataires qui vendent au comptant comme à crédit. Tous les montants sont en FCFA.',
						'points'    => array( 'Factures et devis en PDF, à votre en-tête', 'Relances par WhatsApp ou SMS', 'Alerte avant la rupture de stock' ),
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
				array( 'projets', array( 'nombre' => 7, 'intro' => 'Sites internet, identités visuelles, boutiques en ligne et films : quelques-unes de nos collaborations.' ) ),
				array( 'films' ),
				array( 'methode' ),
				array( 'temoignages' ),
				array( 'journal' ),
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
				array(
					'valeurs',
					array(
						'intro' => 'Stratégie, image de marque, sites internet, réseaux sociaux, marketing digital : nous accompagnons les entreprises comme les institutions à chaque étape, avec des solutions de qualité et une approche personnalisée.',
					),
				),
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
				array( 'methode' ),
				array( 'projets', array( 'titre' => "Le résultat,\nchez nos clients", 'choix' => array( '#nc_project/agrohouse', '#nc_project/afkaar', '#nc_project/galsenfoot-sn' ), 'reste' => '', 'nombre' => 3 ) ),
				array( 'appel' ),
			),
		),
		'solutions'        => array(
			'titre'    => 'Solutions',
			'champs'   => array(
				'seo_titre'       => 'Applications pour restaurants et commerces | Nasir Consulting',
				'seo_description' => 'Nasir Resto fait commander à table par QR code, Madia suit factures, stock et créances. Deux applications conçues à Dakar, avec paiement mobile et FCFA.',
				'seo_image'       => '@partage-nasir-resto.jpg',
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
						'titre'    => "Nasir\nResto",
						'accroche' => 'La commande à table par QR code, en direct',
						'texte'    => 'Pour les restaurants, les cafés et les terrasses. Le client commande depuis son téléphone, la cuisine reçoit une sonnerie, le gérant suit tout sur un écran.',
						'points'   => array( 'Une carte QR à imprimer pour chaque table', 'Menu, prix et ruptures modifiés en un geste', 'Caisse du jour par moyen de paiement' ),
						'mise'     => 'film',
						'film'     => '@nasir-resto-salle-en-direct.mp4',
						'affiche'  => '@nasir-resto-salle-affiche.webp',
						'fond'     => '#10183F',
						'bouton1'  => 'Découvrir Nasir Resto',
						'lien1'    => '/solutions/nasir-resto/',
						'bouton2'  => 'Demander une démonstration',
						'lien2'    => $n360_demo_resto,
						'qr'       => 'yes',
						'qr_lien'  => '/solutions/nasir-resto/',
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
					),
				),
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
				array( 'logos' ),
				array( 'appel' ),
			),
		),
		'films'            => array(
			'titre'    => 'Films',
			'champs'   => array(
				'seo_titre'       => 'Films publicitaires et motion design à Dakar | Nasir Consulting',
				'seo_description' => 'Films courts pour WhatsApp, Instagram et TikTok, compréhensibles sans le son. Regardez nos motion designs pour Nasir Resto et Agrohouse, à Dakar.',
				'seo_image'       => '@partage-films.jpg',
			),
			'sections' => array(
				array(
					'entete',
					array(
						'titre'   => "Films et | motion design\nà Dakar",
						'hauteur' => '0.75',
						'intro'   => 'Des films courts, compréhensibles sans le son, pensés pour WhatsApp, Instagram, TikTok ou l’écran de votre stand.',
					),
				),
				array( 'films', array( 'titre' => '', 'intro' => '', 'nombre' => 60, 'mise' => 'grille', 'bouton' => '' ) ),
				array(
					'appel',
					array(
						'titre'  => "Quelle histoire\nraconte | votre produit ?",
						'texte'  => 'Un plat qui arrive, une commande qui part, un client qui revient : donnez-nous la scène, nous en faisons un film.',
						'bouton' => 'Parler de mon film',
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
						'intro'   => 'Une question, un besoin, une idée ? Écrivez-nous : nous vous répondons dans les meilleurs délais.',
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
		'nasir-resto' => array(
			'sections' => array(
				array(
					'solution',
					array(
						'titre'    => "La commande | à table\npar QR code",
						'balise'   => 'h1',
						'accroche' => 'Nasir Resto : le client scanne, choisit, suit et paie.',
						'texte'    => 'Un QR code sur chaque table ouvre votre carte sur le téléphone du client. La commande arrive en cuisine avec une sonnerie, et chacun sait où en est le plat.',
						'points'   => array(),
						'mise'     => 'film',
						'film'     => '@nasir-resto-salle-en-direct.mp4',
						'affiche'  => '@nasir-resto-salle-affiche.webp',
						'fond'     => '#10183F',
						'bouton1'  => 'Demander une démonstration',
						'lien1'    => $n360_demo_resto,
						'bouton2'  => 'Voir le film',
						'lien2'    => '/films/nasir-resto/',
						'qr'       => 'yes',
						'qr_lien'  => $n360_demo_resto,
						'qr_titre' => 'Table 5',
						'qr_texte' => 'Scannez pour une démonstration',
					),
				),
				array(
					'ecrans',
					array(
						'titre'  => "À table, | trois gestes\net rien | à installer",
						'intro'  => 'Une seule page suffit, de la carte au paiement. Elle s’ouvre avec l’appareil photo du téléphone.',
						'fond'   => '#EDF0FA',
						'ecrans' => array(
							array( 'titre' => 'Il choisit', 'texte' => 'Le menu s’ouvre à la bonne table. Le client ajoute ses plats et précise « sans piment ».', 'image' => '@nasir-resto-menu-client.webp', 'format' => 'tel' ),
							array( 'titre' => 'Il suit', 'texte' => 'Reçue, en cuisine, prête, servie : l’écran change de couleur à chaque étape.', 'image' => '@nasir-resto-suivi-commande.webp', 'format' => 'tel' ),
							array( 'titre' => 'Il paie comme il veut', 'texte' => 'Wave, Orange Money, Mixx by Yas ou espèces. L’argent va directement sur le compte du restaurant.', 'image' => '@nasir-resto-paiement.webp', 'format' => 'tel' ),
						),
					),
				),
				array(
					'ecrans',
					array(
						'titre'  => "En salle | et en cuisine,\ntout sur | un écran",
						'intro'  => 'Une tablette au comptoir suffit. Vous envoyez en cuisine, vous servez, vous encaissez.',
						'fond'   => '#FFFFFF',
						'ecrans' => array(
							array( 'titre' => 'Les commandes en direct', 'texte' => 'Chaque commande avance d’une colonne à l’autre, avec le numéro de table et le total.', 'image' => '@nasir-resto-commandes-gerant.webp', 'format' => 'ordi' ),
							array( 'titre' => 'Votre carte, à jour', 'texte' => 'Un plat est épuisé ? Un geste le retire du menu. Prix, photos et catégories se changent de la même façon.', 'image' => '@nasir-resto-menu-gerant.webp', 'format' => 'ordi' ),
						),
					),
				),
				array( 'films', array( 'titre' => "Le film,\nen 46 secondes", 'intro' => '', 'choix' => array( '#n360_film/nasir-resto', '#n360_film/agrohouse' ), 'bouton' => 'Tous les films' ) ),
				array(
					'faq',
					array(
						'titre'     => "Avant de vous\nlancer",
						'questions' => array(
							array( 'question' => 'Le client doit-il installer une application ?', 'reponse' => 'Non. Il scanne le QR code avec l’appareil photo de son téléphone et la carte s’ouvre dans son navigateur.' ),
							array( 'question' => 'Quels moyens de paiement sont acceptés ?', 'reponse' => 'Les espèces, Wave, Orange Money et Mixx by Yas. L’argent arrive directement sur le compte du restaurant. Avec un compte marchand, la confirmation peut être automatique.' ),
							array( 'question' => 'Que se passe-t-il si le réseau coupe pendant l’envoi ?', 'reponse' => 'Le client réessaie sans risque : une seule commande arrive en cuisine.' ),
							array( 'question' => 'Comment éviter les commandes passées de l’extérieur ?', 'reponse' => 'Une table ne peut pas avoir plus de six commandes en attente. Et si quelqu’un a gardé l’adresse d’un QR code, vous changez le code de cette table et réimprimez sa carte.' ),
							array( 'question' => 'Peut-on équiper plusieurs restaurants ?', 'reponse' => 'Oui. Chaque restaurant a son menu, ses tables, ses QR codes et son accès. Un gérant ne voit que le sien.' ),
							array( 'question' => 'Qui imprime les QR codes ?', 'reponse' => 'Vous, depuis l’espace du restaurant : les cartes sortent à quatre par feuille A4.' ),
						),
					),
				),
				array(
					'appel',
					array(
						'titre'    => "Essayez-le\nà votre table",
						'texte'    => 'Nous vous montrons Nasir Resto avec quelques plats de votre carte. Dites-nous combien de tables vous avez.',
						'bouton'   => 'Demander un devis',
						'lien'     => '/contact/?poles=nasir-resto',
						'whatsapp' => 'Bonjour, je souhaite une démonstration de Nasir Resto.',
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
						'lien2'     => '/contact/?poles=madia',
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
						'lien'     => '/contact/?poles=madia',
						'whatsapp' => 'Bonjour, je souhaite une démonstration de Madia.',
					),
				),
			),
		),
	),

	/* ---------- Compléments des pages de service ---------- */
	'nc_service'    => array(
		'strategie-conseil-communication' => array( array( 'methode' ) ),
		'branding-identite-visuelle'      => array( array( 'projets', array( 'titre' => "Des marques | que nous\navons dessinées", 'choix' => array( '#nc_project/groupe-teranga', '#nc_project/decom-sas', '#nc_project/fadl', '#nc_project/esmp' ), 'reste' => '' ) ) ),
		'creation-sites-internet'         => array( array( 'projets', array( 'titre' => "Des sites | que nous\navons mis | en ligne", 'choix' => array( '#nc_project/agrohouse', '#nc_project/afkaar', '#nc_project/galsenfoot-sn' ), 'reste' => '' ) ) ),
		'ux-design'                       => array( array( 'projets', array( 'titre' => "Des parcours | que nous\navons dessinés", 'choix' => array( '#nc_project/wesaywedo', '#nc_project/ikfini-sn', '#nc_project/nazir-footwear' ), 'reste' => '' ) ) ),
		'reseaux-sociaux'                 => array( array( 'films', array( 'titre' => "Des films prêts\nà publier" ) ) ),
		'web-marketing-seo'               => array( array( 'journal', array( 'titre' => "Nos conseils\nsur le blog" ) ) ),
	),
);
