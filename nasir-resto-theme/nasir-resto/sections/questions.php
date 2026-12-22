<?php
/**
 * Les questions fréquentes. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="sec questions" id="questions">
	<div class="wrap">
		<h2><?php echo esc_html( $s['title'] ); ?></h2>
		<div>
			<?php foreach ( $s['points'] as $nrt_p ) : ?>
			<details><summary><?php echo esc_html( $nrt_p['title'] ); ?></summary><p><?php echo esc_html( $nrt_p['text'] ); ?></p></details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
