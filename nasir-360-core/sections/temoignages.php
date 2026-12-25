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
			<?php
			foreach ( $n360_mots as $n360_m ) :
				$n360_role   = n360_champ( $n360_m->ID, 'role' );
				$n360_projet = n360_champ( $n360_m->ID, 'projet' );
				$n360_projet = $n360_projet ? get_page_by_path( $n360_projet, OBJECT, 'nc_project' ) : null;
				?>
				<figure>
					<blockquote><?php echo wp_kses_post( wpautop( $n360_m->post_content ) ); ?></blockquote>
					<figcaption>
						<strong><?php echo esc_html( $n360_m->post_title ); ?></strong>
						<?php if ( $n360_role ) : ?>
							<span><?php echo esc_html( $n360_role ); ?></span>
						<?php endif; ?>
						<?php if ( $n360_projet && 'publish' === $n360_projet->post_status ) : ?>
							<a class="n360-lien" href="<?php echo esc_url( get_permalink( $n360_projet ) ); ?>">Voir le projet<span class="screen-reader-text"> <?php echo esc_html( $n360_projet->post_title ); ?></span></a>
						<?php endif; ?>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
