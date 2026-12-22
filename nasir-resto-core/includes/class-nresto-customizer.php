<?php
/**
 * Textes et coordonnées du site dans Apparence > Personnaliser, avec aperçu en direct.
 */

defined( 'ABSPATH' ) || exit;

class NResto_Customizer {

	const PANEL = 'nresto_site';

	const LABELS = array(
		'title'    => 'Titre',
		'text'     => 'Texte',
		'button'   => 'Texte du bouton',
		'points'   => 'Points',
		'image'    => 'Image',
		'table'    => 'Table ouverte par le QR code',
		'whatsapp' => 'Numéro WhatsApp',
		'phone'    => 'Téléphone',
		'email'    => 'E-mail',
		'address'  => 'Adresse',
		'message'  => 'Message WhatsApp prérempli',
	);

	const HELP = array(
		'title'  => 'Videz le titre pour masquer la section.',
		'points' => 'Une ligne par point : Titre | Texte',
		'image'  => 'Sans image choisie, une vraie capture de l’application s’affiche.',
		'table'  => 'Tout visiteur du site pourra y commander. Choisissez un restaurant réservé aux démonstrations.',
	);

	public static function init() {
		add_action( 'customize_register', array( __CLASS__, 'register' ) );
	}

	public static function url() {
		return admin_url( 'customize.php?autofocus[panel]=' . self::PANEL );
	}

	public static function register( $wp_customize ) {
		$wp_customize->add_panel( self::PANEL, array( 'title' => 'Site Nasir Resto', 'priority' => 25, 'description' => 'Ces textes sont gardés même si vous changez de thème.' ) );
		foreach ( NResto_Site::sections() as $name => $fields ) {
			$section = 'nresto_' . $name;
			$wp_customize->add_section( $section, array( 'title' => $fields['label'], 'panel' => self::PANEL, 'priority' => 'coordonnees' === $name ? 1 : 10 ) );
			unset( $fields['label'] );
			foreach ( $fields as $field => $default ) {
				$id      = NResto_Site::OPTION . '[' . $name . '][' . $field . ']';
				$control = array(
					'label'       => self::LABELS[ $field ],
					'description' => isset( self::HELP[ $field ] ) ? self::HELP[ $field ] : '',
					'section'     => $section,
					'type'        => in_array( $field, array( 'text', 'points', 'message' ), true ) ? 'textarea' : 'text',
				);
				$wp_customize->add_setting(
					$id,
					array(
						'type'              => 'option',
						'capability'        => 'manage_options',
						'default'           => $default,
						'sanitize_callback' => is_int( $default ) ? 'absint' : ( 'email' === $field ? 'sanitize_email' : 'sanitize_textarea_field' ),
					)
				);
				if ( 'image' === $field ) {
					unset( $control['type'] );
					$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, $control + array( 'mime_type' => 'image' ) ) );
					continue;
				}
				if ( 'table' === $field ) {
					$control['type']    = 'select';
					$control['choices'] = self::tables();
				}
				$wp_customize->add_control( $id, $control );
			}
		}
	}

	/** Tables des restaurants actifs. */
	private static function tables() {
		global $wpdb;
		$out  = array( 0 => 'Aucune, masquer la section' );
		$rows = $wpdb->get_results( 'SELECT t.id, t.name, r.name AS restaurant FROM ' . nresto_db( 'tables' ) . ' t JOIN ' . nresto_db( 'restaurants' ) . " r ON r.id = t.restaurant_id WHERE r.status = 'active' ORDER BY r.name, t.position, t.id LIMIT 500" ); // phpcs:ignore
		foreach ( $rows as $row ) {
			$out[ (int) $row->id ] = $row->restaurant . ', ' . $row->name;
		}
		return $out;
	}
}
