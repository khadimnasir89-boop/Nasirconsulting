<?php
/**
 * Titre enseigne seul, avec un texte facultatif.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="n360-titre n360-titre--<?php echo (int) $a['largeur']; ?>">
	<?php echo n360_enseigne( $a['titre'], array( 'balise' => $a['balise'], 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php if ( $a['texte'] ) : ?>
		<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'texte' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['texte'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
	<?php endif; ?>
</div>
