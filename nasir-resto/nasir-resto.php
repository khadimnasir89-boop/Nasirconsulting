<?php
/**
 * Plugin Name: Nasir Resto
 * Description: Commande et paiement à table par QR code pour plusieurs restaurants : menu, suivi en temps réel, écran cuisine, Wave, Orange Money et espèces.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: Nasir Consulting
 * Author URI: https://nasirconsulting.com
 * License: GPL-2.0-or-later
 * Text Domain: nasir-resto
 */

defined( 'ABSPATH' ) || exit;

define( 'NRESTO_VERSION', '1.0.0' );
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
	'class-nresto-router',
	'class-nresto-api-client',
	'class-nresto-api-resto',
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
		if ( is_admin() ) {
			NResto_Admin::init();
		}
	}
);
add_action( 'nresto_daily', array( 'NResto_Live', 'cleanup' ) );
