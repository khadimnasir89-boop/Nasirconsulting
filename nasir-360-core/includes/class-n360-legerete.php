<?php
/**
 * Pages plus légères : les scripts d'Elementor et d'Essential Addons sont retirés
 * des pages qui n'en utilisent aucun composant. Rien n'est supprimé du serveur.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Legerete {

	/** Widgets d'Elementor qui s'affichent sans JavaScript. */
	const SIMPLES = array( 'text-editor', 'heading', 'button', 'spacer', 'divider', 'icon', 'icon-list', 'icon-box', 'image-box', 'star-rating', 'google_maps', 'html', 'shortcode', 'menu-anchor' );

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'retirer' ), 9999 );
		// Elementor demande ses scripts tard, juste avant l'impression du pied de page.
		add_action( 'wp_footer', array( __CLASS__, 'retirer' ), 19 );
		add_filter( 'wp_speculation_rules_configuration', array( __CLASS__, 'avance' ) );
	}

	/**
	 * La page suivante est demandée dès que le doigt ou la souris s'approche du lien : 25 Ko, presque rien.
	 *
	 * @param array|null $c Réglage de WordPress, vide pour une personne connectée.
	 * @return array|null
	 */
	public static function avance( $c ) {
		return is_array( $c ) ? array( 'mode' => 'prefetch', 'eagerness' => 'moderate' ) : $c;
	}

	/**
	 * Ce dont la page a besoin : [ Elementor, Essential Addons ].
	 *
	 * @param int $id Contenu.
	 * @return bool[]
	 */
	public static function besoins( $id ) {
		static $memo = array();
		if ( ! isset( $memo[ $id ] ) ) {
			$b       = array( false, false );
			$donnees = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
			if ( is_array( $donnees ) ) {
				self::parcourir( $donnees, $b );
			}
			$memo[ $id ] = $b;
		}
		return $memo[ $id ];
	}

	/**
	 * Cherche un composant ou un effet qui a besoin de JavaScript.
	 *
	 * @param array $liste Éléments.
	 * @param array $b     Besoins trouvés.
	 */
	private static function parcourir( $liste, &$b ) {
		foreach ( $liste as $e ) {
			if ( ! is_array( $e ) ) {
				continue;
			}
			$r    = isset( $e['settings'] ) && is_array( $e['settings'] ) ? $e['settings'] : array();
			$type = isset( $e['widgetType'] ) ? (string) $e['widgetType'] : '';
			if ( 0 === strpos( $type, 'eael-' ) ) {
				$b = array( true, true );
			} elseif ( 'image' === $type ) {
				$b[0] = $b[0] || ( isset( $r['link_to'] ) && 'file' === $r['link_to'] );
			} elseif ( $type && 0 !== strpos( $type, 'n360-' ) && ! in_array( $type, self::SIMPLES, true ) ) {
				$b[0] = true;
			}
			foreach ( $r as $cle => $v ) {
				if ( '' === $v || array() === $v ) {
					continue;
				}
				if ( 0 === strpos( $cle, 'eael_' ) && 'yes' === $v ) {
					$b = array( true, true );
				} elseif ( preg_match( '/^_?animation(_|$)/', $cle ) && 'none' !== $v ) {
					$b[0] = true;
				} elseif ( preg_match( '/background$/', $cle ) && in_array( $v, array( 'video', 'slideshow' ), true ) ) {
					$b[0] = true;
				}
			}
			if ( ! empty( $e['elements'] ) && is_array( $e['elements'] ) ) {
				self::parcourir( $e['elements'], $b );
			}
		}
	}

	/**
	 * Vrai si la page affichée peut être allégée.
	 *
	 * @return bool
	 */
	private static function possible() {
		if ( is_admin() || ! n360_reglage( 'legerete' ) || defined( 'ELEMENTOR_PRO_VERSION' ) || ! N360_Elementor::actif() ) {
			return false;
		}
		// L'éditeur, son aperçu et la barre d'administration gardent tout.
		return ! is_user_logged_in() && ! \Elementor\Plugin::$instance->preview->is_preview_mode() && ! isset( $_GET['elementor-preview'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Lecture seule.
	}

	/**
	 * jQuery demandé pour rien : aucun script de la page ne s'en sert.
	 */
	private static function sans_jquery() {
		$s = wp_scripts();
		foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $j ) {
			if ( ! empty( $s->registered[ $j ]->extra['before'] ) || ! empty( $s->registered[ $j ]->extra['after'] ) || ! empty( $s->registered[ $j ]->extra['data'] ) ) {
				return;
			}
		}
		$voir = array_diff( $s->queue, array( 'jquery', 'jquery-core', 'jquery-migrate' ) );
		$vus  = array();
		while ( $voir ) {
			$f = array_pop( $voir );
			if ( isset( $vus[ $f ] ) || ! isset( $s->registered[ $f ] ) ) {
				continue;
			}
			$vus[ $f ] = true;
			$deps      = $s->registered[ $f ]->deps;
			if ( array_intersect( $deps, array( 'jquery', 'jquery-core' ) ) ) {
				return;
			}
			$voir = array_merge( $voir, $deps );
		}
		foreach ( array( 'jquery', 'jquery-core', 'jquery-migrate' ) as $j ) {
			wp_dequeue_script( $j );
		}
	}

	/**
	 * Retire les fichiers inutiles à cette page.
	 */
	public static function retirer() {
		if ( ! self::possible() ) {
			return;
		}
		$b = is_singular() || is_front_page() ? self::besoins( (int) get_queried_object_id() ) : array( false, false );
		if ( ! $b[1] ) {
			// Si un autre composant en dépend, WordPress garde quand même le fichier.
			wp_dequeue_script( 'eael-general' );
			wp_dequeue_style( 'eael-general' );
		}
		if ( ! $b[0] ) {
			foreach ( wp_scripts()->queue as $f ) {
				if ( 'elementor-frontend' === $f || 0 === strpos( $f, 'elementor-' ) || in_array( $f, array( 'swiper', 'share-link', 'e-sticky' ), true ) ) {
					wp_dequeue_script( $f );
				}
			}
			foreach ( array( 'elementor-icons', 'elementor-common', 'e-animations', 'swiper' ) as $f ) {
				wp_dequeue_style( $f );
			}
			self::sans_jquery();
		}
	}
}
