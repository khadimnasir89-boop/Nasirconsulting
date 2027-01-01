<?php
/**
 * L'écran de la cuisine : il sort du cadre à droite. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec cuisine side" id="cuisine">
	<div class="wrap">
		<div class="side-text">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="shot<?php echo nrt_has_video( $s ) ? ' has-video' : ''; ?>">
			<?php
			if ( ! nrt_section_media( $s ) ) {
				nrt_shot( 'gerant-cuisine.webp', 'L’écran de la cuisine sur fond noir : trois commandes à préparer, avec leur temps d’attente', 1366, 820, array( 'gerant-cuisine-tel.webp', 390, 640 ) );
			}
			?>
		</div>
	</div>
</section>
