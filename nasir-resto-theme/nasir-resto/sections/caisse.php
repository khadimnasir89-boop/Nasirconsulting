<?php
/**
 * La caisse du jour. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec caisse" id="caisse">
	<div class="wrap">
		<div class="side-text">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="shot<?php echo nrt_has_video( $s ) ? ' has-video' : ''; ?>">
			<?php
			if ( ! nrt_section_media( $s ) ) {
				nrt_shot( 'gerant-caisse.webp', 'La caisse : total encaissé, moyens de paiement, commandes par heure et plats les plus commandés', 1366, 820, array( 'gerant-caisse-tel.webp', 390, 760 ) );
			}
			?>
		</div>
	</div>
</section>
