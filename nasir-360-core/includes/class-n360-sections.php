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
				'champs' => self::titre( "Agence de | communication\n{nc} 360°\nà Dakar", '0.75' ) + array(
					'intro'     => self::c( 'zone', 'Introduction', 'Nasir Consulting conçoit des stratégies, des marques et des expériences digitales qui font grandir les entreprises et les institutions.' ),
					'bouton1'   => self::c( 'texte', 'Bouton principal', 'Démarrer un projet' ),
					'lien1'     => self::c( 'lien', 'Lien du bouton principal', '/contact/' ),
					'bouton2'   => self::c( 'texte', 'Second bouton', 'Voir nos réalisations' ),
					'lien2'     => self::c( 'lien', 'Lien du second bouton', '/nos-realisations/' ),
					'film'      => self::c( 'video', 'Film en boucle (MP4, 16:9, sans son)' ),
					'affiche'   => self::c( 'image', 'Image avant le film' ),
					'film_lie'  => self::c( 'contenu', 'Film complet à ouvrir', '', array( 'contenu' => 'n360_film' ) ),
					'legende'   => self::c( 'texte', 'Légende du film', '' ),
					'zoom'      => self::c( 'oui', 'Agrandir le film au défilement', 'yes' ),
				),
			),
			'entete'      => array(
				'nom'    => 'En-tête de page',
				'icone'  => 'eicon-header',
				'champs' => self::titre( 'Titre de | la page', '0.75' ) + array(
					'intro' => self::c( 'zone', 'Introduction', '' ),
					'fil'   => self::c( 'oui', 'Afficher le fil d’Ariane', 'yes' ),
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
					'nombre' => self::c( 'nombre', 'Nombre de logos', 13 ),
					'fin'    => self::c( 'texte', 'Dernière case', 'Et vous ?' ),
					'lien'   => self::c( 'lien', 'Lien de la dernière case', '/contact/' ),
				),
			),
			'tour'        => array(
				'nom'    => 'Services : le tour complet',
				'icone'  => 'eicon-circle-o',
				'champs' => self::titre( "Six métiers,\nun tour complet" ) + array(
					'intro'    => self::c( 'zone', 'Introduction', 'Six pôles d’expertise complémentaires, activés ensemble ou séparément selon vos besoins. Touchez ceux qui vous concernent : votre demande de devis se prépare toute seule.' ),
					'bouton'   => self::c( 'texte', 'Bouton', 'Demander un devis' ),
					'lien'     => self::c( 'lien', 'Page du formulaire', '/contact/' ),
					'details'  => self::c( 'oui', 'Lister les prestations de chaque pôle', '' ),
				),
			),
			'solution'    => array(
				'nom'    => 'Solution à la une',
				'icone'  => 'eicon-device-mobile',
				'champs' => array(
					'titre'      => self::c( 'enseigne', 'Titre', "Nasir\nResto" ),
					'balise'     => self::c( 'choix', 'Niveau du titre', 'h2', array( 'choix' => $balises ) ),
					'accroche'   => self::c( 'texte', 'Accroche', 'La commande à table, en direct' ),
					'texte'      => self::c( 'zone', 'Texte', '' ),
					'points'     => self::c( 'liste', 'Points clés', array(), array( 'champs' => array( 'texte' => self::c( 'texte', 'Point', '' ) ) ) ),
					'mise'       => self::c( 'choix', 'Présentation', 'film', array( 'choix' => array( 'film' => 'Film en fond', 'ecrans' => 'Écrans de l’application' ) ) ),
					'film'       => self::c( 'video', 'Film en boucle' ),
					'affiche'    => self::c( 'image', 'Image avant le film' ),
					'ecran'      => self::c( 'image', 'Écran d’ordinateur' ),
					'telephone'  => self::c( 'image', 'Écran de téléphone' ),
					'fond'       => self::c( 'couleur', 'Couleur de fond', '#10183F' ),
					'accent'     => self::c( 'couleur', 'Couleur d’accent', '#E8453C' ),
					'bouton1'    => self::c( 'texte', 'Bouton principal', 'Découvrir la solution' ),
					'lien1'      => self::c( 'lien', 'Lien du bouton principal', '/solutions/' ),
					'bouton2'    => self::c( 'texte', 'Second bouton', 'Demander une démonstration' ),
					'lien2'      => self::c( 'lien', 'Lien du second bouton', '/contact/' ),
					'qr'         => self::c( 'oui', 'Afficher un QR code à scanner', '' ),
					'qr_lien'    => self::c( 'lien', 'Adresse ouverte par le QR code', '/solutions/nasir-resto/' ),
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
					'intro'  => self::c( 'zone', 'Introduction', 'Des films courts, compréhensibles sans le son, pensés pour WhatsApp, Instagram, TikTok ou l’écran de votre stand.' ),
					'choix'  => self::c( 'contenus', 'Films à montrer', array(), array( 'contenu' => 'n360_film', 'aide' => 'Laissez vide pour les montrer tous, dans l’ordre.' ) ),
					'nombre' => self::c( 'nombre', 'Nombre', 8 ),
					'mise'   => self::c( 'choix', 'Présentation', 'rail', array( 'choix' => array( 'rail' => 'Bande qui défile', 'grille' => 'Grille détaillée' ) ) ),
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
								'texte'  => self::c( 'zone', 'Texte', '' ),
								'image'  => self::c( 'image', 'Capture' ),
								'format' => self::c( 'choix', 'Appareil', 'tel', array( 'choix' => array( 'tel' => 'Téléphone', 'ordi' => 'Ordinateur' ) ) ),
							),
						)
					),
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
	 * Identifiant d'un média, à partir d'un champ Elementor ou d'un nombre.
	 *
	 * @param mixed $valeur Valeur.
	 * @return int
	 */
	public static function media_id( $valeur ) {
		return is_array( $valeur ) ? (int) ( isset( $valeur['id'] ) ? $valeur['id'] : 0 ) : (int) $valeur;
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
		return is_string( $valeur ) && ! is_numeric( $valeur ) ? n360_url( $valeur ) : '';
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
		return '<video class="' . esc_attr( $classe ) . '" data-boucle data-src="' . esc_url( $url ) . '"' . ( $aff ? ' poster="' . esc_url( $aff ) . '"' : '' ) . ' muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"></video>';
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
