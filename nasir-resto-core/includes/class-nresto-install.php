<?php
/**
 * Installation : tables, rôle, tâche quotidienne.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Install {

	public static function activate() {
		self::create_tables();
		add_role( NResto_Access::ROLE, 'Restaurant', array( 'read' => true, NResto_Access::CAP => true ) );
		if ( ! wp_next_scheduled( 'nresto_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'nresto_daily' );
		}
		update_option( 'nresto_version', NRESTO_VERSION );
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'nresto_daily' );
	}

	/** Relance l'installation après une mise à jour des fichiers. */
	public static function maybe_upgrade() {
		if ( get_option( 'nresto_version' ) !== NRESTO_VERSION ) {
			self::rename();
			self::activate();
		}
	}

	/** L'application s'appelait Nasir Resto. On ne remplace que les textes restés tels quels. */
	private static function rename() {
		if ( 'Nasir Resto' === get_option( 'blogname' ) ) {
			update_option( 'blogname', 'TerangaScan' );
		}
		$texts = get_option( NResto_Site::OPTION );
		if ( is_array( $texts ) && isset( $texts['coordonnees']['message'] ) && 'Bonjour, je souhaite une démonstration de Nasir Resto pour mon restaurant.' === $texts['coordonnees']['message'] ) {
			unset( $texts['coordonnees']['message'] );
			update_option( NResto_Site::OPTION, $texts );
		}
	}

	private static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$t       = 'nresto_db';

		dbDelta(
			"CREATE TABLE {$t( 'restaurants' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(120) NOT NULL,
			phone varchar(40) NOT NULL DEFAULT '',
			address varchar(190) NOT NULL DEFAULT '',
			color char(7) NOT NULL DEFAULT '#2D3A8C',
			logo_id bigint(20) unsigned NOT NULL DEFAULT 0,
			status varchar(12) NOT NULL DEFAULT 'active',
			is_open tinyint(1) NOT NULL DEFAULT 1,
			counter int(10) unsigned NOT NULL DEFAULT 0,
			counter_date date DEFAULT NULL,
			live_key varchar(40) NOT NULL,
			hook_key varchar(40) NOT NULL,
			settings longtext NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY hook_key (hook_key)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$t( 'tables' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			restaurant_id bigint(20) unsigned NOT NULL,
			name varchar(60) NOT NULL,
			token varchar(40) NOT NULL,
			position int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY restaurant_id (restaurant_id)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$t( 'categories' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			restaurant_id bigint(20) unsigned NOT NULL,
			name varchar(80) NOT NULL,
			position int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY restaurant_id (restaurant_id)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$t( 'items' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			restaurant_id bigint(20) unsigned NOT NULL,
			category_id bigint(20) unsigned NOT NULL,
			name varchar(120) NOT NULL,
			description varchar(400) NOT NULL DEFAULT '',
			price int(10) unsigned NOT NULL DEFAULT 0,
			image_id bigint(20) unsigned NOT NULL DEFAULT 0,
			available tinyint(1) NOT NULL DEFAULT 1,
			featured tinyint(1) NOT NULL DEFAULT 0,
			position int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY restaurant_id (restaurant_id)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$t( 'orders' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			restaurant_id bigint(20) unsigned NOT NULL,
			table_id bigint(20) unsigned NOT NULL,
			table_name varchar(60) NOT NULL,
			number int(10) unsigned NOT NULL,
			token varchar(40) NOT NULL,
			client_key varchar(64) NOT NULL,
			customer varchar(60) NOT NULL DEFAULT '',
			note varchar(300) NOT NULL DEFAULT '',
			total int(10) unsigned NOT NULL DEFAULT 0,
			status varchar(12) NOT NULL DEFAULT 'new',
			cancel_reason varchar(190) NOT NULL DEFAULT '',
			payment_status varchar(12) NOT NULL DEFAULT 'unpaid',
			payment_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			kitchen_at datetime DEFAULT NULL,
			ready_at datetime DEFAULT NULL,
			served_at datetime DEFAULT NULL,
			cancelled_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			UNIQUE KEY client_key (restaurant_id,client_key),
			KEY board (restaurant_id,status,payment_status),
			KEY created (restaurant_id,created_at)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$t( 'order_items' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			item_id bigint(20) unsigned NOT NULL,
			name varchar(120) NOT NULL,
			price int(10) unsigned NOT NULL,
			qty smallint(5) unsigned NOT NULL,
			note varchar(190) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY order_id (order_id)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$t( 'payments' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			restaurant_id bigint(20) unsigned NOT NULL,
			token varchar(40) NOT NULL,
			operator varchar(12) NOT NULL,
			route varchar(12) NOT NULL,
			amount int(10) unsigned NOT NULL,
			status varchar(12) NOT NULL DEFAULT 'pending',
			order_ids varchar(400) NOT NULL,
			table_name varchar(60) NOT NULL DEFAULT '',
			provider_ref varchar(120) NOT NULL DEFAULT '',
			customer_ref varchar(80) NOT NULL DEFAULT '',
			duplicate tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NOT NULL,
			checked_at datetime DEFAULT NULL,
			paid_at datetime DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY token (token),
			KEY restaurant_status (restaurant_id,status),
			KEY provider_ref (provider_ref)
			) $charset;"
		);
		dbDelta(
			"CREATE TABLE {$t( 'push' )} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL,
			endpoint_hash char(64) NOT NULL,
			endpoint varchar(1000) NOT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY order_endpoint (order_id,endpoint_hash),
			KEY endpoint_hash (endpoint_hash)
			) $charset;"
		);
	}
}
