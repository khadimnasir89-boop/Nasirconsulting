<?php
/**
 * Section du site quand le thème n'a pas de mise en page pour elle. Variable : $s.
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="nresto-section">
	<h2><?php echo esc_html( $s['title'] ); ?></h2>
	<?php if ( $s['text'] ) : ?><p><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
	<?php foreach ( $s['points'] as $nresto_p ) : ?>
	<h3><?php echo esc_html( $nresto_p['title'] ); ?></h3>
	<p><?php echo esc_html( $nresto_p['text'] ); ?></p>
	<?php endforeach; ?>
	<?php if ( $s['button'] && $s['link'] ) : ?><p><a class="wp-element-button" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a></p><?php endif; ?>
</section>
