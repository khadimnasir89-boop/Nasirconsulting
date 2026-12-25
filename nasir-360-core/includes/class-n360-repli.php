<?php
/**
 * Pages sans Elementor : si l'extension Elementor est absente ou désactivée,
 * les pages construites avec elle restent affichées, avec leurs derniers textes.
 *
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

final class N360_Repli {

	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'contenu' ), 4 );
	}

	/**
	 * Vrai si une page doit être rendue ici : construite par blocs, mais sans Elementor pour l'afficher.
	 *
	 * @param int $id Contenu.
	 * @return bool
	 */
	public static function concerne( $id ) {
		return $id && ! did_action( 'elementor/loaded' ) && 'builder' === get_post_meta( $id, '_elementor_edit_mode', true ) && get_post_meta( $id, '_elementor_data', true );
	}

	/**
	 * Remplace le texte brut par les sections enregistrées.
	 *
	 * @param string $texte Contenu.
	 * @return string
	 */
	public static function contenu( $texte ) {
		$id = get_the_ID();
		if ( ! in_the_loop() || ! is_singular() || (int) get_queried_object_id() !== (int) $id || ! self::concerne( $id ) || post_password_required( $id ) ) {
			return $texte;
		}
		$donnees = json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true );
		if ( ! is_array( $donnees ) ) {
			return $texte;
		}
		// Nos sections sont déjà mises en forme : pas de paragraphes automatiques.
		foreach ( array( 'wpautop', 'wptexturize', 'shortcode_unautop' ) as $f ) {
			remove_filter( 'the_content', $f );
		}
		return '<div class="n360-page">' . self::elements( $donnees ) . '</div>';
	}

	/**
	 * Parcourt les conteneurs et affiche les widgets connus.
	 *
	 * @param array $liste Éléments.
	 * @return string
	 */
	private static function elements( $liste ) {
		$html = '';
		foreach ( (array) $liste as $e ) {
			if ( ! is_array( $e ) || empty( $e['elType'] ) ) {
				continue;
			}
			$r = isset( $e['settings'] ) && is_array( $e['settings'] ) ? $e['settings'] : array();
			if ( 'widget' === $e['elType'] ) {
				$type = isset( $e['widgetType'] ) ? (string) $e['widgetType'] : '';
				if ( 0 === strpos( $type, 'n360-' ) ) {
					$html .= N360_Sections::rendre( substr( $type, 5 ), $r );
				} elseif ( 'text-editor' === $type && ! empty( $r['editor'] ) ) {
					$html .= '<div class="' . esc_attr( isset( $r['_css_classes'] ) ? $r['_css_classes'] : '' ) . '">' . do_shortcode( wpautop( wp_kses_post( $r['editor'] ) ) ) . '</div>';
				} elseif ( 'heading' === $type && ! empty( $r['title'] ) ) {
					$html .= '<h2>' . esc_html( $r['title'] ) . '</h2>';
				} elseif ( 'image' === $type && ! empty( $r['image'] ) ) {
					$html .= N360_Sections::image( $r['image'] );
				} elseif ( in_array( $type, array( 'html', 'shortcode' ), true ) ) {
					$html .= do_shortcode( wp_kses_post( isset( $r['shortcode'] ) ? $r['shortcode'] : ( isset( $r['html'] ) ? $r['html'] : '' ) ) );
				}
				continue;
			}
			$dedans = self::elements( isset( $e['elements'] ) ? $e['elements'] : array() );
			$classe = isset( $r['css_classes'] ) ? $r['css_classes'] : ( isset( $r['_css_classes'] ) ? $r['_css_classes'] : '' );
			$html  .= $classe ? '<div class="' . esc_attr( $classe ) . '">' . $dedans . '</div>' : $dedans;
		}
		return $html;
	}
}
