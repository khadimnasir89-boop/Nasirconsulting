<?php
/**
 * Le menu et les prix. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec carte" id="carte">
	<div class="wrap">
		<div>
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="shot">
			<?php
			if ( ! nrt_section_image( $s['image'] ) ) {
				nrt_shot( 'gerant-menu.webp', 'L’écran du gérant pour changer les plats, les prix et la disponibilité', 900, 734, array( 'gerant-menu-tel.webp', 390, 560 ) );
			}
			?>
		</div>
	</div>
</section>
