<?php
/**
 * Contrôle du référencement : les dix points à vérifier sur chaque page.
 * Les pages sont lues comme un visiteur, sans exécuter leur JavaScript.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Controle {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 13 );
	}

	public static function menu() {
		add_submenu_page( 'nasir-360', 'Contrôle SEO', 'Contrôle SEO', 'edit_pages', 'nasir-360-controle', array( __CLASS__, 'page' ) );
	}

	/**
	 * Adresses publiques du site.
	 *
	 * @return array[]
	 */
	private static function adresses() {
		$liste = array();
		foreach ( get_posts( array( 'post_type' => array_merge( array( 'page', 'post' ), N360_Types::PUBLICS ), 'post_status' => 'publish', 'numberposts' => 300, 'orderby' => 'type menu_order' ) ) as $p ) {
			if ( n360_champ( $p->ID, 'seo_cacher' ) || $p->post_password ) {
				continue;
			}
			$liste[] = array( 'url' => get_permalink( $p ), 'nom' => $p->post_title, 'modifier' => (string) get_edit_post_link( $p, 'raw' ) );
		}
		return $liste;
	}

	/**
	 * Fichiers posés à la main à la racine, qui passeraient avant ceux du site.
	 *
	 * @return string[]
	 */
	public static function fichiers_genants() {
		$t = array();
		foreach ( array( 'robots.txt', 'sitemap.xml', 'sitemap_index.xml', 'llms.txt' ) as $f ) {
			if ( file_exists( ABSPATH . $f ) ) {
				$t[] = $f;
			}
		}
		return $t;
	}

	public static function page() {
		wp_enqueue_script( 'n360-controle', N360_URL . 'assets/js/controle.js', array(), N360_Sections::version( 'assets/js/controle.js' ), true );
		$autre = N360_Seo::externe();
		wp_localize_script(
			'n360-controle',
			'n360Controle',
			array(
				'pages'   => self::adresses(),
				'accueil' => home_url( '/' ),
				'plan'    => home_url( 'Yoast SEO' === $autre ? '/sitemap_index.xml' : '/sitemap.xml' ),
				'robots'  => home_url( '/robots.txt' ),
				'ancien'  => home_url( '/services/' ),
				'visible' => (bool) get_option( 'blog_public' ),
				'test'    => N360_Domaine::est_test(),
				'https'   => 0 === strpos( home_url(), 'https:' ),
				'genants' => self::fichiers_genants(),
			)
		);
		?>
		<div class="wrap n360-admin">
			<h1>Contrôle du référencement</h1>
			<p>Dix points, vérifiés sur chaque page publique, telle que Google la reçoit.<?php echo $autre ? ' Les balises sont écrites par ' . esc_html( $autre ) . '.' : ''; ?></p>
			<p><button type="button" class="button button-primary button-hero" data-controler>Lancer le contrôle</button></p>
			<p role="status" data-etat></p>
			<div class="n360-controle" data-resultats></div>
		</div>
		<?php
	}
}
