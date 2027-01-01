<?php
/**
 * Le menu et les prix : l'écran sort du cadre à gauche. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec carte side side-left" id="carte">
	<div class="wrap">
		<div class="side-text">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="shot<?php echo nrt_has_video( $s ) ? ' has-video' : ''; ?>">
			<?php
			if ( ! nrt_section_media( $s ) ) {
				nrt_shot( 'gerant-menu.webp', 'L’écran du gérant pour changer les plats, les prix et la disponibilité', 1366, 820, array( 'gerant-menu-tel.webp', 390, 640 ) );
			}
			?>
		</div>
	</div>
</section>
