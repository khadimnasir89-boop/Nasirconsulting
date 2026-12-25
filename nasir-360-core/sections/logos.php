<?php
/**
 * Références : les logos des clients, en couleurs, sur fond blanc.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_logos = N360_Types::liste( 'nc_partner', array( 'numberposts' => max( 1, (int) $a['nombre'] ) ) );
?>
<section class="n360-bloc-s n360-logos">
	<div class="n360-cadre">
		<ul class="n360-logos__mur">
			<li class="n360-logos__titre"><?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li>
			<?php
			foreach ( $n360_logos as $n360_l ) :
				$n360_url   = n360_champ( $n360_l->ID, 'url' );
				$n360_image = has_post_thumbnail( $n360_l )
					? get_the_post_thumbnail( $n360_l, 'medium', array( 'alt' => $n360_l->post_title, 'sizes' => '(max-width: 700px) 40vw, 240px' ) )
					: '<span class="n360-logos__nom">' . esc_html( $n360_l->post_title ) . '</span>';
				?>
				<li>
					<?php if ( $n360_url ) : ?>
						<a<?php echo n360_attributs_lien( $n360_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo $n360_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php else : ?>
						<?php echo $n360_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
			<?php if ( $a['fin'] ) : ?>
				<li class="n360-logos__fin"><a<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['fin'] ); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>
</section>
