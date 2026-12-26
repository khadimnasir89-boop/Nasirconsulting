<?php
/**
 * Thème Nasir 360.
 *
 * Le thème s'occupe de l'apparence. Le contenu et les outils sont dans l'extension Nasir 360 Core.
 * Sans l'extension ou sans Elementor, le site reste lisible.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

define( 'N360T_VERSION', '1.4.0' );

require_once get_template_directory() . '/inc/fonctions.php';
require_once get_template_directory() . '/inc/menu.php';
require_once get_template_directory() . '/inc/legerete.php';

/**
 * Ce que le thème prend en charge.
 */
function n360t_installer() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'width' => 840, 'height' => 150, 'flex-width' => true, 'flex-height' => true ) );
	add_editor_style( array( 'assets/css/police.css', 'assets/css/editeur.css' ) );
	register_nav_menus(
		array(
			'n360_principal' => 'Menu principal',
			'n360_pied'      => 'Pied de page',
		)
	);
}
add_action( 'after_setup_theme', 'n360t_installer' );

/**
 * Largeur de référence des contenus.
 */
function n360t_largeur() {
	$GLOBALS['content_width'] = apply_filters( 'n360t_largeur', 860 ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Variable prévue par WordPress.
}
add_action( 'after_setup_theme', 'n360t_largeur', 0 );

/**
 * D'une page à l'autre : un fondu court, sans écran blanc et sans bloquer le doigt.
 * Écrit dans la page, car le navigateur décide du fondu avant de lire les feuilles de style.
 */
function n360t_fondu() {
	echo "<style>@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}}::view-transition{pointer-events:none}::view-transition-old(root),::view-transition-new(root){animation-duration:.16s}</style>\n";
	// Un fondu interrompu n'est pas une erreur : la page s'affiche simplement.
	echo "<script>['pageswap','pagereveal'].forEach(function(n){addEventListener(n,function(e){var v=e.viewTransition,r=function(){};if(v){v.ready.catch(r);v.finished.catch(r);v.updateCallbackDone.catch(r)}})})</script>\n";
}
add_action( 'wp_head', 'n360t_fondu', 0 );

/**
 * Styles et scripts.
 */
function n360t_assets() {
	$dossier = get_template_directory();
	$adresse = get_template_directory_uri();
	$apres   = array();
	if ( wp_style_is( 'n360-sections', 'registered' ) ) {
		// La police et les couleurs viennent de l'extension, chargées une seule fois.
		wp_enqueue_style( 'n360-sections' );
		wp_enqueue_script( 'n360-sections' );
		$apres[] = 'n360-sections';
	} else {
		wp_enqueue_style( 'n360t-police', $adresse . '/assets/css/police.css', array(), N360T_VERSION );
	}
	wp_enqueue_style( 'n360t', $adresse . '/assets/css/theme.css', $apres, N360T_VERSION . '.' . filemtime( $dossier . '/assets/css/theme.css' ) );
	wp_enqueue_script( 'n360t', $adresse . '/assets/js/theme.js', array(), N360T_VERSION . '.' . filemtime( $dossier . '/assets/js/theme.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'n360t_assets' );

/**
 * Les deux polices sont demandées tout de suite : les enseignes et les textes s'affichent sans changer de forme.
 */
function n360t_police_prioritaire() {
	$base = defined( 'N360_URL' ) ? N360_URL : trailingslashit( get_template_directory_uri() );
	foreach ( array( 'archivo', 'manrope' ) as $police ) {
		echo '<link rel="preload" href="' . esc_url( $base . 'assets/fonts/' . $police . '.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	}
	echo '<meta name="theme-color" content="#ffffff">' . "\n";
}
add_action( 'wp_head', 'n360t_police_prioritaire', 1 );

/**
 * Icône de secours, tant qu'aucune n'est choisie dans l'identité du site.
 */
function n360t_icone() {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/favicon.svg' ) . '" type="image/svg+xml">' . "\n";
	}
}
add_action( 'wp_head', 'n360t_icone', 99 );
add_action( 'login_head', 'n360t_icone', 99 );

/**
 * Reprend les menus créés par l'extension si le thème est activé après elle.
 */
function n360t_reprendre_menus() {
	$menus = get_option( 'n360_menus' );
	if ( is_array( $menus ) ) {
		$places = array_filter( (array) get_theme_mod( 'nav_menu_locations', array() ) );
		set_theme_mod( 'nav_menu_locations', $places + array_filter( array_map( 'absint', $menus ) ) );
	}
	flush_rewrite_rules( false );
}
add_action( 'after_switch_theme', 'n360t_reprendre_menus' );

/**
 * Elementor Pro, s'il est installé un jour, peut remplacer l'en-tête et le pied de page.
 *
 * @param object $gestion Gestionnaire d'emplacements.
 */
function n360t_emplacements( $gestion ) {
	$gestion->register_all_core_location();
}
add_action( 'elementor/theme/register_locations', 'n360t_emplacements' );

/**
 * Rappel si l'extension manque.
 */
function n360t_avis() {
	$ecran = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( defined( 'N360_VERSION' ) || ! current_user_can( 'install_plugins' ) || ( $ecran && ! in_array( $ecran->id, array( 'themes', 'dashboard', 'plugins' ), true ) ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p><strong>Nasir 360 :</strong> installez et activez l’extension <em>Nasir 360 Core</em> pour retrouver les services, les réalisations, les films et les blocs Elementor. <a href="' . esc_url( admin_url( 'plugin-install.php?tab=upload' ) ) . '">Téléverser l’extension</a></p></div>';
}
add_action( 'admin_notices', 'n360t_avis' );
