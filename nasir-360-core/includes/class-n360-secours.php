<?php
/**
 * Retour arrière : avant de modifier une page ou un réglage, l'installation en garde une copie.
 * Un bouton de la page « Mise en ligne » remet tout comme avant.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Secours {

	const META   = '_n360_avant';
	const OPTION = 'n360_avant';
	const RETIRE = '_n360_retire';

	/** Réglages de WordPress modifiés par l'installation. */
	const REGLAGES = array( 'show_on_front', 'page_on_front', 'page_for_posts', 'blogname', 'blogdescription', 'timezone_string', 'gmt_offset', 'site_icon', 'permalink_structure', 'n360_reglages', 'n360_contenu' );

	/** Champs gardés : les nôtres, ceux d'Elementor et de Yoast, le modèle et l'image à la une. */
	const CHAMPS = '/^(_n360_(?!avant)|_elementor_|_yoast_wpseo_|_wp_page_template$|_thumbnail_id$)/';

	/**
	 * Date de la copie, ou 0.
	 *
	 * @return int
	 */
	public static function date() {
		$o = get_option( self::OPTION );
		return is_array( $o ) && ! empty( $o['date'] ) ? (int) $o['date'] : 0;
	}

	/**
	 * Première copie : les réglages du site. Une copie déjà faite n'est pas remplacée.
	 */
	public static function commencer() {
		if ( self::date() ) {
			return;
		}
		$r = array();
		foreach ( self::REGLAGES as $cle ) {
			$r[ $cle ] = get_option( $cle, null );
		}
		update_option( self::OPTION, array( 'date' => time(), 'reglages' => $r, 'menus' => get_theme_mod( 'nav_menu_locations', array() ), 'theme' => get_stylesheet() ), false );
	}

	/**
	 * Garde l'état d'un contenu avant sa première modification.
	 *
	 * @param int  $id   Contenu.
	 * @param bool $neuf Créé à l'instant : le retour arrière le remettra en brouillon.
	 */
	public static function noter( $id, $neuf = false ) {
		if ( ! $id || ! self::date() || metadata_exists( 'post', $id, self::META ) ) {
			return;
		}
		$p = get_post( $id );
		if ( ! $p ) {
			return;
		}
		$champs = array();
		foreach ( $neuf ? array() : (array) get_post_meta( $id ) as $cle => $v ) {
			if ( preg_match( self::CHAMPS, $cle ) && '_elementor_css' !== $cle ) {
				$champs[ $cle ] = $v[0]; // Valeur brute, telle qu'en base.
			}
		}
		$copie = array(
			'neuf'   => (bool) $neuf,
			'p'      => $neuf ? array() : array( 'post_title' => $p->post_title, 'post_name' => $p->post_name, 'post_content' => $p->post_content, 'post_excerpt' => $p->post_excerpt, 'post_status' => $p->post_status, 'menu_order' => $p->menu_order ),
			'champs' => $champs,
		);
		update_post_meta( $id, self::META, wp_slash( wp_json_encode( $copie, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
	}

	/**
	 * Contenus copiés.
	 *
	 * @return int[]
	 */
	public static function contenus() {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY post_id", self::META ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Remet un contenu dans son état d'avant.
	 *
	 * @param int $id Contenu.
	 */
	public static function remettre( $id ) {
		global $wpdb;
		$c = json_decode( (string) get_post_meta( $id, self::META, true ), true );
		if ( ! is_array( $c ) ) {
			return;
		}
		if ( ! empty( $c['neuf'] ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
			delete_post_meta( $id, self::META );
			update_post_meta( $id, self::RETIRE, 1 );
			return;
		}
		if ( post_type_supports( get_post_type( $id ), 'revisions' ) ) {
			wp_save_post_revision( $id ); // La version remplacée reste dans les révisions.
		}
		foreach ( array_keys( (array) get_post_meta( $id ) ) as $cle ) {
			if ( preg_match( self::CHAMPS, $cle ) && ! isset( $c['champs'][ $cle ] ) ) {
				delete_post_meta( $id, $cle );
			}
		}
		foreach ( $c['champs'] as $cle => $brut ) {
			update_post_meta( $id, $cle, wp_slash( maybe_unserialize( $brut ) ) );
		}
		wp_update_post( wp_slash( array( 'ID' => $id ) + $c['p'] ) );
		// Le nom d'adresse est rétabli même si une révision l'a suffixé.
		$wpdb->update( $wpdb->posts, array( 'post_name' => $c['p']['post_name'] ), array( 'ID' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		clean_post_cache( $id );
		delete_post_meta( $id, self::META );
	}

	/**
	 * Remet en ligne un contenu passé en brouillon par un retour arrière. Un brouillon fait à la main n'est pas touché.
	 *
	 * @param int $id Contenu.
	 */
	public static function reprendre( $id ) {
		if ( ! $id || ! get_post_meta( $id, self::RETIRE, true ) ) {
			return;
		}
		delete_post_meta( $id, self::RETIRE );
		if ( 'draft' === get_post_status( $id ) ) {
			self::noter( $id, true );
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}
	}

	/**
	 * Remet les réglages du site et termine le retour arrière.
	 */
	public static function terminer() {
		$o = get_option( self::OPTION );
		if ( ! is_array( $o ) ) {
			return;
		}
		foreach ( $o['reglages'] as $cle => $v ) {
			if ( null === $v ) {
				delete_option( $cle );
			} else {
				update_option( $cle, $v );
			}
		}
		if ( is_array( $o['menus'] ) ) {
			set_theme_mod( 'nav_menu_locations', $o['menus'] );
		}
		delete_option( self::OPTION );
		update_option( 'n360_regles', '' );
		flush_rewrite_rules( false );
		if ( N360_Elementor::actif() ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}

	/**
	 * Oublie la copie : la nouvelle version est validée.
	 */
	public static function oublier() {
		delete_post_meta_by_key( self::META );
		delete_option( self::OPTION );
	}
}
