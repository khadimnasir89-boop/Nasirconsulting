<?php
/**
 * Base des widgets : une section du site, dont chaque texte peut être changé dans Elementor.
 */

defined( 'ABSPATH' ) || exit;

abstract class NResto_Widget_Section extends \Elementor\Widget_Base {

	/** Nom de la section dans NResto_Site. */
	const SECTION = '';
	const ICON    = 'eicon-text';

	public function get_name() {
		return 'nresto-' . static::SECTION;
	}

	public function get_title() {
		$all = NResto_Site::sections();
		return $all[ static::SECTION ]['label'];
	}

	public function get_icon() {
		return static::ICON;
	}

	public function get_categories() {
		return array( NResto_Elementor::CATEGORY );
	}

	public function get_keywords() {
		return array( 'nasir', 'restaurant', 'qr', 'commande' );
	}

	protected function register_controls() {
		$all    = NResto_Site::sections();
		$fields = $all[ static::SECTION ];
		$this->start_controls_section( 'nresto_content', array( 'label' => 'Contenu' ) );
		foreach ( array( 'title', 'text', 'button' ) as $field ) {
			if ( isset( $fields[ $field ] ) ) {
				$this->add_control(
					$field,
					array(
						'label'   => NResto_Customizer::LABELS[ $field ],
						'type'    => 'button' === $field ? \Elementor\Controls_Manager::TEXT : \Elementor\Controls_Manager::TEXTAREA,
						'default' => NResto_Site::get( static::SECTION, $field ),
					)
				);
			}
		}
		if ( isset( $fields['points'] ) ) {
			$repeater = new \Elementor\Repeater();
			$repeater->add_control( 'title', array( 'label' => 'Titre', 'type' => \Elementor\Controls_Manager::TEXT, 'label_block' => true ) );
			$repeater->add_control( 'text', array( 'label' => 'Texte', 'type' => \Elementor\Controls_Manager::TEXTAREA ) );
			$this->add_control(
				'points',
				array(
					'label'       => 'Points',
					'type'        => \Elementor\Controls_Manager::REPEATER,
					'fields'      => $repeater->get_controls(),
					'default'     => NResto_Site::points( NResto_Site::get( static::SECTION, 'points' ) ),
					'title_field' => '{{{ title }}}',
				)
			);
		}
		if ( isset( $fields['video'] ) ) {
			$this->add_control( 'video', array( 'label' => 'Vidéo', 'type' => \Elementor\Controls_Manager::TEXT, 'label_block' => true, 'default' => NResto_Video::url( NResto_Site::get( static::SECTION, 'video' ) ), 'description' => 'Un lien YouTube ou Vimeo, ou l’adresse d’un fichier MP4 de la médiathèque.' ) );
		}
		if ( isset( $fields['image'] ) ) {
			$this->add_control( 'image', array( 'label' => 'Image', 'type' => \Elementor\Controls_Manager::MEDIA, 'description' => NResto_Customizer::HELP['image'] ) );
		}
		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();
		$args     = array();
		foreach ( array( 'title', 'text', 'button' ) as $field ) {
			if ( isset( $settings[ $field ] ) ) {
				$args[ $field ] = (string) $settings[ $field ];
			}
		}
		if ( isset( $settings['video'] ) ) {
			$args['video'] = NResto_Video::clean( $settings['video'] );
		}
		if ( isset( $settings['points'] ) && is_array( $settings['points'] ) ) {
			$args['points'] = array();
			foreach ( $settings['points'] as $point ) {
				if ( ! empty( $point['title'] ) ) {
					$args['points'][] = array( 'title' => (string) $point['title'], 'text' => isset( $point['text'] ) ? (string) $point['text'] : '' );
				}
			}
		}
		if ( isset( $settings['image'] ) ) {
			$args['image'] = empty( $settings['image']['id'] ) ? 0 : (int) $settings['image']['id'];
		}
		NResto_Site::section( static::SECTION, $args );
	}
}
