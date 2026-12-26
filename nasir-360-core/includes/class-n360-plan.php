<?php
/**
 * Plan du site pour Google (pages, images et films), robots.txt et llms.txt.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Plan {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'regles' ) );
		add_filter( 'query_vars', array( __CLASS__, 'variables' ) );
		add_action( 'template_redirect', array( __CLASS__, 'servir' ), 1 );
		add_filter( 'redirect_canonical', array( __CLASS__, 'sans_barre' ) );
		add_filter( 'robots_txt', array( __CLASS__, 'robots' ), 20, 2 );
		add_filter( 'wp_sitemaps_enabled', array( __CLASS__, 'plan_wordpress' ) );
		add_filter( 'wpseo_sitemap_index', array( __CLASS__, 'index_yoast' ) );
	}

	/**
	 * Adresses des fichiers.
	 */
	public static function regles() {
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?n360_fichier=plan', 'top' );
		add_rewrite_rule( '^sitemap-films\.xml$', 'index.php?n360_fichier=films', 'top' );
		add_rewrite_rule( '^llms\.txt$', 'index.php?n360_fichier=llms', 'top' );
	}

	/**
	 * Variable de requête.
	 *
	 * @param array $v Variables.
	 * @return array
	 */
	public static function variables( $v ) {
		$v[] = 'n360_fichier';
		return $v;
	}

	/**
	 * Pas de barre ajoutée à la fin de ces fichiers.
	 *
	 * @param string $url Adresse.
	 * @return string|false
	 */
	public static function sans_barre( $url ) {
		return get_query_var( 'n360_fichier' ) ? false : $url;
	}

	/**
	 * Un seul plan à la fois : le nôtre remplace celui de WordPress.
	 *
	 * @param bool $actif État.
	 * @return bool
	 */
	public static function plan_wordpress( $actif ) {
		return N360_Seo::externe() ? $actif : false;
	}

	/**
	 * Adresse du plan principal.
	 *
	 * @return string
	 */
	public static function adresse() {
		return N360_Seo::externe() ? home_url( '/sitemap_index.xml' ) : home_url( '/sitemap.xml' );
	}

	/**
	 * Sert le fichier demandé.
	 */
	public static function servir() {
		$f = get_query_var( 'n360_fichier' );
		if ( ! $f ) {
			return;
		}
		if ( 'plan' === $f && N360_Seo::externe() ) {
			wp_safe_redirect( self::adresse(), 301 );
			exit;
		}
		status_header( 200 );
		header( 'X-Robots-Tag: noindex, follow' );
		header( 'Cache-Control: public, max-age=3600' );
		if ( 'llms' === $f ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo self::llms(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fichier texte.
			exit;
		}
		header( 'Content-Type: application/xml; charset=utf-8' );
		echo 'films' === $f ? self::films() : self::plan(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XML échappé à la construction.
		exit;
	}

	/**
	 * Contenus à proposer à Google, sans ceux que l'on cache.
	 *
	 * @return WP_Post[]
	 */
	private static function contenus() {
		$liste = get_posts(
			array(
				'post_type'        => array_merge( array( 'page', 'post' ), N360_Types::PUBLICS ),
				'post_status'      => 'publish',
				'has_password'     => false,
				'numberposts'      => 2000,
				'orderby'          => array( 'post_type' => 'ASC', 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'suppress_filters' => false,
			)
		);
		return array_filter(
			$liste,
			function ( $p ) {
				return ! n360_champ( $p->ID, 'seo_cacher' );
			}
		);
	}

	/**
	 * Images d'un contenu : à la une, puis celles du texte.
	 *
	 * @param WP_Post $p Contenu.
	 * @return string[]
	 */
	private static function images( $p ) {
		$ids = array_filter( array( (int) get_post_thumbnail_id( $p ), (int) n360_champ( $p->ID, 'vue' ) ) );
		$url = array();
		foreach ( array_unique( $ids ) as $id ) {
			$url[] = wp_get_attachment_image_url( $id, 'full' );
		}
		if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)/i', $p->post_content, $m ) ) {
			$url = array_merge( $url, $m[1] );
		}
		return array_slice( array_unique( array_filter( $url ) ), 0, 20 );
	}

	/**
	 * Le plan complet.
	 *
	 * @return string
	 */
	private static function plan() {
		$accueil = (int) get_option( 'page_on_front' );
		$xml     = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
		if ( ! $accueil ) {
			$xml .= '<url><loc>' . esc_url( home_url( '/' ) ) . "</loc></url>\n";
		}
		foreach ( self::contenus() as $p ) {
			$xml .= '<url><loc>' . esc_url( $p->ID === $accueil ? home_url( '/' ) : get_permalink( $p ) ) . '</loc><lastmod>' . esc_html( get_the_modified_date( 'c', $p ) ) . '</lastmod>';
			foreach ( self::images( $p ) as $i ) {
				$xml .= '<image:image><image:loc>' . esc_url( $i ) . '</image:loc></image:image>';
			}
			if ( 'n360_film' === $p->post_type ) {
				$xml .= self::balise_film( $p );
			}
			$xml .= "</url>\n";
		}
		return $xml . '</urlset>';
	}

	/**
	 * Le plan des films seuls, ajouté à celui de Yoast.
	 *
	 * @return string
	 */
	private static function films() {
		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
		foreach ( N360_Types::liste( 'n360_film' ) as $p ) {
			$b = self::balise_film( $p );
			if ( $b ) {
				$xml .= '<url><loc>' . esc_url( get_permalink( $p ) ) . '</loc>' . $b . "</url>\n";
			}
		}
		return $xml . '</urlset>';
	}

	/**
	 * Description d'un film pour le plan.
	 *
	 * @param WP_Post $p Film.
	 * @return string
	 */
	private static function balise_film( $p ) {
		$f       = N360_Medias::film( $p->ID );
		$affiche = $f['affiche'] ? wp_get_attachment_image_url( $f['affiche'], 'large' ) : '';
		if ( ! $affiche || ( ! $f['url'] && ! $f['youtube'] ) ) {
			return '';
		}
		$x = function ( $t ) {
			return htmlspecialchars( wp_strip_all_tags( (string) $t ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
		};
		return '<video:video><video:thumbnail_loc>' . esc_url( $affiche ) . '</video:thumbnail_loc><video:title>' . $x( $p->post_title ) . '</video:title><video:description>' . $x( mb_substr( $p->post_excerpt ? $p->post_excerpt : $p->post_title, 0, 2000 ) ) . '</video:description>'
			. ( $f['youtube'] ? '<video:player_loc>https://www.youtube.com/embed/' . $x( $f['youtube'] ) . '</video:player_loc>' : '<video:content_loc>' . esc_url( $f['url'] ) . '</video:content_loc>' )
			. ( $f['duree'] ? '<video:duration>' . (int) $f['duree'] . '</video:duration>' : '' )
			. '<video:publication_date>' . esc_html( get_the_date( 'c', $p ) ) . '</video:publication_date></video:video>';
	}

	/**
	 * Ajoute les films à l'index de Yoast.
	 *
	 * @param string $xml Index.
	 * @return string
	 */
	public static function index_yoast( $xml ) {
		return $xml . '<sitemap><loc>' . esc_url( home_url( '/sitemap-films.xml' ) ) . '</loc></sitemap>';
	}

	/**
	 * Fichier robots.txt : tout est ouvert, le plan est indiqué.
	 *
	 * @param string $texte  Contenu.
	 * @param bool   $public Site visible.
	 * @return string
	 */
	public static function robots( $texte, $public ) {
		if ( ! $public || N360_Seo::externe() ) {
			return $texte;
		}
		if ( false === strpos( $texte, '/sitemap.xml' ) ) {
			$texte = trim( $texte ) . "\n\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
		}
		return $texte;
	}

	/**
	 * Fichier llms.txt : l'agence résumée pour les assistants IA.
	 *
	 * @return string
	 */
	private static function llms() {
		$l = array( '# ' . n360_reglage( 'nom' ), '', '> ' . n360_reglage( 'description' ), '', 'Adresse : ' . n360_reglage( 'adresse' ) . ', ' . n360_reglage( 'ville' ) . ', ' . n360_reglage( 'pays' ), 'Téléphone et WhatsApp : ' . n360_reglage( 'telephone' ), 'E-mail : ' . n360_reglage( 'email' ) );
		$groupes = array( 'nc_service' => 'Services', 'n360_solution' => 'Solutions développées par l’agence', 'nc_project' => 'Réalisations', 'n360_film' => 'Films', 'post' => 'Articles', 'page' => 'Pages' );
		foreach ( $groupes as $type => $nom ) {
			$lignes = array();
			foreach ( N360_Types::liste( $type, array( 'numberposts' => 40 ) ) as $p ) {
				if ( n360_champ( $p->ID, 'seo_cacher' ) ) {
					continue;
				}
				$d        = n360_champ( $p->ID, 'seo_description' );
				$d        = $d ? $d : $p->post_excerpt;
				$lignes[] = '- [' . N360_Seo::nom( $p ) . '](' . get_permalink( $p ) . ')' . ( $d ? ' : ' . wp_strip_all_tags( $d ) : '' );
			}
			if ( $lignes ) {
				$l = array_merge( $l, array( '', '## ' . $nom, '' ), $lignes );
			}
			if ( 'nc_service' === $type ) {
				$l = array_merge( $l, N360_Tarifs::pour_llms() );
			}
		}
		return html_entity_decode( implode( "\n", $l ), ENT_QUOTES, 'UTF-8' ) . "\n";
	}
}
