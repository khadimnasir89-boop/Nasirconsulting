<?php
/**
 * L'écran du restaurant. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec gerant" id="gerant">
	<div class="wrap">
		<header class="sec-head">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</header>
		<div class="shot">
			<?php
			if ( ! nrt_section_image( $s['image'] ) ) {
				nrt_shot( 'gerant-commandes.webp', 'L’écran des commandes : quatre colonnes, nouvelles, en cuisine, prêtes à servir et servies', 1366, 768, array( 'gerant-commandes-tel.webp', 390, 560 ) );
			}
			?>
		</div>
		<?php if ( $s['points'] ) : ?>
		<dl class="facts">
			<?php foreach ( $s['points'] as $nrt_p ) : ?>
			<div><dt><?php echo esc_html( $nrt_p['title'] ); ?></dt><dd><?php echo esc_html( $nrt_p['text'] ); ?></dd></div>
			<?php endforeach; ?>
		</dl>
		<?php endif; ?>
	</div>
</section>
