<?php
/**
 * Page.
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( ! nrt_elementor_location( 'single' ) ) {
	get_template_part( 'inc/contenu', 'page' );
}
get_footer();
