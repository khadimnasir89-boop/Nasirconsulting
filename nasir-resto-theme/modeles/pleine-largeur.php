<?php
/**
 * Template Name: Pleine largeur, sans titre
 * Template Post Type: page
 */

defined( 'ABSPATH' ) || exit;

get_header();
get_template_part( 'inc/contenu', 'page', array( 'title' => false ) );
get_footer();
