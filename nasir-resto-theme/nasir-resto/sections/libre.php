<?php
/**
 * Section ajoutée par l'administrateur : texte, bouton, image ou vidéo. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;

$nrt_media = $s['image'] || nrt_has_video( $s );
?>
<section class="sec libre fond-<?php echo esc_attr( $s['background'] ); ?> libre-<?php echo esc_attr( $nrt_media ? $s['place'] : 'seul' ); ?>" id="<?php echo esc_attr( $s['name'] ); ?>">
	<div class="wrap">
		<div class="side-text">
			<h2><?php echo esc_html( $s['title'] ); ?></h2>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo nl2br( esc_html( $s['text'] ) ); ?></p><?php endif; ?>
			<?php if ( $s['button'] && $s['link'] ) : ?><a class="btn<?php echo in_array( $s['background'], array( 'bleu', 'nuit' ), true ) ? ' btn-light' : ''; ?>" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a><?php endif; ?>
		</div>
		<?php if ( $nrt_media ) : ?><div class="shot<?php echo nrt_has_video( $s ) ? ' has-video' : ''; ?>"><?php nrt_section_media( $s ); ?></div><?php endif; ?>
	</div>
</section>
