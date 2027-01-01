<?php
/**
 * Plugin Name: TerangaScan Core
 * Description: Le moteur de TerangaScan : restaurants, menus, tables et QR codes, commandes en temps réel, écran cuisine, paiement Wave, Orange Money et espèces, contenu du site et widgets Elementor. Fonctionne avec le thème TerangaScan.
 * Version: 2.4.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Nasir Consulting
 * Author URI: https://nasirconsulting.com
 * License: GPL-2.0-or-later
 * Text Domain: nasir-resto-core
 */

defined( 'ABSPATH' ) || exit;

/*
 * La version 1 était une seule extension, « Nasir Resto », avec les mêmes classes et les mêmes tables.
 * Si elle est encore active, le Core la désactive à son activation et reprend ses données telles quelles.
 */
if ( ! function_exists( 'nresto_core_replace_v1' ) ) {
	function nresto_core_replace_v1() {
		if ( is_plugin_active( 'nasir-resto/nasir-resto.php' ) ) {
			deactivate_plugins( 'nasir-resto/nasir-resto.php', true );
		}
	}
	register_activation_hook( __FILE__, 'nresto_core_replace_v1' );
}
if ( defined( 'NRESTO_VERSION' ) ) {
	return;
}

define( 'NRESTO_VERSION', '2.4.0' );
define( 'NRESTO_FILE', __FILE__ );
define( 'NRESTO_PATH', plugin_dir_path( __FILE__ ) );
define( 'NRESTO_URL', plugin_dir_url( __FILE__ ) );

foreach ( array(
	'helpers',
	'class-nresto-install',
	'class-nresto-live',
	'class-nresto-push',
	'class-nresto-restaurants',
	'class-nresto-menu',
	'class-nresto-tables',
	'class-nresto-orders',
	'class-nresto-wave',
	'class-nresto-paytech',
	'class-nresto-payments',
	'class-nresto-access',
	'class-nresto-view',
	'class-nresto-router',
	'class-nresto-api-client',
	'class-nresto-api-resto',
	'class-nresto-video',
	'class-nresto-site',
	'class-nresto-customizer',
	'class-nresto-elementor',
	'class-nresto-transfer',
	'class-nresto-export',
	'class-nresto-site-admin',
	'class-nresto-admin',
) as $nresto_file ) {
	require_once NRESTO_PATH . 'includes/' . $nresto_file . '.php';
}
unset( $nresto_file );

register_activation_hook( __FILE__, array( 'NResto_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NResto_Install', 'deactivate' ) );

add_action(
	'plugins_loaded',
	function () {
		NResto_Install::maybe_upgrade();
		NResto_Access::init();
		NResto_Router::init();
		NResto_Api_Client::init();
		NResto_Api_Resto::init();
		NResto_Site::init();
		NResto_Customizer::init();
		NResto_Elementor::init();
		if ( is_admin() ) {
			NResto_Admin::init();
			NResto_Site_Admin::init();
		}
	}
);
add_action( 'nresto_daily', array( 'NResto_Live', 'cleanup' ) );
