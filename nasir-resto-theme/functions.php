<?php
/**
 * Thème TerangaScan : l'apparence du site.
 *
 * Tout le métier (restaurants, commandes, paiements, textes de l'accueil, widgets
 * Elementor) est dans l'extension TerangaScan Core. Le thème s'affiche sans elle,
 * et le Core fonctionne sans le thème.
 */

defined( 'ABSPATH' ) || exit;

define( 'NRT_VERSION', '1.3.0' );

require_once get_template_directory() . '/inc/aides.php';
require_once get_template_directory() . '/inc/elementor.php';
require_once get_template_directory() . '/inc/admin.php';

add_action( 'after_setup_theme', 'nrt_setup' );
function nrt_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'custom-logo', array( 'height' => 96, 'width' => 320, 'flex-height' => true, 'flex-width' => true ) );
	add_editor_style( 'assets/css/editeur.css' );
	register_nav_menus( array( 'principal' => 'Menu principal', 'pied' => 'Pied de page' ) );
}

/** Zone de widgets facultative, en haut du pied de page : horaires, réseaux sociaux, plan. */
add_action( 'widgets_init', 'nrt_widgets' );
function nrt_widgets() {
	register_sidebar(
		array(
			'id'            => 'nrt-pied',
			'name'          => 'Pied de page',
			'description'   => 'Au-dessus des coordonnées. Rien ne s’affiche si la zone est vide.',
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}

/** Largeur des médias intégrés dans les articles. */
add_action( 'after_setup_theme', 'nrt_content_width', 0 );
function nrt_content_width() {
	$GLOBALS['content_width'] = 720;
}

/** Réponses aux questions du Core : ce que montre l'accueil, les liens de départ et les images d'origine. */
add_filter( 'nresto_home_sections', 'nrt_home_is_default' );
add_filter( 'nresto_default_menu', 'nrt_default_links' );
add_filter( 'nresto_default_image', 'nrt_default_image', 10, 3 );
function nrt_default_image( $url, $section, $field ) {
	$all = array(
		'accueil'     => array( 'image' => 'table.webp', 'screen' => 'client-menu.webp' ),
		'client'      => array( 'screen_1' => 'client-plats.webp', 'screen_2' => 'client-fiche.webp', 'screen_3' => 'client-suivi.webp', 'screen_4' => 'client-paiement.webp' ),
		'gerant'      => array( 'image' => 'gerant-commandes.webp' ),
		'cuisine'     => array( 'image' => 'gerant-cuisine.webp' ),
		'carte'       => array( 'image' => 'gerant-menu.webp' ),
		'tables'      => array( 'image' => 'cartes.webp' ),
		'caisse'      => array( 'image' => 'gerant-caisse.webp' ),
		'coordonnees' => array( 'signature_image' => 'nasir-consulting.png' ),
	);
	return isset( $all[ $section ][ $field ] ) ? get_template_directory_uri() . '/assets/img/' . $all[ $section ][ $field ] : $url;
}

add_action( 'wp_enqueue_scripts', 'nrt_assets' );
function nrt_assets() {
	wp_enqueue_style( 'nrt-style', get_template_directory_uri() . '/style.css', array(), nrt_file_version( 'style.css' ) );
	wp_enqueue_script( 'nrt-theme', get_template_directory_uri() . '/assets/js/theme.js', array(), nrt_file_version( 'assets/js/theme.js' ), true );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}

/** La police est demandée tout de suite : le titre ne change pas de forme après l'affichage. */
add_action( 'wp_head', 'nrt_preload', 2 );

/** Icône de l'onglet, tant qu'aucune n'est choisie dans Identité du site. */
function nrt_icon() {
	if ( has_site_icon() || ! defined( 'NRESTO_URL' ) ) {
		return;
	}
	printf( '<link rel="icon" href="%1$sicone.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="%1$sicone-180.png">' . "\n", esc_url( NRESTO_URL . 'assets/img/' ) );
}
add_action( 'wp_head', 'nrt_icon', 2 );
add_action( 'login_head', 'nrt_icon' );
function nrt_preload() {
	echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/fonts/archivo.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	if ( is_front_page() && nrt_home_is_default() && ! NResto_Site::get( 'accueil', 'image' ) ) {
		echo '<link rel="preload" href="' . esc_url( get_template_directory_uri() . '/assets/img/table.webp' ) . '" as="image">' . "\n";
	}
}

add_filter( 'excerpt_length', 'nrt_excerpt_length' );
function nrt_excerpt_length() {
	return 32;
}

add_filter( 'excerpt_more', 'nrt_excerpt_more' );
function nrt_excerpt_more() {
	return '…';
}
