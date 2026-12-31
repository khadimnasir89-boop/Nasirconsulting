<?php
/**
 * Le paiement. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec paiement" id="paiement">
	<div class="wrap">
		<div class="sec-head">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="pay">
			<div class="pay-card">
				<p><span>À payer</span><span>10&nbsp;500&nbsp;FCFA</span></p>
				<ul>
					<li class="op-wave">Wave</li>
					<li class="op-orange">Orange Money</li>
					<li class="op-free">Mixx by Yas</li>
					<li class="op-cash">Espèces</li>
				</ul>
			</div>
			<dl class="rows">
				<?php foreach ( $s['points'] as $nrt_p ) : ?>
				<div><dt><?php echo esc_html( $nrt_p['title'] ); ?></dt><dd><?php echo esc_html( $nrt_p['text'] ); ?></dd></div>
				<?php endforeach; ?>
			</dl>
		</div>
	</div>
</section>
