<?php
/**
 * Choix des modèles de page.
 *
 * Un thème peut remplacer n'importe quel modèle du dossier templates/ en plaçant
 * un fichier du même nom dans son dossier nasir-resto/. Sans cela, le modèle du
 * Core est utilisé : les QR codes déjà imprimés marchent donc avec tous les thèmes.
 */

defined( 'ABSPATH' ) || exit;

class NResto_View {

	/** Chemin du modèle : thème enfant, thème, puis Core. Chaîne vide s'il n'existe nulle part. */
	public static function path( $name ) {
		if ( ! preg_match( '#^[a-z0-9-]+(/[a-z0-9-]+)?$#', $name ) ) {
			return '';
		}
		$in_theme = locate_template( 'nasir-resto/' . $name . '.php' );
		if ( $in_theme ) {
			return $in_theme;
		}
		$in_core = NRESTO_PATH . 'templates/' . $name . '.php';
		return is_file( $in_core ) ? $in_core : '';
	}

	/** Affiche un modèle avec ses variables. */
	public static function render( $name, $vars = array() ) {
		$nresto_path = self::path( $name );
		if ( '' === $nresto_path ) {
			return false;
		}
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
		require $nresto_path;
		return true;
	}
}
