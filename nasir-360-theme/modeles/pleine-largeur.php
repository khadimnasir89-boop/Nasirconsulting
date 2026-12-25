<?php
/**
 * Template Name: Pleine largeur, sans titre
 * Template Post Type: page, post, nc_service, n360_solution, nc_project, n360_film
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	the_content();
endwhile;
get_footer();
