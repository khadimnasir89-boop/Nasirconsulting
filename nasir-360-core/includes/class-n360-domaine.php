<?php
/**
 * Site de test ou site définitif.
 *
 * Tant que le site répond sur une autre adresse que le domaine définitif, il demande à Google
 * de ne pas l'indexer. Le jour du transfert, cette consigne disparaît d'elle-même.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Domaine {

	public static function init() {
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 99 );
		add_filter( 'wpseo_robots', array( __CLASS__, 'robots_texte' ), 99 );
		add_filter( 'wpseo_robots_array', array( __CLASS__, 'robots_tableau' ), 99 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'robots_tableau' ), 99 );
		add_filter( 'robots_txt', array( __CLASS__, 'fichier' ), 99 );
		add_action( 'send_headers', array( __CLASS__, 'entete' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'barre' ), 90 );
	}

	/**
	 * Ramène une adresse à son seul domaine : « https://www.exemple.com/page » devient « exemple.com ».
	 *
	 * @param string $url Adresse ou domaine.
	 * @return string
	 */
	public static function domaine( $url ) {
		$url = trim( strtolower( (string) $url ) );
		if ( '' === $url ) {
			return '';
		}
		$p = wp_parse_url( false === strpos( $url, '//' ) ? 'https://' . $url : $url );
		$h = isset( $p['host'] ) ? preg_replace( '/^www\./', '', $p['host'] ) : '';
		return $h . ( $h && ! empty( $p['port'] ) ? ':' . $p['port'] : '' );
	}

	/**
	 * Domaine de cette installation.
	 *
	 * @return string
	 */
	public static function ici() {
		return self::domaine( home_url() );
	}

	/**
	 * Vrai tant que le site n'est pas sur son domaine définitif.
	 *
	 * @return bool
	 */
	public static function est_test() {
		$definitif = self::domaine( n360_reglage( 'domaine' ) );
		return '' !== $definitif && self::ici() !== $definitif;
	}

	/**
	 * Balise robots de WordPress.
	 *
	 * @param array $r Consignes.
	 * @return array
	 */
	public static function robots( $r ) {
		return self::est_test() ? array( 'noindex' => true, 'nofollow' => true ) : $r;
	}

	/**
	 * Balise robots de Yoast, sous forme de texte.
	 *
	 * @param string $r Consignes.
	 * @return string
	 */
	public static function robots_texte( $r ) {
		return self::est_test() ? 'noindex, nofollow' : $r;
	}

	/**
	 * Balise robots des extensions SEO, sous forme de tableau.
	 *
	 * @param array $r Consignes.
	 * @return array
	 */
	public static function robots_tableau( $r ) {
		return self::est_test() ? array( 'index' => 'noindex', 'follow' => 'nofollow' ) : $r;
	}

	/**
	 * La même consigne dans l'en-tête de réponse, valable aussi pour les plans et les flux.
	 */
	public static function entete() {
		if ( self::est_test() && ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	}

	/**
	 * Le fichier robots.txt n'annonce pas de plan du site pendant les tests.
	 * L'accès reste ouvert : Google doit pouvoir lire la consigne « noindex ».
	 *
	 * @param string $texte Contenu.
	 * @return string
	 */
	public static function fichier( $texte ) {
		return self::est_test() ? trim( preg_replace( '/^Sitemap:.*$/mi', '', $texte ) ) . "\n" : $texte;
	}

	/**
	 * Repère dans la barre d'administration.
	 *
	 * @param WP_Admin_Bar $barre Barre.
	 */
	public static function barre( $barre ) {
		if ( current_user_can( 'manage_options' ) && self::est_test() ) {
			$barre->add_node(
				array(
					'id'    => 'n360-test',
					'title' => 'Site de test, caché à Google',
					'href'  => admin_url( 'admin.php?page=nasir-360-lancement' ),
				)
			);
		}
	}
}
