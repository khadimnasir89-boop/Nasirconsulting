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
	const DEPUIS = array( '1.1.0' );

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'appliquer' ), 8 );
	}

	/**
	 * Une seule fois, à la première page d'administration ouverte par un administrateur.
	 */
	public static function appliquer() {
		if ( wp_doing_ajax() || ! in_array( (string) get_option( 'n360_contenu' ), self::DEPUIS, true ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// Noté d'abord : si une page résiste, l'administration ne tourne pas en rond.
		update_option( 'n360_contenu', N360_VERSION );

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
	 * @param array $quoi  Composant => champ => [ valeur livrée, nouvelle valeur ].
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
					if ( isset( $e['settings'][ $champ ] ) && self::pareil( $e['settings'][ $champ ], $v[0] ) ) {
						$liste[ $i ]['settings'][ $champ ] = $v[1];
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
