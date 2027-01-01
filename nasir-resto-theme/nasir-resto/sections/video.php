<?php
/**
 * La vidéo. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec video" id="video">
	<div class="wrap">
		<div class="sec-head">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="shot has-video"><?php nrt_section_media( $s ); ?></div>
	</div>
</section>
