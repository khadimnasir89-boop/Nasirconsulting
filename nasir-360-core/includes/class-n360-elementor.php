<?php
/**
 * Elementor (version gratuite) : catégorie, widgets, couleurs et polices du site dans l'éditeur.
 * Rien n'est chargé si Elementor est absent.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Elementor {

	public static function init() {
		add_action( 'elementor/elements/categories_registered', array( __CLASS__, 'categorie' ) );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'apercu' ) );
		add_action( 'elementor/editor/after_enqueue_styles', array( __CLASS__, 'editeur' ) );
		add_filter( 'elementor/document/wrapper_attributes', array( __CLASS__, 'enveloppe' ) );
		add_filter( 'elementor/fonts/groups', array( __CLASS__, 'groupe_polices' ) );
		add_filter( 'elementor/fonts/additional_fonts', array( __CLASS__, 'polices' ) );
	}

	/**
	 * Vrai quand Elementor est prêt.
	 *
	 * @return bool
	 */
	public static function actif() {
		return (bool) did_action( 'elementor/loaded' );
	}

	/**
	 * Vrai si un contenu est construit avec Elementor.
	 *
	 * @param int $id Contenu.
	 * @return bool
	 */
	public static function construit( $id ) {
		if ( ! self::actif() || ! $id ) {
			return false;
		}
		$d = \Elementor\Plugin::$instance->documents->get( $id );
		return $d && $d->is_built_with_elementor();
	}

	/**
	 * Catégorie de widgets, en tête de liste.
	 *
	 * @param \Elementor\Elements_Manager $gestion Gestionnaire.
	 */
	public static function categorie( $gestion ) {
		$gestion->add_category( 'nasir-360', array( 'title' => 'Nasir 360', 'icon' => 'eicon-font' ) );
		// Elementor range les catégories dans l'ordre d'ajout : la nôtre passe en premier.
		$remonter = function () {
			if ( isset( $this->categories['nasir-360'] ) ) {
				$this->categories = array( 'nasir-360' => $this->categories['nasir-360'] ) + $this->categories;
			}
		};
		try {
			$remonter->call( $gestion );
		} catch ( \Throwable $e ) {
			return; // L'ordre n'est qu'un confort.
		}
	}

	/**
	 * Déclare un widget par section.
	 *
	 * @param \Elementor\Widgets_Manager $gestion Gestionnaire.
	 */
	public static function widgets( $gestion ) {
		require_once N360_CHEMIN . 'widgets/class-n360-widget.php';
		require_once N360_CHEMIN . 'widgets/widgets.php';
		foreach ( n360_classes_widgets() as $classe ) {
			$gestion->register( new $classe() );
		}
	}

	/**
	 * Styles dans l'aperçu.
	 */
	public static function apercu() {
		wp_enqueue_style( 'n360-sections' );
		wp_enqueue_style( 'n360-editeur', N360_URL . 'assets/css/editeur.css', array( 'n360-sections' ), N360_VERSION );
	}

	/**
	 * Styles du panneau de l'éditeur.
	 */
	public static function editeur() {
		wp_enqueue_style( 'n360-panneau', N360_URL . 'assets/css/panneau.css', array(), N360_VERSION );
	}

	/**
	 * Marque les pages pour nos styles.
	 *
	 * @param array $attributs Attributs.
	 * @return array
	 */
	public static function enveloppe( $attributs ) {
		$attributs['class'] = ( isset( $attributs['class'] ) ? $attributs['class'] : '' ) . ' n360-page';
		return $attributs;
	}

	/**
	 * Groupe de polices dans les réglages d'Elementor.
	 *
	 * @param array $g Groupes.
	 * @return array
	 */
	public static function groupe_polices( $g ) {
		return array( 'n360' => 'Polices du site' ) + (array) $g;
	}

	/**
	 * Archivo et Manrope sont servies par l'extension : Elementor ne les demande plus à Google.
	 *
	 * @param array $p Polices ajoutées.
	 * @return array
	 */
	public static function polices( $p ) {
		return array_merge( (array) $p, array( 'Archivo' => 'n360', 'Manrope' => 'n360' ) );
	}

	/**
	 * Donne à Elementor les couleurs, les polices et la largeur du site.
	 */
	public static function preparer_kit() {
		if ( ! self::actif() ) {
			return;
		}
		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		if ( ! $kit || ! $kit->get_id() ) {
			\Elementor\Plugin::$instance->kits_manager->create_new_kit( 'Nasir 360', array(), true );
			$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		}
		if ( ! $kit || ! $kit->get_id() ) {
			return;
		}
		$police  = function ( $id, $nom, $graisse, $famille = 'Manrope' ) {
			return array( '_id' => $id, 'title' => $nom, 'typography_typography' => 'custom', 'typography_font_family' => $famille, 'typography_font_weight' => $graisse );
		};
		$valeurs = array(
			'system_colors'     => array(
				array( '_id' => 'primary', 'title' => 'Bleu Nasir', 'color' => '#2D3A8C' ),
				array( '_id' => 'secondary', 'title' => 'Nuit', 'color' => '#10183F' ),
				array( '_id' => 'text', 'title' => 'Texte', 'color' => '#1B2247' ),
				array( '_id' => 'accent', 'title' => 'Corail', 'color' => '#E8453C' ),
			),
			'custom_colors'     => array(
				array( '_id' => 'n360brume', 'title' => 'Brume', 'color' => '#EDF0FA' ),
				array( '_id' => 'n360blanc', 'title' => 'Blanc', 'color' => '#FFFFFF' ),
			),
			'system_typography' => array( $police( 'primary', 'Grands titres', '800', 'Archivo' ), $police( 'secondary', 'Sous-titres', '700' ), $police( 'text', 'Texte', '400' ), $police( 'accent', 'Boutons', '700' ) ),
			'container_width'   => array( 'unit' => 'px', 'size' => 1520, 'sizes' => array() ),
			'container_padding' => array( 'unit' => 'px', 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'isLinked' => true ),
			'space_between_widgets' => array( 'column' => '0', 'row' => '0', 'isLinked' => true, 'unit' => 'px', 'size' => 0 ),
			'viewport_md'       => 768,
			'viewport_lg'       => 1025,
		);
		$kit->update_settings( $valeurs );
		// Les styles du site passent avant les couleurs et polices imposées par défaut aux widgets.
		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );
		$types = get_option( 'elementor_cpt_support', array( 'page', 'post' ) );
		update_option( 'elementor_cpt_support', array_values( array_unique( array_merge( (array) $types, array( 'page' ), N360_Types::PUBLICS ) ) ) );
		\Elementor\Plugin::$instance->files_manager->clear_cache();
	}
}
