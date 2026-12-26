<?php
/**
 * En-tête de la page Tarifs : le titre devant un ruban de lignes, comme sur la grille imprimée.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

N360_Tarifs::charger();
$n360_mention = N360_Tarifs::mention();
?>
<header class="n360-tarifs-tete" data-ruban>
	<canvas class="n360-tarifs-tete__ruban" aria-hidden="true"></canvas>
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
		<?php if ( $n360_mention ) : ?>
			<p class="n360-tarifs-tete__mention"><?php echo esc_html( $n360_mention ); ?></p>
		<?php endif; ?>
	</div>
</header>
