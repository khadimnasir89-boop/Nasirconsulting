<?php
/**
 * La méthode : les étapes suivent le ruban du logo, d'un arc à l'autre.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_etapes = array_values(
	array_filter(
		(array) $a['etapes'],
		function ( $e ) {
			return is_array( $e ) && ( ! empty( $e['titre'] ) || ! empty( $e['texte'] ) );
		}
	)
);
$n360_n = count( $n360_etapes );
if ( ! $n360_n ) {
	return;
}

// Le ruban : un arc vers le haut, un arc vers le bas, et ainsi de suite.
$n360_e = 74;                                   // Épaisseur.
$n360_h = 236;                                  // Partie droite.
$n360_r = ( 1400 - $n360_e ) / ( 2 * $n360_n );   // Rayon de chaque arc.
$n360_x = $n360_e / 2;
$n360_y0 = $n360_r + $n360_e / 2;
$n360_y1 = $n360_y0 + $n360_h;
$n360_total = $n360_n > 1 ? $n360_y1 + $n360_r + $n360_e / 2 : $n360_y1 + $n360_e / 2;
$n360_d  = sprintf( 'M%.1F %.1FV%.1F', $n360_x, $n360_y1, $n360_y0 );
for ( $n360_i = 0; $n360_i < $n360_n; $n360_i++ ) {
	$n360_x += 2 * $n360_r;
	$n360_haut = 0 === $n360_i % 2;
	$n360_d .= sprintf( 'A%1$.1F %1$.1F 0 0 %2$d %3$.1F %4$.1F', $n360_r, $n360_haut ? 1 : 0, $n360_x, $n360_haut ? $n360_y0 : $n360_y1 );
	if ( $n360_i < $n360_n - 1 ) {
		$n360_d .= sprintf( 'V%.1F', $n360_haut ? $n360_y1 : $n360_y0 );
	}
}
$n360_fin_haut = 0 === $n360_n % 2; // Le ruban finit-il en montant ?
$n360_pointe   = $n360_fin_haut
	? sprintf( 'M%.1F %.1FV%.1F', $n360_x, $n360_y1 - 26, $n360_y0 + 40 )
	: sprintf( 'M%.1F %.1FV%.1F', $n360_x, $n360_y0 + 26, $n360_y1 - 40 );
?>
<section class="n360-bloc-s n360-methode" data-methode style="--n:<?php echo (int) $n360_n; ?>">
	<div class="n360-cadre">
		<div class="n360-tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<div class="n360-methode__route">
			<svg viewBox="0 0 1400 <?php echo esc_attr( round( $n360_total ) ); ?>" aria-hidden="true" focusable="false">
				<circle cx="<?php echo esc_attr( $n360_e / 2 ); ?>" cy="<?php echo esc_attr( round( $n360_y1, 1 ) ); ?>" r="<?php echo esc_attr( $n360_e / 2 ); ?>" fill="currentColor"/>
				<path class="n360-methode__trait" d="<?php echo esc_attr( $n360_d ); ?>" fill="none" stroke="currentColor" stroke-width="<?php echo esc_attr( $n360_e ); ?>" pathLength="1"/>
				<path class="n360-methode__pointe" d="<?php echo esc_attr( $n360_pointe ); ?>" fill="none" stroke="var(--n360-corail)" stroke-width="<?php echo esc_attr( $n360_e ); ?>"/>
			</svg>
			<ol class="n360-methode__etapes">
				<?php foreach ( $n360_etapes as $n360_e2 ) : ?>
					<li>
						<h3><?php echo esc_html( isset( $n360_e2['titre'] ) ? $n360_e2['titre'] : '' ); ?></h3>
						<p><?php echo n360_texte( isset( $n360_e2['texte'] ) ? $n360_e2['texte'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>
