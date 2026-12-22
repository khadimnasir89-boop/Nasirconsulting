<?php
/**
 * Blog, archives et recherche.
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( ! nrt_elementor_location( 'archive' ) ) {
	get_template_part( 'inc/contenu', 'liste' );
}
get_footer();
