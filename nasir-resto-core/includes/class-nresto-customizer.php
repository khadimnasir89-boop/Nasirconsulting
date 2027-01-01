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
		'video'    => 'Vidéo',
		'url'      => 'Adresse ouverte par le bouton',
		'screen'   => 'Écran du téléphone',
		'screen_1' => 'Écran 1 du téléphone',
		'screen_2' => 'Écran 2 du téléphone',
		'screen_3' => 'Écran 3 du téléphone',
		'screen_4' => 'Écran 4 du téléphone',
		'place'      => 'Place de l’image ou de la vidéo',
		'background' => 'Couleur de fond',
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'tiktok'    => 'TikTok',
		'youtube'   => 'YouTube',
		'linkedin'  => 'LinkedIn',
		'signature' => 'Mention au-dessus du logo',
		'signature_image' => 'Logo du pied de page',
		'description' => 'Description du site',
	);

	const HELP = array(
		'title'  => 'Videz le titre pour masquer la section.',
		'points' => 'Une ligne par point : Titre | Texte',
		'image'  => 'Sans image choisie, une vraie capture de l’application s’affiche.',
		'video'  => 'Collez un lien YouTube ou Vimeo, ou choisissez un fichier MP4 dans la médiathèque. La vidéo prend la place de l’image.',
		'screen' => 'Capture verticale, deux fois plus haute que large.',
		'url'    => 'Une adresse complète, ou « #contact » pour une section de l’accueil.',
		'description' => 'Une ou deux phrases. Google les affiche sous le nom du site, WhatsApp et Facebook quand on partage le lien.',
		'signature' => 'Videz ce champ pour masquer la mention et le logo.',
		'table'  => 'Tout visiteur du site pourra y commander. Choisissez un restaurant réservé aux démonstrations.',
	);

	public static function init() {
		add_action( 'customize_register', array( __CLASS__, 'register' ) );
	}

	public static function url() {
		return admin_url( 'customize.php?autofocus[panel]=' . self::PANEL );
	}

	public static function register( $wp_customize ) {
		$wp_customize->add_panel( self::PANEL, array( 'title' => 'Site TerangaScan', 'priority' => 25, 'description' => 'Ces textes sont gardés même si vous changez de thème.' ) );
		foreach ( NResto_Site::sections() as $name => $fields ) {
			$section = 'nresto_' . $name;
			$wp_customize->add_section( $section, array( 'title' => $fields['label'], 'panel' => self::PANEL, 'priority' => in_array( $name, NResto_Site::SETTINGS, true ) ? 1 : 10 ) );
			unset( $fields['label'], $fields['video'] ); // La vidéo se choisit dans TerangaScan > Page d'accueil.
			foreach ( $fields as $field => $default ) {
				$id      = NResto_Site::OPTION . '[' . $name . '][' . $field . ']';
				$control = array(
					'label'       => self::LABELS[ $field ],
					'description' => isset( self::HELP[ $field ] ) ? self::HELP[ $field ] : '',
					'section'     => $section,
					'type'        => in_array( $field, array( 'text', 'points', 'message', 'description' ), true ) ? 'textarea' : 'text',
				);
				$wp_customize->add_setting(
					$id,
					array(
						'type'              => 'option',
						'capability'        => 'manage_options',
						'default'           => $default,
						'sanitize_callback' => function ( $value ) use ( $field ) {
							return NResto_Site::clean( $field, $value );
						},
					)
				);
				if ( is_int( $default ) && 'table' !== $field ) {
					unset( $control['type'] );
					$wp_customize->add_control( new WP_Customize_Media_Control( $wp_customize, $id, $control + array( 'mime_type' => 'image' ) ) );
					continue;
				}
				if ( 'table' === $field ) {
					$control['type']    = 'select';
					$control['choices'] = self::tables();
				}
				if ( NResto_Site::choices( $field ) ) {
					$control['type']    = 'select';
					$control['choices'] = NResto_Site::choices( $field );
				}
				$wp_customize->add_control( $id, $control );
			}
		}
	}

	/** Tables des restaurants actifs. */
	public static function tables() {
		global $wpdb;
		$out  = array( 0 => 'Aucune, masquer la section' );
		$rows = $wpdb->get_results( 'SELECT t.id, t.name, r.name AS restaurant FROM ' . nresto_db( 'tables' ) . ' t JOIN ' . nresto_db( 'restaurants' ) . " r ON r.id = t.restaurant_id WHERE r.status = 'active' ORDER BY r.name, t.position, t.id LIMIT 500" ); // phpcs:ignore
		foreach ( $rows as $row ) {
			$out[ (int) $row->id ] = $row->restaurant . ', ' . $row->name;
		}
		return $out;
	}
}
