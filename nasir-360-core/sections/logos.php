<?php
/**
 * Références : les logos des clients, en couleurs, sur fond blanc.
 * Chaque logo occupe la même surface, quelle que soit sa forme.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_choix = array_filter( array_map( 'absint', (array) $a['choix'] ) );
$n360_logos = $n360_choix
	? N360_Types::liste( 'nc_partner', array( 'include' => $n360_choix, 'orderby' => 'post__in' ) )
	: N360_Types::liste( 'nc_partner', array( 'numberposts' => max( 1, (int) $a['nombre'] ) ) );
?>
<section class="n360-bloc-s n360-logos">
	<div class="n360-cadre n360-logos__grille">
		<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<ul class="n360-logos__mur">
			<?php
			foreach ( $n360_logos as $n360_l ) :
				$n360_url = n360_champ( $n360_l->ID, 'url' );
				if ( has_post_thumbnail( $n360_l ) ) {
					$n360_i     = wp_get_attachment_metadata( get_post_thumbnail_id( $n360_l ) );
					$n360_forme = ! empty( $n360_i['width'] ) && ! empty( $n360_i['height'] ) ? $n360_i['width'] / $n360_i['height'] : 2;
					$n360_part  = (int) n360_champ( $n360_l->ID, 'taille' );
					$n360_part  = max( 50, min( 160, $n360_part ? $n360_part : 100 ) );
					$n360_image = get_the_post_thumbnail( $n360_l, 'medium', array( 'alt' => $n360_l->post_title, 'sizes' => '(max-width: 700px) 40vw, 240px', 'style' => '--l:' . round( sqrt( $n360_forme ) * $n360_part / 100, 3 ) ) );
				} else {
					$n360_image = '<span class="n360-logos__nom">' . esc_html( $n360_l->post_title ) . '</span>';
				}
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
