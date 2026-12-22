<?php
/**
 * La table de démonstration : une vraie carte de table, avec un QR code qui marche. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;

wp_enqueue_script( 'nresto-qrcode' );
?>
<section class="sec essai" id="essai">
	<div class="wrap">
		<div>
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
			<?php if ( $s['button'] ) : ?><p><a class="btn btn-ink" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a></p><?php endif; ?>
		</div>
		<div class="card">
			<p><?php echo esc_html( $s['demo']['restaurant'] ); ?></p>
			<p class="card-table"><?php echo esc_html( $s['demo']['table'] ); ?></p>
			<div class="qr" data-qr="<?php echo esc_url( $s['demo']['url'] ); ?>" role="img" aria-label="QR code de la table de démonstration"></div>
			<p><strong>Scannez pour commander</strong></p>
		</div>
	</div>
</section>
