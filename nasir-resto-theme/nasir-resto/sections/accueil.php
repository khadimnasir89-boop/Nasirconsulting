<?php
/**
 * Accueil : une photo de table, le titre et le menu sur un téléphone. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec hero" id="accueil">
	<div class="hero-photo">
		<?php
		if ( ! nrt_section_image( $s['image'] ) ) {
			nrt_photo( 'table.webp', 1600, 1000 );
		}
		?>
	</div>
	<div class="wrap">
		<div class="hero-text">
			<h1><?php echo esc_html( $s['title'] ); ?></h1>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
			<?php if ( $s['button'] && $s['link'] ) : ?><p><a class="btn btn-light" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a></p><?php endif; ?>
		</div>
		<div class="phone"><?php nrt_section_image( $s['screen'] ) || nrt_shot( 'client-menu.webp', 'Le menu d’un restaurant sur le téléphone du client : photo de la maison, catégories et plats conseillés', 390, 780, array(), true ); ?></div>
	</div>
</section>
