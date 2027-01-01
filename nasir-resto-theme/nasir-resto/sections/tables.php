<?php
/**
 * Les cartes QR à imprimer. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec tables" id="tables">
	<div class="wrap">
		<div class="side-text">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
		</div>
		<div class="shot<?php echo nrt_has_video( $s ) ? ' has-video' : ''; ?>">
			<?php
			if ( ! nrt_section_media( $s ) ) {
				nrt_shot( 'cartes.webp', 'Trois cartes de table imprimées, chacune avec le nom du restaurant, le numéro de la table et son QR code', 1500, 700 );
			}
			?>
		</div>
	</div>
</section>
