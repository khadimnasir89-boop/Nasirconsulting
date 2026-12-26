<?php
/**
 * Retouches livrées avec une version, appliquées seules après la mise à jour de l'extension.
 *
 * Une page n'est modifiée que là où elle porte encore le texte livré : ce qui a été changé
 * à la main dans Elementor reste tel quel.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Retouches {

	/** Versions du contenu que ces retouches savent mettre à jour. */
	const DEPUIS = array( '1.1.0', '1.2.0', '1.3.0' );

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'appliquer' ), 8 );
	}

	/**
	 * Une seule fois, à la première page d'administration ouverte par un administrateur.
	 */
	public static function appliquer() {
		$depuis = (string) get_option( 'n360_contenu' );
		if ( wp_doing_ajax() || ! in_array( $depuis, self::DEPUIS, true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Noté d'abord : si une page résiste, l'administration ne tourne pas en rond.
		update_option( 'n360_contenu', N360_VERSION );
		if ( '1.1.0' === $depuis ) {
			self::vers_1_2();
		}
		if ( version_compare( $depuis, '1.3.0', '<' ) ) {
			self::vers_1_3();
		}
		self::vers_1_4();
		update_option( 'n360_regles', '' );
	}

	/**
	 * 1.4 : la version légère du film de l'agence, tant que sa vidéo d'origine est en place.
	 */
	private static function vers_1_4() {
		$film  = get_page_by_path( 'nasir-consulting', OBJECT, 'n360_film' );
		$video = $film ? (int) n360_champ( $film->ID, 'video' ) : 0;
		if ( ! $video || n360_champ( $film->ID, 'video_legere' ) || 'film-nasir-consulting.mp4' !== get_post_meta( $video, '_n360_source', true ) ) {
			return;
		}
		try {
			$leger = N360_Installateur::media( 'film-nasir-consulting-telephone.mp4' );
		} catch ( \Throwable $e ) {
			return; // Le film complet reste, il attendra un appui sur téléphone.
		}
		if ( $leger ) {
			update_post_meta( $film->ID, '_n360_video_legere', $leger );
		}
	}

	/**
	 * 1.3 : la page Tarifs, son entrée dans les menus, et les prix dans les textes qui en parlent.
	 */
	private static function vers_1_3() {
		try {
			$page = N360_Installateur::une_page( 'tarifs' );
		} catch ( \Throwable $e ) {
			return; // La page se crée aussi avec « Installer le contenu ».
		}
		$places = array_filter( array_map( 'absint', (array) get_theme_mod( 'nav_menu_locations', array() ) ) );
		foreach ( array( 'n360_principal' => 'solutions', 'n360_pied' => 'equipe' ) as $place => $apres ) {
			$avant = get_page_by_path( $apres );
			if ( ! empty( $places[ $place ] ) ) {
				N360_Installateur::glisser_dans_menu( $places[ $place ], $page, 'Tarifs', $avant ? $avant->ID : 0 );
			}
		}
		foreach ( self::passages() as $p ) {
			self::passage( $p[0], $p[1], $p[2], $p[3] );
		}
	}

	/**
	 * Textes complétés avec la grille : type, adresse, passage livré, passage complété.
	 *
	 * @return array[]
	 */
	public static function passages() {
		$combien = '<h2>Combien coûte la création d’un site internet à Dakar ?</h2>';
		$mensuel = '<h2>Que comprend un devis mensuel de community management ?</h2>';
		return array(
			array( 'nc_service', 'creation-sites-internet', $combien, $combien . "\n" . '<p><strong>Nos tarifs de départ : [n360_prix cle="site-vitrine"] pour un site vitrine, [n360_prix cle="boutique"] pour une boutique en ligne et [n360_prix cle="refonte"] pour une refonte.</strong> La page <a href="/tarifs/#sites-web">Tarifs</a> précise ce que chaque prix comprend.</p>' ),
			array( 'nc_service', 'reseaux-sociaux', $mensuel, $mensuel . "\n" . '<p><strong>Nos formules mensuelles vont de [n360_prix cle="reseaux-essentiel"] à [n360_prix cle="reseaux-premium"].</strong> Comparez <a href="/tarifs/#forfaits">les publications, les Reels et les séances photo</a> prévus dans chacune.</p>' ),
			array( 'post', 'comparer-devis-site-internet-dakar', 'en vous inspirant de ce modèle.</p>', 'en vous inspirant de ce modèle. Pour un premier repère, consultez <a href="/tarifs/#sites-web">nos tarifs de départ</a>.</p>' ),
			array( 'post', 'forfait-community-management-dakar', 'les contenus à produire et le rôle de chacun.</p>', 'les contenus à produire et le rôle de chacun. Nos <a href="/tarifs/#forfaits">formules mensuelles</a> affichent leur prix et leur contenu.</p>' ),
		);
	}

	/**
	 * Complète un passage, là où il est resté tel que livré.
	 *
	 * @param string $type   Type de contenu.
	 * @param string $slug   Adresse.
	 * @param string $ancien Passage livré.
	 * @param string $neuf   Passage complété.
	 */
	private static function passage( $type, $slug, $ancien, $neuf ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( ! $p ) {
			return;
		}
		$base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
		$neuf = $base ? str_replace( 'href="/', 'href="' . $base . '/', $neuf ) : $neuf;
		if ( get_post_meta( $p->ID, '_elementor_data', true ) ) {
			self::page( $p->ID, array( 'text-editor' => array( 'editor' => array( $ancien, $neuf, 'passage' ) ) ) );
		} elseif ( false !== strpos( $p->post_content, $ancien ) ) {
			if ( N360_Secours::date() ) {
				N360_Secours::noter( $p->ID );
			}
			wp_update_post( wp_slash( array( 'ID' => $p->ID, 'post_content' => str_replace( $ancien, $neuf, $p->post_content ) ) ) );
		}
	}

	/**
	 * 1.2 : titre et films de l'accueil, liste complète des partenaires, carton de fin du film de l'agence.
	 */
	private static function vers_1_2() {
		$hero  = N360_Sections::defauts( 'hero' );
		$films = array();
		foreach ( array( 'agrohouse', 'nasir-resto', 'une-table-pour-deux', 'vous-voyez-une-veste', 'reconnue-de-loin', 'la-boutique-reste-ouverte', 'afia-cafe-foire-de-dakar', 'groupe-teranga-oumrah', 'image-institutionnelle' ) as $slug ) {
			$p       = get_page_by_path( $slug, OBJECT, 'n360_film' );
			$films[] = $p ? (string) $p->ID : '';
		}
		self::page(
			(int) get_option( 'page_on_front' ),
			array(
				'n360-hero'  => array(
					'titre' => array( "Agence de | communication\n{nc} 360°\nà Dakar", $hero['titre'] ),
					'intro' => array( 'Nasir Consulting conçoit des stratégies, des marques et des expériences digitales qui font grandir les entreprises et les institutions.', $hero['intro'] ),
				),
				// Les films ajoutés dans Nasir 360 > Films arrivent seuls sur l'accueil, dans l'ordre de cette liste.
				'n360-films' => array(
					'choix' => array( $films, array() ),
				),
			)
		);
		$agence = get_page_by_path( 'agence' );
		self::page( $agence ? $agence->ID : 0, array( 'n360-logos' => array( 'nombre' => array( '13', 60 ) ) ) );
		$realisations = get_page_by_path( 'nos-realisations' );
		self::page( $realisations ? $realisations->ID : 0, array( 'n360-logos' => array( 'nombre' => array( '13', 60 ) ) ) );

		// Le carton de fin du film de l'agence, tant que sa vidéo d'origine est en place.
		$film  = get_page_by_path( 'nasir-consulting', OBJECT, 'n360_film' );
		$video = $film ? (int) n360_champ( $film->ID, 'video' ) : 0;
		if ( $video && ! n360_champ( $film->ID, 'carton' ) && 'film-nasir-consulting.mp4' === get_post_meta( $video, '_n360_source', true ) ) {
			update_post_meta( $film->ID, '_n360_carton', '39' );
		}
	}

	/**
	 * Remplace des réglages dans une page Elementor.
	 *
	 * @param int   $id    Page.
	 * @param array $quoi  Composant => champ => [ valeur livrée, nouvelle valeur ]. Avec « passage » en troisième, seul ce morceau du texte change.
	 * @return int Nombre de réglages remplacés.
	 */
	private static function page( $id, $quoi ) {
		$elements = $id ? json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true ) : null;
		if ( ! is_array( $elements ) ) {
			return 0;
		}
		$n    = 0;
		$aller = function ( $liste ) use ( &$aller, &$n, $quoi ) {
			foreach ( $liste as $i => $e ) {
				$type = isset( $e['widgetType'] ) ? $e['widgetType'] : '';
				foreach ( isset( $quoi[ $type ] ) ? $quoi[ $type ] : array() as $champ => $v ) {
					$la = isset( $e['settings'][ $champ ] ) ? $e['settings'][ $champ ] : null;
					if ( isset( $v[2] ) ? is_string( $la ) && false !== strpos( $la, $v[0] ) : null !== $la && self::pareil( $la, $v[0] ) ) {
						$liste[ $i ]['settings'][ $champ ] = isset( $v[2] ) ? str_replace( $v[0], $v[1], $la ) : $v[1];
						++$n;
					}
				}
				if ( ! empty( $e['elements'] ) ) {
					$liste[ $i ]['elements'] = $aller( $e['elements'] );
				}
			}
			return $liste;
		};
		$elements = $aller( $elements );
		if ( ! $n ) {
			return 0;
		}
		if ( N360_Secours::date() ) {
			N360_Secours::noter( $id );
		}
		if ( post_type_supports( get_post_type( $id ), 'revisions' ) ) {
			wp_save_post_revision( $id ); // La version d'avant reste dans les révisions.
		}
		$doc = N360_Elementor::actif() ? \Elementor\Plugin::$instance->documents->get( $id, false ) : null;
		if ( ! $doc || ! $doc->save( array( 'elements' => $elements, 'settings' => array( 'post_status' => get_post_status( $id ) ) ) ) ) {
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
			delete_post_meta( $id, '_elementor_css' );
			delete_post_meta( $id, '_elementor_element_cache' );
		}
		clean_post_cache( $id );
		return $n;
	}

	/**
	 * Compare deux valeurs sans s'arrêter aux espaces.
	 *
	 * @param mixed $a Valeur en place.
	 * @param mixed $b Valeur livrée.
	 * @return bool
	 */
	private static function pareil( $a, $b ) {
		if ( is_array( $b ) ) {
			return is_array( $a ) && array_map( 'strval', array_values( $a ) ) === array_map( 'strval', $b );
		}
		$net = function ( $t ) {
			return is_scalar( $t ) ? trim( preg_replace( '/[\s\x{00A0}\x{202F}]+/u', ' ', (string) $t ) ) : '';
		};
		return $net( $a ) === $net( $b );
	}
}
