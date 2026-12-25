<?php
/**
 * Pages plus légères : ce que WordPress charge sans que le site s'en serve est retiré.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

/**
 * Émojis dessinés par WordPress, lien Windows Live Writer, numéro de version.
 */
function n360t_alleger() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
}
add_action( 'init', 'n360t_alleger' );

/**
 * Les styles de l'éditeur de blocs ne servent qu'aux textes écrits avec lui.
 */
function n360t_styles_blocs() {
	if ( is_admin() || is_singular( 'post' ) || ( is_singular() && ! n360t_construit( get_queried_object_id() ) ) ) {
		return;
	}
	foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' ) as $style ) {
		wp_dequeue_style( $style );
	}
}
add_action( 'wp_enqueue_scripts', 'n360t_styles_blocs', 100 );
