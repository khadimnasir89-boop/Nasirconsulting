<?php
/**
 * Compatibilité Elementor et Elementor Pro. Sans Elementor, rien ne change.
 */

defined( 'ABSPATH' ) || exit;

/** Cette page est-elle composée avec Elementor, ou ouverte dans son éditeur ? */
function nrt_is_builder( $post_id ) {
	if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	if ( isset( $_GET['elementor-preview'] ) && (int) $_GET['elementor-preview'] === (int) $post_id ) { // phpcs:ignore WordPress.Security.NonceVerification
		return true;
	}
	$document = \Elementor\Plugin::$instance->documents->get( $post_id );
	return $document && $document->is_built_with_elementor();
}

/** Avec Elementor Pro, l'en-tête et le pied de page peuvent être remplacés. */
add_action( 'elementor/theme/register_locations', 'nrt_elementor_locations' );
function nrt_elementor_locations( $manager ) {
	$manager->register_all_core_location();
}

/** Affiche l'emplacement Elementor Pro s'il est défini. */
function nrt_elementor_location( $location ) {
	return function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( $location );
}
