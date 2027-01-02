<?php
/**
 * Paquets de films : les films complets arrivent dans de petites extensions à part,
 * pour que chaque ZIP passe sur un hébergement mutualisé. Cette classe les copie dans
 * la médiathèque, les relie à leur fiche, puis propose de supprimer les paquets.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Paquets {

	const FAITS = 'n360_films_faits';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'verifier' ), 30 );
		add_action( 'admin_notices', array( __CLASS__, 'avis' ) );
		add_action( 'admin_post_n360_paquets', array( __CLASS__, 'retirer' ) );
	}

	/**
	 * Paquets actifs : identifiant => [ dossier, fichier, films ].
	 *
	 * @return array[]
	 */
	public static function actifs() {
		$p = apply_filters( 'n360_paquets_films', array() );
		return is_array( $p ) ? $p : array();
	}

	/**
	 * Films fournis par les paquets actifs : fichier => [ chemin, fiche, champ, titre, seulement s'il manque ].
	 *
	 * @return array[]
	 */
	public static function films() {
		$films = array();
		foreach ( self::actifs() as $p ) {
			foreach ( $p['films'] as $nom => $f ) {
				$films[ $nom ] = array( trailingslashit( $p['dossier'] ) . $nom, $f[0], $f[1], $f[2], ! empty( $f[3] ) );
			}
		}
		return $films;
	}

	/**
	 * Films qui attendent encore leur copie.
	 *
	 * @return string[]
	 */
	public static function restants() {
		return array_values( array_diff( array_keys( self::films() ), (array) get_option( self::FAITS, array() ) ) );
	}

	/**
	 * Copie un film et le relie à sa fiche.
	 *
	 * @param string $nom Fichier.
	 * @return bool
	 */
	public static function ajouter( $nom ) {
		$films = self::films();
		if ( ! isset( $films[ $nom ] ) ) {
			return false;
		}
		list( $chemin, $slug, $champ, $titre, $si_absent ) = $films[ $nom ];
		$fiche = get_page_by_path( $slug, OBJECT, 'n360_film' );
		if ( ! $fiche ) {
			return false; // Le contenu n'est pas encore installé.
		}
		if ( ! $si_absent || ! n360_champ( $fiche->ID, $champ ) ) {
			$id = N360_Installateur::media( $nom, $chemin, array( $titre, '' ) );
			if ( ! $id ) {
				return false;
			}
			update_post_meta( $fiche->ID, '_n360_' . sanitize_key( $champ ), $id );
		}
		update_option( self::FAITS, array_values( array_unique( array_merge( (array) get_option( self::FAITS, array() ), array( $nom ) ) ) ), false );
		return true;
	}

	/**
	 * À l'ouverture de l'administration, copie ce qui manque, dans la limite de quelques secondes.
	 */
	public static function verifier() {
		if ( wp_doing_ajax() || ! current_user_can( 'upload_files' ) || ! get_option( 'n360_installe' ) ) {
			return;
		}
		$debut = microtime( true );
		foreach ( self::restants() as $nom ) {
			try {
				self::ajouter( $nom );
			} catch ( \Throwable $e ) {
				set_transient( 'n360_paquets_souci', $e->getMessage(), HOUR_IN_SECONDS );
				return;
			}
			if ( microtime( true ) - $debut > 6 ) {
				return; // La suite à la prochaine page.
			}
		}
		delete_transient( 'n360_paquets_souci' );
	}

	/**
	 * Où en sont les films.
	 */
	public static function avis() {
		$ecran = get_current_screen();
		if ( $ecran && 'plugins' === $ecran->id && isset( $_GET['n360'] ) && 'films-ranges' === $_GET['n360'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Affichage seul.
			echo '<div class="notice notice-success is-dismissible"><p><strong>Films :</strong> les paquets sont retirés. Les vidéos restent dans la médiathèque.</p></div>';
		}
		$total = count( self::films() );
		if ( ! $total || ! $ecran || ! current_user_can( 'activate_plugins' ) || ( 'plugins' !== $ecran->id && false === strpos( $ecran->id, 'nasir-360' ) ) ) {
			return;
		}
		$reste = count( self::restants() );
		$souci = (string) get_transient( 'n360_paquets_souci' );
		if ( $souci ) {
			echo '<div class="notice notice-error"><p><strong>Films :</strong> la copie s’est arrêtée. ' . esc_html( $souci ) . '</p></div>';
		} elseif ( ! get_option( 'n360_installe' ) ) {
			echo '<div class="notice notice-info"><p><strong>Films :</strong> ' . esc_html( $total ) . ' films sont prêts. Lancez <a href="' . esc_url( admin_url( 'admin.php?page=nasir-360-installer' ) ) . '">Installer le contenu</a> : ils prendront leur place tout seuls.</p></div>';
		} elseif ( $reste ) {
			echo '<div class="notice notice-info"><p><strong>Films :</strong> ' . esc_html( $total - $reste ) . ' sur ' . esc_html( $total ) . ' copiés dans la médiathèque. Rechargez cette page pour copier la suite.</p></div>';
		} else {
			echo '<div class="notice notice-success"><p><strong>Films :</strong> les ' . esc_html( $total ) . ' films sont dans la médiathèque. Les paquets ne servent plus. <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=n360_paquets' ), 'n360_paquets' ) ) . '">Supprimer les paquets</a></p></div>';
		}
	}

	/**
	 * Désactive puis supprime les paquets dont tous les films sont copiés.
	 */
	public static function retirer() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( 'Action réservée aux administrateurs.' );
		}
		check_admin_referer( 'n360_paquets' );
		$retour = admin_url( 'plugins.php' );
		if ( ! self::restants() ) {
			$fichiers = array();
			foreach ( self::actifs() as $p ) {
				$fichiers[] = plugin_basename( $p['fichier'] );
			}
			if ( $fichiers ) {
				$retour = add_query_arg( 'n360', 'films-ranges', $retour );
				deactivate_plugins( $fichiers );
				if ( current_user_can( 'delete_plugins' ) && 'direct' === get_filesystem_method() ) {
					delete_plugins( $fichiers );
				}
			}
		}
		wp_safe_redirect( $retour );
		exit;
	}
}
