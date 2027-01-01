<?php
/**
 * Section du site quand le thème n'a pas de mise en page pour elle. Variable : $s.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="nresto-section" id="<?php echo esc_attr( $s['name'] ); ?>">
	<h2><?php echo esc_html( $s['title'] ); ?></h2>
	<?php if ( $s['text'] ) : ?><p><?php echo nl2br( esc_html( $s['text'] ) ); ?></p><?php endif; ?>
	<?php
	if ( ! NResto_Video::render( $s['video'], (int) $s['image'], $s['title'] ) && $s['image'] ) {
		echo wp_get_attachment_image( (int) $s['image'], 'large' );
	}
	?>
	<?php foreach ( $s['points'] as $nresto_p ) : ?>
	<h3><?php echo esc_html( $nresto_p['title'] ); ?></h3>
	<p><?php echo esc_html( $nresto_p['text'] ); ?></p>
	<?php endforeach; ?>
	<?php if ( $s['button'] && $s['link'] ) : ?><p><a class="wp-element-button" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a></p><?php endif; ?>
</section>
