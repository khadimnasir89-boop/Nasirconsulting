<?php
/**
 * Le téléphone du client : trois écrans réels de l'application. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;

$nrt_shots = array(
	array( 'client-menu.webp', 'Le menu d’un restaurant sur un téléphone, avec le bouton pour ajouter un plat' ),
	array( 'client-suivi.webp', 'Le suivi de commande, sur fond rouge, avec le mot « En cuisine »' ),
	array( 'client-paiement.webp', 'Le montant à payer et le choix entre Wave, Orange Money, Mixx by Yas et espèces' ),
);
?>
<section class="sec client" id="client">
	<div class="wrap">
		<header class="sec-head">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</header>
		<ol class="phones">
			<?php foreach ( $s['points'] as $nrt_i => $nrt_p ) : ?>
			<li>
				<h3><?php echo esc_html( $nrt_p['title'] ); ?></h3>
				<p><?php echo esc_html( $nrt_p['text'] ); ?></p>
				<?php if ( isset( $nrt_shots[ $nrt_i ] ) ) : ?><div class="phone"><?php nrt_shot( $nrt_shots[ $nrt_i ][0], $nrt_shots[ $nrt_i ][1], 390, 700 ); ?></div><?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
