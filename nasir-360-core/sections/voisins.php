<?php
/**
 * Les autres services, sur le même anneau.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_poles = N360_Types::liste( 'nc_service', array( 'numberposts' => 12 ) );
$n360_ici   = get_the_ID();
if ( ! $n360_poles ) {
	return;
}
?>
<section class="n360-voisins">
	<div class="n360-cadre n360-voisins__grille">
		<div class="n360-anneau n360-anneau--petit"><?php echo N360_Medias::anneau( $n360_poles, $n360_ici ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<div>
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<ul class="n360-voisins__liste">
				<?php foreach ( $n360_poles as $n360_p ) : ?>
					<?php if ( $n360_p->ID !== $n360_ici ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $n360_p ) ); ?>"><?php echo esc_html( $n360_p->post_title ); ?></a></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
