<?php
/**
 * Un widget par section du site. Elementor demande une classe par widget.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Widget_Accueil extends NResto_Widget_Section {
	const SECTION = 'accueil';
	const ICON    = 'eicon-device-desktop';
}

class NResto_Widget_Client extends NResto_Widget_Section {
	const SECTION = 'client';
	const ICON    = 'eicon-device-mobile';
}

class NResto_Widget_Gerant extends NResto_Widget_Section {
	const SECTION = 'gerant';
	const ICON    = 'eicon-device-laptop';
}

class NResto_Widget_Carte extends NResto_Widget_Section {
	const SECTION = 'carte';
	const ICON    = 'eicon-price-list';
}

class NResto_Widget_Paiement extends NResto_Widget_Section {
	const SECTION = 'paiement';
	const ICON    = 'eicon-cart-medium';
}

class NResto_Widget_Essai extends NResto_Widget_Section {
	const SECTION = 'essai';
	const ICON    = 'eicon-barcode';
}

class NResto_Widget_Questions extends NResto_Widget_Section {
	const SECTION = 'questions';
	const ICON    = 'eicon-help-o';
}

class NResto_Widget_Contact extends NResto_Widget_Section {
	const SECTION = 'contact';
	const ICON    = 'eicon-mail';
}

class NResto_Widget_Simulateur extends NResto_Widget_Section {
	const SECTION = 'simulateur';
	const ICON    = 'eicon-play';
}

class NResto_Widget_Cuisine extends NResto_Widget_Section {
	const SECTION = 'cuisine';
	const ICON    = 'eicon-clock-o';
}

class NResto_Widget_Tables extends NResto_Widget_Section {
	const SECTION = 'tables';
	const ICON    = 'eicon-gallery-grid';
}

class NResto_Widget_Caisse extends NResto_Widget_Section {
	const SECTION = 'caisse';
	const ICON    = 'eicon-counter';
}

class NResto_Widget_Video extends NResto_Widget_Section {
	const SECTION = 'video';
	const ICON    = 'eicon-youtube';
}
