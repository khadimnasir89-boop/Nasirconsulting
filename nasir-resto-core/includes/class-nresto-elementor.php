<?php
/**
 * Widgets Elementor. Rien n'est chargé si Elementor est absent.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Elementor {

	const CATEGORY = 'nasir-resto';

	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'category' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
	}

	public static function category( $manager ) {
		$manager->add_category( self::CATEGORY, array( 'title' => 'TerangaScan', 'icon' => 'eicon-device-mobile' ) );
	}

	public static function widgets( $manager ) {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}
		require_once NRESTO_PATH . 'widgets/class-nresto-widget-section.php';
		require_once NRESTO_PATH . 'widgets/widgets.php';
		foreach ( array( 'Accueil', 'Video', 'Client', 'Simulateur', 'Gerant', 'Cuisine', 'Carte', 'Tables', 'Paiement', 'Caisse', 'Essai', 'Questions', 'Contact' ) as $name ) {
			$class = 'NResto_Widget_' . $name;
			$manager->register( new $class() );
		}
	}
}
