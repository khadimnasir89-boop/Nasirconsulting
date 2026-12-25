<?php
/**
 * Mesure d'audience : la balise GA4, si aucune autre extension ne la pose déjà.
 * Les événements (demande de devis, appels, WhatsApp, e-mails) partent de sections.js.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Mesure {

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'balise' ), 8 );
	}

	/**
	 * Identifiant GA4 saisi, s'il a la bonne forme.
	 *
	 * @return string
	 */
	public static function identifiant() {
		$id = strtoupper( trim( n360_reglage( 'ga4' ) ) );
		return preg_match( '/^G-[A-Z0-9]{6,14}$/', $id ) ? $id : '';
	}

	/**
	 * Extension qui pose déjà la balise de Google, ou une chaîne vide.
	 *
	 * @return string
	 */
	public static function deja() {
		if ( defined( 'GOOGLESITEKIT_VERSION' ) ) {
			return 'Site Kit';
		}
		return defined( 'MONSTERINSIGHTS_VERSION' ) ? 'MonsterInsights' : '';
	}

	/**
	 * Écrit la balise, sauf sur le site de test et pour l'équipe connectée.
	 */
	public static function balise() {
		$id = self::identifiant();
		if ( ! $id || self::deja() || N360_Domaine::est_test() || current_user_can( 'edit_posts' ) ) {
			return;
		}
		// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Balise fournie par Google, dans l'ordre qu'elle demande.
		echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr( $id ) . '"></script>' . "\n"
			. '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config","' . esc_js( $id ) . '");</script>' . "\n";
	}
}
