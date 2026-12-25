<?php
/**
 * Missions détaillées : pour chaque référence, le rôle exact, les supports et la période.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_missions = array_filter(
	N360_Types::liste( 'nc_partner' ),
	function ( $p ) {
		return (bool) n360_champ( $p->ID, 'role' );
	}
);
if ( ! $n360_missions ) {
	return;
}
?>
<section class="n360-bloc-s n360-missions">
	<div class="n360-cadre">
		<div class="n360-tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<ul class="n360-missions__liste">
			<?php
			foreach ( $n360_missions as $n360_m ) :
				$n360_periode  = n360_champ( $n360_m->ID, 'periode' );
				$n360_supports = n360_champ( $n360_m->ID, 'supports' );
				?>
				<li>
					<div class="n360-missions__logo"><?php echo get_the_post_thumbnail( $n360_m, 'medium', array( 'alt' => '', 'sizes' => '220px' ) ); ?></div>
					<h3><?php echo esc_html( $n360_m->post_title ); ?></h3>
					<p><?php echo esc_html( n360_champ( $n360_m->ID, 'role' ) ); ?></p>
					<?php if ( $n360_supports || $n360_periode ) : ?>
						<dl>
							<?php if ( $n360_supports ) : ?>
								<div><dt>Supports</dt><dd><?php echo esc_html( $n360_supports ); ?></dd></div>
							<?php endif; ?>
							<?php if ( $n360_periode ) : ?>
								<div><dt>Période</dt><dd><?php echo esc_html( $n360_periode ); ?></dd></div>
							<?php endif; ?>
						</dl>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
