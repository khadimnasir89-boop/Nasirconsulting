<?php
/**
 * Base commune des widgets : les réglages et l'affichage viennent du registre des sections.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

abstract class N360_Widget extends \Elementor\Widget_Base {

	/**
	 * Nom de la section affichée.
	 *
	 * @return string
	 */
	abstract public function section();

	/**
	 * Description de la section.
	 *
	 * @return array
	 */
	private function fiche() {
		$toutes = N360_Sections::toutes();
		$nom    = $this->section();
		return isset( $toutes[ $nom ] ) ? $toutes[ $nom ] : array( 'nom' => $nom, 'icone' => 'eicon-code', 'champs' => array() );
	}

	public function get_name() {
		return 'n360-' . $this->section();
	}

	public function get_title() {
		$f = $this->fiche();
		return $f['nom'];
	}

	public function get_icon() {
		$f = $this->fiche();
		return $f['icone'];
	}

	public function get_categories() {
		return array( 'nasir-360' );
	}

	public function get_keywords() {
		return array( 'nasir', '360', $this->section() );
	}

	public function get_style_depends(): array {
		return array( 'n360-sections' );
	}

	public function get_script_depends(): array {
		return array( 'n360-sections' );
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/**
	 * Le contenu suit la base de données : jamais mis en cache par Elementor.
	 *
	 * @return bool
	 */
	protected function is_dynamic_content(): bool {
		return true;
	}

	protected function register_controls() {
		$f = $this->fiche();
		$this->start_controls_section( 'contenu', array( 'label' => $f['nom'] ) );
		foreach ( $f['champs'] as $nom => $c ) {
			$this->add_control( $nom, $this->controle( $c ) );
		}
		$this->end_controls_section();
	}

	/**
	 * Traduit un champ du registre en réglage Elementor.
	 *
	 * @param array $c Champ.
	 * @return array
	 */
	private function controle( $c ) {
		$m    = '\Elementor\Controls_Manager';
		$args = array(
			'label'       => $c['libelle'],
			'default'     => $c['defaut'],
			'label_block' => true,
		);
		if ( ! empty( $c['aide'] ) ) {
			$args['description'] = $c['aide'];
		}
		switch ( $c['type'] ) {
			case 'enseigne':
				$args['type'] = $m::TEXTAREA;
				$args['rows'] = 4;
				break;
			case 'zone':
				$args['type'] = $m::TEXTAREA;
				$args['rows'] = 5;
				break;
			case 'riche':
				$args['type'] = $m::WYSIWYG;
				break;
			case 'image':
				$args['type']    = $m::MEDIA;
				$args['default'] = is_array( $c['defaut'] ) ? $c['defaut'] : array( 'url' => (string) $c['defaut'], 'id' => '' );
				break;
			case 'video':
				$args['type']        = $m::MEDIA;
				$args['media_types'] = array( 'video' );
				$args['default']     = is_array( $c['defaut'] ) ? $c['defaut'] : array( 'url' => (string) $c['defaut'], 'id' => '' );
				break;
			case 'lien':
				$args['type']    = $m::URL;
				$args['default'] = is_array( $c['defaut'] ) ? $c['defaut'] : array( 'url' => (string) $c['defaut'], 'is_external' => '', 'nofollow' => '' );
				break;
			case 'choix':
				$args['type']        = $m::SELECT;
				$args['options']     = $c['choix'];
				$args['label_block'] = false;
				break;
			case 'oui':
				$args['type']         = $m::SWITCHER;
				$args['return_value'] = 'yes';
				$args['label_on']     = 'Oui';
				$args['label_off']    = 'Non';
				$args['label_block']  = false;
				break;
			case 'nombre':
				$args['type']        = $m::NUMBER;
				$args['min']         = 1;
				$args['max']         = 60;
				$args['label_block'] = false;
				break;
			case 'couleur':
				$args['type']        = $m::COLOR;
				$args['alpha']       = false;
				$args['label_block'] = false;
				$args['global']      = array( 'active' => false );
				break;
			case 'contenu':
			case 'contenus':
				$args['type']     = $m::SELECT2;
				$args['multiple'] = 'contenus' === $c['type'];
				$args['options']  = $this->contenus( $c['contenu'], 'contenu' === $c['type'] );
				break;
			case 'liste':
				$repeteur = new \Elementor\Repeater();
				$premier  = '';
				foreach ( $c['champs'] as $nom => $s ) {
					$repeteur->add_control( $nom, $this->controle( $s ) );
					if ( ! $premier && in_array( $s['type'], array( 'texte', 'zone' ), true ) ) {
						$premier = $nom;
					}
				}
				$args['type']          = $m::REPEATER;
				$args['fields']        = $repeteur->get_controls();
				$args['title_field']   = '{{{ ' . $premier . ' }}}';
				$args['prevent_empty'] = false;
				break;
			default:
				$args['type'] = $m::TEXT;
		}
		return $args;
	}

	/**
	 * Contenus proposés dans une liste de choix.
	 *
	 * @param string $type Type.
	 * @param bool   $vide Proposer « aucun ».
	 * @return array
	 */
	private function contenus( $type, $vide ) {
		static $memo = array();
		if ( ! isset( $memo[ $type ] ) ) {
			$memo[ $type ] = array();
			if ( is_admin() || n360_dans_editeur() ) {
				foreach ( N360_Types::liste( $type ) as $p ) {
					$memo[ $type ][ $p->ID ] = $p->post_title;
				}
			}
		}
		return $vide ? array( '' => 'Aucun' ) + $memo[ $type ] : $memo[ $type ];
	}

	protected function render() {
		echo N360_Sections::rendre( $this->section(), $this->get_settings_for_display() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Chaque section échappe ses valeurs.
	}
}
