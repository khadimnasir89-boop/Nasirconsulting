<?php
/**
 * Registre des sections.
 *
 * Chaque section est décrite une seule fois : son nom, ses champs, ses valeurs par défaut.
 * Cette description sert au widget Elementor, au code court [n360] et aux modèles du thème.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Sections {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'declarer_assets' ), 5 );
		add_shortcode( 'n360', array( __CLASS__, 'code_court' ) );
	}

	/**
	 * Feuille de style, script et police des sections.
	 */
	public static function declarer_assets() {
		wp_register_style( 'n360-sections', N360_URL . 'assets/css/sections.css', array(), self::version( 'assets/css/sections.css' ) );
		wp_register_script( 'n360-sections', N360_URL . 'assets/js/sections.js', array(), self::version( 'assets/js/sections.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}

	/**
	 * Version d'un fichier : change quand le fichier change, pour vider le cache du navigateur.
	 *
	 * @param string $fichier Chemin relatif.
	 * @return string
	 */
	public static function version( $fichier ) {
		$t = @filemtime( N360_CHEMIN . $fichier ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		return N360_VERSION . ( $t ? '.' . $t : '' );
	}

	/**
	 * Raccourci pour décrire un champ.
	 *
	 * @param string $type    Type : texte, zone, riche, enseigne, image, video, lien, choix, oui, nombre, couleur, contenu, contenus, liste.
	 * @param string $libelle Libellé.
	 * @param mixed  $defaut  Valeur par défaut.
	 * @param array  $plus    Options, choix, champs, aide.
	 * @return array
	 */
	private static function c( $type, $libelle, $defaut = '', $plus = array() ) {
		return array_merge( array( 'type' => $type, 'libelle' => $libelle, 'defaut' => $defaut ), $plus );
	}

	/**
	 * Champs communs à tous les titres.
	 *
	 * @param string $titre   Titre par défaut.
	 * @param string $hauteur Hauteur par défaut.
	 * @return array
	 */
	private static function titre( $titre, $hauteur = '1' ) {
		return array(
			'titre'   => self::c( 'enseigne', 'Titre', $titre, array( 'aide' => 'Une ligne par rangée : chacune s’étire pour remplir la largeur. Ajoutez « | » pour couper la ligne sur téléphone.' ) ),
			'hauteur' => self::c( 'choix', 'Hauteur du titre', $hauteur, array( 'choix' => array( '0.6' => 'Très bas', '0.75' => 'Bas', '1' => 'Normal', '1.3' => 'Haut' ) ) ),
		);
	}

	/**
	 * Toutes les sections.
	 *
	 * @return array
	 */
	public static function toutes() {
		static $s = null;
		if ( null !== $s ) {
			return $s;
		}
		$balises = array( 'h1' => 'H1 (un seul par page)', 'h2' => 'H2', 'h3' => 'H3' );

		$s = array(
			'hero'        => array(
				'nom'    => 'Accueil : enseigne et film',
				'icone'  => 'eicon-banner',
				'champs' => self::titre( "Agence de | communication\n{nc} 360°\nqui donne le cap", '0.75' ) + array(
					'poles'     => self::c( 'oui', 'Écrire les métiers à droite de « 360° »', 'yes', array( 'aide' => 'Sur ordinateur. Les noms courts viennent de Nasir 360 > Services.' ) ),
					'intro'     => self::c( 'zone', 'Introduction', 'À Dakar, Nasir Consulting conçoit des stratégies, des marques et des expériences digitales qui font grandir les entreprises et les institutions.' ),
					'bouton1'   => self::c( 'texte', 'Bouton principal', 'Démarrer un projet' ),
					'lien1'     => self::c( 'lien', 'Lien du bouton principal', '/contact/' ),
					'bouton2'   => self::c( 'texte', 'Second bouton', 'Voir nos réalisations' ),
					'lien2'     => self::c( 'lien', 'Lien du second bouton', '/nos-realisations/' ),
					'film_lie'  => self::c( 'contenu', 'Film de l’agence', '', array( 'contenu' => 'n360_film', 'aide' => 'Lu sans le son, avec ses sous-titres. Le visiteur peut activer le son.' ) ),
					'film'      => self::c( 'video', 'Autre version pour l’accueil (MP4, 16:9)', '', array( 'aide' => 'Facultatif : une version plus courte ou plus légère que le film choisi ci-dessus.' ) ),
					'affiche'   => self::c( 'image', 'Image avant le film', '', array( 'aide' => 'Laissez vide pour reprendre l’image du film.' ) ),
					'legende'   => self::c( 'texte', 'Phrase sur le film', '', array( 'aide' => 'Laissez vide pour reprendre la signature de Nasir 360 > Réglages.' ) ),
					'zoom'      => self::c( 'oui', 'Agrandir le film au défilement', 'yes' ),
				),
			),
			'entete'      => array(
				'nom'    => 'En-tête de page',
				'icone'  => 'eicon-header',
				'champs' => self::titre( 'Titre de | la page', '0.75' ) + array(
					'intro'   => self::c( 'zone', 'Introduction', '' ),
					'largeur' => self::c( 'choix', 'Largeur du titre sur ordinateur', '100', array( 'choix' => array( '100' => 'Toute la largeur', '75' => 'Trois quarts', '60' => 'Deux tiers' ) ) ),
					'fil'     => self::c( 'oui', 'Afficher le fil d’Ariane', 'yes' ),
				),
			),
			'enseigne'    => array(
				'nom'    => 'Titre enseigne',
				'icone'  => 'eicon-t-letter-bold',
				'champs' => self::titre( "Votre titre\nsur deux lignes" ) + array(
					'balise'  => self::c( 'choix', 'Niveau du titre', 'h2', array( 'choix' => $balises ) ),
					'largeur' => self::c( 'choix', 'Largeur sur ordinateur', '100', array( 'choix' => array( '100' => 'Toute la largeur', '75' => 'Trois quarts', '60' => 'Deux tiers', '45' => 'Moitié' ) ) ),
					'texte'   => self::c( 'zone', 'Texte sous le titre', '' ),
				),
			),
			'logos'       => array(
				'nom'    => 'Références (logos)',
				'icone'  => 'eicon-logo',
				'champs' => self::titre( "Ils nous font\nconfiance" ) + array(
					'choix'  => self::c( 'contenus', 'Références à montrer', array(), array( 'contenu' => 'nc_partner', 'aide' => 'Laissez vide pour suivre l’ordre de Nasir 360 > Références. La taille de chaque logo se règle dans sa fiche.' ) ),
					'nombre' => self::c( 'nombre', 'Nombre de logos au maximum', 60 ),
					'bouton' => self::c( 'texte', 'Bouton vers la liste complète', 'Tous nos partenaires', array( 'aide' => 'Affiché quand la section ne montre qu’une partie des références.' ) ),
					'suite'  => self::c( 'lien', 'Page de la liste complète', '/agence/#partenaires' ),
					'fin'    => self::c( 'texte', 'Dernière case', 'Et vous ?' ),
					'lien'   => self::c( 'lien', 'Lien de la dernière case', '/contact/' ),
				),
			),
			'tour'        => array(
				'nom'    => 'Services : le tour complet',
				'icone'  => 'eicon-circle-o',
				'champs' => self::titre( "Six métiers,\nun tour complet" ) + array(
					'intro'    => self::c( 'zone', 'Introduction', 'Choisissez les pôles qui vous concernent, sur la roue ou dans la liste. Votre sélection vous suit jusqu’au formulaire de devis.' ),
					'bouton'   => self::c( 'texte', 'Bouton', 'Demander un devis' ),
					'lien'     => self::c( 'lien', 'Page du formulaire', '/contact/' ),
					'details'  => self::c( 'oui', 'Lister les prestations de chaque pôle', '' ),
				),
			),
			'duo-solutions' => array(
				'nom'    => 'Solutions côte à côte',
				'icone'  => 'eicon-columns',
				'champs' => self::titre( "Nos solutions\ndigitales" ) + array(
					'intro'     => self::c( 'zone', 'Introduction', 'Deux logiciels conçus à Dakar, pour deux moments précis : la commande à table et la facture.' ),
					'solutions' => self::c(
						'liste',
						'Solutions',
						array(
							array(
								'solution' => '#n360_solution/terangascan',
								'accroche' => 'La commande à table par QR code',
								'texte'    => 'Le client scanne le code de sa table, choisit en photo, suit sa commande et paie depuis son téléphone. La cuisine et la caisse voient tout en direct.',
								'film'     => '@terangascan-etapes.mp4',
								'image'    => '@terangascan-etapes-affiche.webp',
								'fond'     => '#10183F',
								'demo'     => '/contact/?poles=terangascan&motif=demonstration&de=TerangaScan#devis',
							),
							array(
								'solution' => '#n360_solution/madia',
								'accroche' => 'Factures, stock et créances en FCFA',
								'texte'    => 'Le commerçant établit sa facture, suit son stock et relance ses impayés par WhatsApp ou SMS, depuis un téléphone ou un ordinateur.',
								'film'     => '',
								'image'    => '@madia-tableau-de-bord.webp',
								'fond'     => '#0F2E45',
								'demo'     => '/contact/?poles=madia&motif=demonstration&de=Madia#devis',
							),
						),
						array(
							'champs' => array(
								'accroche' => self::c( 'texte', 'Accroche', '' ),
								'solution' => self::c( 'contenu', 'Solution', '', array( 'contenu' => 'n360_solution' ) ),
								'texte'    => self::c( 'zone', 'Texte', '' ),
								'image'    => self::c( 'image', 'Image' ),
								'film'     => self::c( 'video', 'Film en boucle, à la place de l’image' ),
								'fond'     => self::c( 'couleur', 'Couleur de fond', '#10183F' ),
								'demo'     => self::c( 'lien', 'Lien « Demander une démonstration »', '/contact/' ),
							),
						)
					),
				),
			),
			'chiffres'    => array(
				'nom'    => 'L’agence en chiffres',
				'icone'  => 'eicon-counter',
				'champs' => self::titre( "L’agence\nen chiffres" ) + array(
					'intro'    => self::c( 'zone', 'Introduction', 'Chaque chiffre a sa période et sa source.' ),
					'chiffres' => self::c(
						'liste',
						'Chiffres',
						array(
							array( 'valeur' => '11 ans', 'libelle' => 'de référencement suivi pour un même média, Galsenfoot.sn', 'periode' => 'Janvier 2013 à janvier 2024', 'source' => 'Suivi Nasir Consulting' ),
							array( 'valeur' => '{realisations}', 'libelle' => 'réalisations présentées, avec leur client et nos missions', 'periode' => 'À ce jour', 'source' => 'Page Réalisations' ),
							array( 'valeur' => '{films}', 'libelle' => 'films à regarder en entier, de l’agence et de ses clients', 'periode' => 'À ce jour', 'source' => 'Page Films' ),
							array( 'valeur' => '{solutions}', 'libelle' => 'logiciels conçus à Dakar, pour les restaurants et les commerces', 'periode' => 'À ce jour', 'source' => 'Page Solutions' ),
						),
						array(
							'champs' => array(
								'valeur'  => self::c( 'texte', 'Chiffre', '', array( 'aide' => 'Un nombre et son unité. {realisations}, {films}, {solutions}, {services} et {references} se comptent tout seuls.' ) ),
								'libelle' => self::c( 'texte', 'Ce qu’il mesure', '' ),
								'periode' => self::c( 'texte', 'Période', '' ),
								'source'  => self::c( 'texte', 'Source', '', array( 'aide' => 'Un chiffre sans période ou sans source n’est pas affiché.' ) ),
							),
						)
					),
				),
			),
			'missions'    => array(
				'nom'    => 'Missions détaillées',
				'icone'  => 'eicon-table-of-contents',
				'champs' => self::titre( "Des missions | de terrain,\ndes rôles précis" ) + array(
					'intro' => self::c( 'zone', 'Introduction', 'Ce que nous avons fait, avec quels supports et pendant combien de temps. Missions menées par El Hadji Cheikh Nasir Touré, fondateur de l’agence.' ),
				),
			),
			'solution'    => array(
				'nom'    => 'Solution à la une',
				'icone'  => 'eicon-device-mobile',
				'champs' => array(
					'titre'      => self::c( 'enseigne', 'Titre', 'TerangaScan' ),
					'balise'     => self::c( 'choix', 'Niveau du titre', 'h2', array( 'choix' => $balises ) ),
					'logo'       => self::c( 'image', 'Logo de la solution', '', array( 'aide' => 'Facultatif, au-dessus de l’accroche. En blanc ou en couleurs claires : le fond est sombre.' ) ),
					'accroche'   => self::c( 'texte', 'Accroche', 'La commande à table par QR code' ),
					'texte'      => self::c( 'zone', 'Texte', '' ),
					'points'     => self::c( 'liste', 'Points clés', array(), array( 'champs' => array( 'texte' => self::c( 'texte', 'Point', '' ) ) ) ),
					'mise'       => self::c( 'choix', 'Présentation', 'film', array( 'choix' => array( 'film' => 'Film en fond', 'ecrans' => 'Écrans de l’application' ) ) ),
					'film'       => self::c( 'video', 'Film en boucle' ),
					'affiche'    => self::c( 'image', 'Image avant le film' ),
					'voile'      => self::c( 'choix', 'Voile sur le film', 'plein', array( 'choix' => array( 'plein' => 'Normal', 'leger' => 'Léger : l’image est déjà sombre à gauche et en haut' ) ) ),
					'ecran'      => self::c( 'image', 'Écran d’ordinateur' ),
					'telephone'  => self::c( 'image', 'Écran de téléphone' ),
					'fond'       => self::c( 'couleur', 'Couleur de fond', '#10183F' ),
					'accent'     => self::c( 'couleur', 'Couleur d’accent', '#E8453C' ),
					'bouton1'    => self::c( 'texte', 'Bouton principal', 'Découvrir la solution' ),
					'lien1'      => self::c( 'lien', 'Lien du bouton principal', '/solutions/' ),
					'bouton2'    => self::c( 'texte', 'Second bouton', 'Demander une démonstration' ),
					'lien2'      => self::c( 'lien', 'Lien du second bouton', '/contact/' ),
					'qr'         => self::c( 'oui', 'Afficher un QR code à scanner', '' ),
					'qr_lien'    => self::c( 'lien', 'Adresse ouverte par le QR code', '/solutions/terangascan/' ),
					'qr_titre'   => self::c( 'texte', 'Titre du QR code', 'Table 5' ),
					'qr_texte'   => self::c( 'texte', 'Texte sous le QR code', 'Scannez pour essayer' ),
				),
			),
			'projets'     => array(
				'nom'    => 'Réalisations',
				'icone'  => 'eicon-gallery-masonry',
				'champs' => self::titre( "Des projets dont\nnous sommes fiers" ) + array(
					'intro'    => self::c( 'zone', 'Introduction', '' ),
					'choix'    => self::c( 'contenus', 'Réalisations à montrer', array(), array( 'contenu' => 'nc_project', 'aide' => 'Laissez vide pour suivre l’ordre défini dans Nasir 360 > Réalisations.' ) ),
					'nombre'   => self::c( 'nombre', 'Nombre', 7 ),
					'filtre'   => self::c( 'oui', 'Filtrer par secteur', '' ),
					'reste'    => self::c( 'oui', 'Citer les autres réalisations en dessous', 'yes' ),
					'bouton'   => self::c( 'texte', 'Bouton', 'Toutes les réalisations' ),
					'lien'     => self::c( 'lien', 'Lien du bouton', '/nos-realisations/' ),
				),
			),
			'films'       => array(
				'nom'    => 'Films et motion design',
				'icone'  => 'eicon-video-playlist',
				'champs' => self::titre( "Films\net motion\ndesign" ) + array(
					'intro'  => self::c( 'zone', 'Introduction', 'Publicités, motion design, films institutionnels. Touchez une image pour lancer le film.' ),
					'choix'  => self::c( 'contenus', 'Films à montrer', array(), array( 'contenu' => 'n360_film', 'aide' => 'Laissez vide pour suivre la liste de Nasir 360 > Films : même ordre, et les nouveaux films arrivent seuls.' ) ),
					'nombre' => self::c( 'nombre', 'Nombre', 8 ),
					'mise'   => self::c( 'choix', 'Présentation', 'rail', array( 'choix' => array( 'rail' => 'Bande qui défile', 'grille' => 'Grille détaillée', 'une' => 'Un seul film, en grand' ) ) ),
					'extrait' => self::c( 'video', 'Extrait muet du film en grand (16:9)', '', array( 'aide' => 'Facultatif, pour « Un seul film, en grand ». Sans lui, l’image du film est affichée.' ) ),
					'vue'    => self::c( 'image', 'Image du film en grand (16:9)' ),
					'bouton' => self::c( 'texte', 'Bouton', 'Tous les films' ),
					'lien'   => self::c( 'lien', 'Lien du bouton', '/films/' ),
				),
			),
			'methode'     => array(
				'nom'    => 'Méthode en étapes',
				'icone'  => 'eicon-time-line',
				'champs' => self::titre( "Une collaboration | étroite,\nétape par étape" ) + array(
					'intro'  => self::c( 'zone', 'Introduction', 'Nous travaillons main dans la main avec vous pour cerner vos besoins et y répondre avec précision.' ),
					'etapes' => self::c(
						'liste',
						'Étapes',
						array(
							array( 'titre' => 'Une stratégie solide', 'texte' => 'Nous définissons une stratégie de communication pour toucher un public plus large et atteindre vos objectifs.' ),
							array( 'titre' => 'Un design soigné', 'texte' => 'Nous créons un design qui allie esthétique et fonctionnalité, fidèle à votre identité.' ),
							array( 'titre' => 'La transition digitale', 'texte' => 'Nous vous accompagnons dans l’adoption des nouveaux outils et la transformation de vos processus.' ),
							array( 'titre' => 'Un site sur mesure', 'texte' => 'Nous concevons votre site web selon vos directives, prêt à évoluer avec votre activité.' ),
						),
						array( 'champs' => array( 'titre' => self::c( 'texte', 'Titre', 'Étape' ), 'texte' => self::c( 'zone', 'Texte', '' ) ) )
					),
				),
			),
			'valeurs'     => array(
				'nom'    => 'Texte et engagements',
				'icone'  => 'eicon-bullet-list',
				'champs' => self::titre( "Ce qui guide\nnotre travail" ) + array(
					'intro'  => self::c( 'zone', 'Introduction', '' ),
					'points' => self::c(
						'liste',
						'Engagements',
						array(
							array( 'titre' => 'L’écoute', 'texte' => 'Chaque mission commence par la compréhension de vos enjeux, de vos publics et de vos contraintes.' ),
							array( 'titre' => 'L’exigence', 'texte' => 'Nous livrons un travail soigné, dans les délais, et nous nous tenons à nos engagements.' ),
							array( 'titre' => 'Le résultat', 'texte' => 'Nos recommandations sont guidées par vos objectifs et mesurées par des indicateurs concrets.' ),
						),
						array( 'champs' => array( 'titre' => self::c( 'texte', 'Titre', '' ), 'texte' => self::c( 'zone', 'Texte', '' ) ) )
					),
				),
			),
			'temoignages' => array(
				'nom'    => 'Témoignages',
				'icone'  => 'eicon-testimonial',
				'champs' => self::titre( "Ce que disent\nnos clients" ) + array(
					'nombre' => self::c( 'nombre', 'Nombre', 4 ),
				),
			),
			'equipe'      => array(
				'nom'    => 'Équipe',
				'icone'  => 'eicon-person',
				'champs' => self::titre( "Les personnes\nderrière | vos projets" ) + array(
					'intro'  => self::c( 'zone', 'Introduction', '' ),
					'bios'   => self::c( 'oui', 'Afficher les présentations', 'yes' ),
				),
			),
			'journal'     => array(
				'nom'    => 'Derniers articles',
				'icone'  => 'eicon-post-list',
				'champs' => self::titre( "À lire\nsur le blog" ) + array(
					'mise'   => self::c( 'choix', 'Présentation', 'liste', array( 'choix' => array( 'liste' => 'Liste', 'une' => 'Un seul article à la une' ) ) ),
					'nombre' => self::c( 'nombre', 'Nombre', 3 ),
					'bouton' => self::c( 'texte', 'Bouton', 'Tous les articles' ),
					'lien'   => self::c( 'lien', 'Lien du bouton', '/blog/' ),
				),
			),
			'appel'       => array(
				'nom'    => 'Appel à projet',
				'icone'  => 'eicon-call-to-action',
				'champs' => array(
					'titre'    => self::c( 'enseigne', 'Titre', '', array( 'aide' => 'Laissez vide pour reprendre le texte de Nasir 360 > Réglages.' ) ),
					'texte'    => self::c( 'zone', 'Texte', '' ),
					'bouton'   => self::c( 'texte', 'Bouton', '' ),
					'lien'     => self::c( 'lien', 'Lien du bouton', '/contact/' ),
					'whatsapp' => self::c( 'texte', 'Message WhatsApp proposé', 'Bonjour, je souhaite vous parler d’un projet.' ),
				),
			),
			'contact'     => array(
				'nom'    => 'Formulaire de devis',
				'icone'  => 'eicon-form-horizontal',
				'champs' => array(
					'sous_titre' => self::c( 'texte', 'Titre du formulaire', 'Votre demande' ),
					'donnees'    => self::c( 'lien', 'Page sur les données personnelles', '/mentions-legales/#donnees-personnelles' ),
					'bouton'     => self::c( 'texte', 'Bouton d’envoi', 'Envoyer ma demande' ),
					'coordonnees' => self::c( 'oui', 'Afficher les coordonnées', 'yes' ),
				),
			),
			'prestations' => array(
				'nom'    => 'Prestations du service',
				'icone'  => 'eicon-checkbox',
				'champs' => array(
					'service'   => self::c( 'contenu', 'Service', '', array( 'contenu' => 'nc_service', 'aide' => 'Laissez vide sur une page de service : elle est reconnue toute seule.' ) ),
					'bouton'    => self::c( 'texte', 'Bouton', 'Demander un devis' ),
				),
			),
			'voisins'     => array(
				'nom'    => 'Autres services',
				'icone'  => 'eicon-navigation-horizontal',
				'champs' => self::titre( "Continuez\nle tour" ),
			),
			'ecrans'      => array(
				'nom'    => 'Écrans d’application',
				'icone'  => 'eicon-slider-device',
				'champs' => self::titre( "Comment\nça marche" ) + array(
					'intro'  => self::c( 'zone', 'Introduction', '' ),
					'fond'   => self::c( 'couleur', 'Couleur de fond', '#EDF0FA' ),
					'ecrans' => self::c(
						'liste',
						'Écrans',
						array(),
						array(
							'champs' => array(
								'titre'  => self::c( 'texte', 'Titre', '' ),
								'texte'  => self::c( 'zone', 'Texte', '', array( 'aide' => 'Sous un écran en grand, une ligne par point : « Titre | texte ».' ) ),
								'image'  => self::c( 'image', 'Capture' ),
								'petite' => self::c( 'image', 'Capture pour téléphone', '', array( 'aide' => 'Facultatif : remplace une capture d’ordinateur trop petite à lire sur un téléphone.' ) ),
								'format' => self::c( 'choix', 'Appareil', 'tel', array( 'choix' => array( 'tel' => 'Téléphone', 'ordi' => 'Ordinateur', 'large' => 'Ordinateur, en grand' ) ) ),
							),
						)
					),
				),
			),
			'comptoir'    => array(
				'nom'    => 'Simulateur de commande',
				'icone'  => 'eicon-click',
				'champs' => self::titre( "Faites avancer\nune commande" ) + array(
					'intro' => self::c( 'zone', 'Introduction', 'Vous êtes au comptoir. Appuyez sur le bouton du ticket et regardez le téléphone du client.' ),
					'table' => self::c( 'texte', 'Table', 'Table 5' ),
					'plats' => self::c(
						'liste',
						'Plats commandés',
						array(
							array( 'nombre' => '2', 'plat' => 'Yassa poulet', 'precision' => 'Sans piment' ),
							array( 'nombre' => '1', 'plat' => 'Dibi agneau', 'precision' => '' ),
						),
						array(
							'champs' => array(
								'plat'      => self::c( 'texte', 'Plat', '' ),
								'nombre'    => self::c( 'texte', 'Quantité', '1' ),
								'precision' => self::c( 'texte', 'Précision du client', '' ),
							),
						)
					),
					'total' => self::c( 'texte', 'Total', '10 500 FCFA' ),
				),
			),
			'tarifs-tete' => array(
				'nom'    => 'Tarifs : en-tête',
				'icone'  => 'eicon-price-table',
				'champs' => self::titre( "Nos tarifs\nen clair", '0.75' ) + array(
					'intro' => self::c( 'zone', 'Introduction', 'Chaque prestation affiche son prix de départ, en FCFA. Cochez ce qu’il vous faut : le total se calcule, puis le devis confirme les quantités, les formats et les délais.' ),
					'fil'   => self::c( 'oui', 'Afficher le fil d’Ariane', 'yes' ),
				),
			),
			'tarifs'      => array(
				'nom'    => 'Tarifs : la grille',
				'icone'  => 'eicon-price-list',
				'champs' => array(
					'rubrique' => self::c( 'choix', 'Rubrique', '', array( 'choix' => array( '' => 'Toute la grille' ) + N360_Tarifs::rubriques(), 'aide' => 'Les prix et les textes se modifient dans Nasir 360 > Tarifs.' ) ),
					'bouton'   => self::c( 'texte', 'Bouton de l’estimation', 'Recevoir mon devis' ),
				),
			),
			'faq'         => array(
				'nom'    => 'Questions fréquentes',
				'icone'  => 'eicon-help-o',
				'champs' => self::titre( "Vos questions,\nnos réponses" ) + array(
					'questions' => self::c(
						'liste',
						'Questions',
						array(),
						array( 'champs' => array( 'question' => self::c( 'texte', 'Question', '' ), 'reponse' => self::c( 'zone', 'Réponse', '' ) ) )
					),
				),
			),
			'qr'          => array(
				'nom'    => 'QR code',
				'icone'  => 'eicon-barcode',
				'champs' => array(
					'lien'  => self::c( 'lien', 'Adresse ouverte', '/' ),
					'titre' => self::c( 'texte', 'Titre', 'Table 5' ),
					'texte' => self::c( 'texte', 'Texte', 'Scannez pour commander' ),
				),
			),
		);

		/**
		 * Permet d'ajouter ou de modifier des sections depuis un thème ou une autre extension.
		 */
		$s = apply_filters( 'n360_sections', $s );
		return $s;
	}

	/**
	 * Valeurs par défaut d'une section.
	 *
	 * @param string $nom Section.
	 * @return array
	 */
	public static function defauts( $nom ) {
		$toutes = self::toutes();
		$sortie = array();
		if ( isset( $toutes[ $nom ] ) ) {
			foreach ( $toutes[ $nom ]['champs'] as $cle => $c ) {
				$sortie[ $cle ] = $c['defaut'];
			}
		}
		return $sortie;
	}

	/**
	 * Affiche une section.
	 *
	 * @param string $nom      Section.
	 * @param array  $reglages Valeurs.
	 * @return string
	 */
	public static function rendre( $nom, $reglages = array() ) {
		$toutes = self::toutes();
		if ( ! isset( $toutes[ $nom ] ) ) {
			return '';
		}
		wp_enqueue_style( 'n360-sections' );
		wp_enqueue_script( 'n360-sections' );

		$a = array_merge( self::defauts( $nom ), array_intersect_key( (array) $reglages, $toutes[ $nom ]['champs'] ) );
		foreach ( array( '_element_id', 'ancre' ) as $cle ) {
			if ( ! empty( $reglages[ $cle ] ) ) {
				$a['ancre'] = sanitize_title( $reglages[ $cle ] );
			}
		}

		// Un thème peut remplacer une section avec un fichier du même nom dans son dossier « nasir-360 ».
		$fichier = locate_template( 'nasir-360/' . $nom . '.php' );
		if ( ! $fichier ) {
			$fichier = N360_CHEMIN . 'sections/' . $nom . '.php';
		}
		if ( ! is_readable( $fichier ) ) {
			return '';
		}
		ob_start();
		( static function ( $a, $fichier ) {
			include $fichier;
		} )( $a, $fichier );
		return n360_typo( ob_get_clean() );
	}

	/**
	 * Code court : [n360 section="tour" titre="…"].
	 *
	 * @param array $attributs Attributs saisis.
	 * @return string
	 */
	public static function code_court( $attributs ) {
		$attributs = (array) $attributs;
		$nom       = isset( $attributs['section'] ) ? sanitize_key( $attributs['section'] ) : '';
		unset( $attributs['section'] );
		if ( isset( $attributs['titre'] ) ) {
			$attributs['titre'] = str_replace( array( ' / ', '\n' ), "\n", $attributs['titre'] );
		}
		return self::rendre( $nom, array_map( 'wp_kses_post', $attributs ) );
	}

	/**
	 * Vrai si un interrupteur est activé (Elementor écrit « yes »).
	 *
	 * @param mixed $valeur Valeur.
	 * @return bool
	 */
	public static function oui( $valeur ) {
		return in_array( $valeur, array( 'yes', '1', 1, true, 'oui' ), true );
	}

	/**
	 * Contenu désigné par un champ : son numéro, ou « #type/adresse » dans les valeurs d'origine.
	 *
	 * @param mixed $valeur Valeur.
	 * @return WP_Post|null
	 */
	public static function contenu( $valeur ) {
		if ( is_string( $valeur ) && '' !== $valeur && '#' === $valeur[0] && strpos( $valeur, '/' ) ) {
			list( $type, $slug ) = explode( '/', substr( $valeur, 1 ), 2 );
			$p                   = get_page_by_path( $slug, OBJECT, $type );
		} else {
			$p = absint( $valeur ) ? get_post( absint( $valeur ) ) : null;
		}
		return $p instanceof WP_Post && 'publish' === $p->post_status ? $p : null;
	}

	/**
	 * Un lien vers la page d'un film : ses attributs pour la visionneuse, sinon une chaîne vide.
	 *
	 * @param array|string $lien Champ « URL » d'Elementor ou adresse.
	 * @return string
	 */
	public static function film_lie( $lien ) {
		$chemin = (string) wp_parse_url( n360_url( is_array( $lien ) ? ( isset( $lien['url'] ) ? $lien['url'] : '' ) : $lien ), PHP_URL_PATH );
		if ( ! preg_match( '~/films/([a-z0-9-]+)/?$~', $chemin, $m ) ) {
			return '';
		}
		$p = get_page_by_path( $m[1], OBJECT, 'n360_film' );
		return $p && 'publish' === $p->post_status ? N360_Medias::donnees_film( $p->ID ) : '';
	}

	/**
	 * Identifiant d'un média, à partir d'un champ Elementor ou d'un nombre.
	 *
	 * @param mixed $valeur Valeur.
	 * @return int
	 */
	public static function media_id( $valeur ) {
		if ( is_string( $valeur ) && '' !== $valeur && '@' === $valeur[0] ) {
			return self::media_fourni( substr( $valeur, 1 ) ); // Valeur d'origine d'une section.
		}
		return is_array( $valeur ) ? (int) ( isset( $valeur['id'] ) ? $valeur['id'] : 0 ) : (int) $valeur;
	}

	/**
	 * Média livré avec l'extension, retrouvé dans la médiathèque par son nom de fichier.
	 *
	 * @param string $nom Fichier.
	 * @return int
	 */
	private static function media_fourni( $nom ) {
		static $memo = array();
		if ( ! isset( $memo[ $nom ] ) ) {
			$t            = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_n360_source', 'meta_value' => $nom ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- Rare : seulement pour une section ajoutée sans réglage.
			$memo[ $nom ] = $t ? (int) $t[0] : 0;
		}
		return $memo[ $nom ];
	}

	/**
	 * Adresse d'un média.
	 *
	 * @param mixed  $valeur Valeur.
	 * @param string $taille Taille d'image.
	 * @return string
	 */
	public static function media_url( $valeur, $taille = 'full' ) {
		$id = self::media_id( $valeur );
		if ( $id ) {
			$url = wp_attachment_is_image( $id ) ? wp_get_attachment_image_url( $id, $taille ) : wp_get_attachment_url( $id );
			if ( $url ) {
				return $url;
			}
		}
		if ( is_array( $valeur ) ) {
			return ! empty( $valeur['url'] ) ? $valeur['url'] : '';
		}
		return is_string( $valeur ) && '' !== $valeur && ! is_numeric( $valeur ) && '@' !== $valeur[0] ? n360_url( $valeur ) : '';
	}

	/**
	 * Image complète, avec ses tailles et son texte alternatif.
	 *
	 * @param mixed  $valeur Valeur.
	 * @param string $taille Taille.
	 * @param array  $attr   Attributs.
	 * @return string
	 */
	public static function image( $valeur, $taille = 'large', $attr = array() ) {
		$id = self::media_id( $valeur );
		if ( $id ) {
			return wp_get_attachment_image( $id, $taille, false, $attr );
		}
		$url = self::media_url( $valeur );
		if ( ! $url ) {
			return '';
		}
		$html = '<img src="' . esc_url( $url ) . '" loading="lazy" decoding="async"';
		foreach ( array_merge( array( 'alt' => '' ), $attr ) as $cle => $v ) {
			$html .= ' ' . esc_attr( $cle ) . '="' . esc_attr( $v ) . '"';
		}
		return $html . '>';
	}

	/**
	 * Boucle vidéo muette, chargée seulement quand elle approche de l'écran.
	 *
	 * @param mixed  $video   Vidéo.
	 * @param mixed  $affiche Image d'attente.
	 * @param string $classe  Classe.
	 * @return string
	 */
	public static function boucle( $video, $affiche = '', $classe = '' ) {
		$url  = self::media_url( $video );
		$aff  = self::media_url( $affiche, 'large' );
		if ( ! $url ) {
			return $aff ? '<img class="' . esc_attr( $classe ) . '" src="' . esc_url( $aff ) . '" alt="" loading="lazy" decoding="async">' : '';
		}
		return '<video' . ( $classe ? ' class="' . esc_attr( $classe ) . '"' : '' ) . ' data-boucle data-src="' . esc_url( $url ) . '"' . ( $aff ? ' poster="' . esc_url( $aff ) . '"' : '' ) . ' muted loop playsinline preload="none" aria-hidden="true"></video>';
	}

	/**
	 * Attributs pour modifier un texte directement dans la page (éditeur Elementor).
	 *
	 * @param string $champ Champ.
	 * @param string $mode  none, basic ou advanced.
	 * @return string
	 */
	public static function modifiable( $champ, $mode = 'none' ) {
		if ( ! n360_dans_editeur() ) {
			return '';
		}
		return ' class="elementor-inline-editing" data-elementor-setting-key="' . esc_attr( $champ ) . '" data-elementor-inline-editing-toolbar="' . esc_attr( $mode ) . '"';
	}
}
