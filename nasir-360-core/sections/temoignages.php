<?php
/**
 * Témoignages de clients.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_mots = N360_Types::liste( 'nc_testimonial', array( 'numberposts' => max( 1, (int) $a['nombre'] ) ) );
if ( ! $n360_mots ) {
	return;
}
?>
<section class="n360-mots">
	<div class="n360-cadre">
		<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="n360-mots__liste">
			<?php foreach ( $n360_mots as $n360_m ) : ?>
				<figure>
					<blockquote><?php echo wp_kses_post( wpautop( $n360_m->post_content ) ); ?></blockquote>
					<figcaption>
						<strong><?php echo esc_html( $n360_m->post_title ); ?></strong>
						<?php
						$n360_role = n360_champ( $n360_m->ID, 'role' );
						if ( $n360_role ) :
							?>
							<span><?php echo esc_html( $n360_role ); ?></span>
						<?php endif; ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
