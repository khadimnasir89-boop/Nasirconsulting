<?php
/**
 * Le téléphone du client, étape par étape. Sur grand écran, le téléphone reste en place et
 * change d'écran pendant que les étapes défilent (assets/js/theme.js). Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;

$nrt_shots = array(
	array( 'client-plats.webp', 'La liste des plats en photo, avec leur prix et un bouton pour les ajouter', 'new' ),
	array( 'client-fiche.webp', 'La fiche d’un plat avec la précision « Sans piment »', 'ink' ),
	array( 'client-suivi.webp', 'Le suivi de commande, sur fond rouge, avec le mot « En cuisine »', 'kitchen' ),
	array( 'client-paiement.webp', 'Le montant à payer et le choix entre Wave, Orange Money, Mixx by Yas et espèces', 'served' ),
);
?>
<section class="sec client" id="client">
	<div class="wrap sec-head">
		<h2><?php echo esc_html( $s['title'] ); ?></h2>
		<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
	</div>
	<div class="film">
		<ol class="film-steps">
			<?php foreach ( $s['points'] as $nrt_i => $nrt_p ) : ?>
				<?php $nrt_shot = isset( $nrt_shots[ $nrt_i ] ) ? $nrt_shots[ $nrt_i ] : null; ?>
			<li<?php echo $nrt_shot ? ' data-state="' . esc_attr( $nrt_shot[2] ) . '"' : ''; ?>>
				<div>
					<h3><?php echo esc_html( $nrt_p['title'] ); ?></h3>
					<p><?php echo esc_html( $nrt_p['text'] ); ?></p>
				</div>
				<?php if ( $nrt_shot ) : ?><div class="phone"><?php nrt_section_image( $s[ 'screen_' . ( $nrt_i + 1 ) ] ) || nrt_shot( $nrt_shot[0], $nrt_shot[1], 390, 780 ); ?></div><?php endif; ?>
			</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
