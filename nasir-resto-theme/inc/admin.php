<?php
/**
 * Administration : rappel si le Core manque.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_notices', 'nrt_core_notice' );
function nrt_core_notice() {
	if ( nrt_core() || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-warning"><p><strong>Le thème Nasir Resto a besoin de l’extension Nasir Resto Core</strong> pour l’accueil, les commandes et les paiements. Installez <code>nasir-resto-core.zip</code> puis activez-la dans <a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">Extensions</a>.</p></div>';
}
