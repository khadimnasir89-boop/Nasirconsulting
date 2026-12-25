<?php
/**
 * En-tête d'une page intérieure.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="n360-entete">
	<div class="n360-cadre">
		<?php
		if ( N360_Sections::oui( $a['fil'] ) ) {
			echo N360_Seo::fil_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction.
		}
		echo n360_enseigne( $a['titre'], array( 'balise' => 'h1', 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $a['intro'] ) :
			?>
			<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
		<?php endif; ?>
	</div>
</header>
