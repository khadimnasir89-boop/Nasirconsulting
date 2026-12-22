<?php
/**
 * La demande de démonstration. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;

$nrt_phone = nrt_contact( 'phone' );
$nrt_email = nrt_contact( 'email' );
?>
<section class="sec contact" id="contact">
	<div class="wrap">
		<div>
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="ways">
			<?php if ( $s['button'] && $s['link'] ) : ?><a class="btn btn-light" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a><?php endif; ?>
			<?php if ( $nrt_phone ) : ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $nrt_phone ) ); ?>">Appeler le <?php echo esc_html( $nrt_phone ); ?></a><?php endif; ?>
			<?php if ( $nrt_email ) : ?><a href="<?php echo esc_url( 'mailto:' . $nrt_email ); ?>"><?php echo esc_html( $nrt_email ); ?></a><?php endif; ?>
		</div>
	</div>
</section>
