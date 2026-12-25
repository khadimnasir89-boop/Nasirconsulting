<?php
/**
 * Texte et engagements.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="n360-bloc-s n360-valeurs">
	<div class="n360-cadre n360-valeurs__grille">
		<div class="n360-valeurs__tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<ul class="n360-valeurs__liste">
			<?php foreach ( (array) $a['points'] as $n360_p ) : ?>
				<?php if ( is_array( $n360_p ) && ! empty( $n360_p['titre'] ) ) : ?>
					<li>
						<h3><?php echo esc_html( $n360_p['titre'] ); ?></h3>
						<p><?php echo n360_texte( isset( $n360_p['texte'] ) ? $n360_p['texte'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
