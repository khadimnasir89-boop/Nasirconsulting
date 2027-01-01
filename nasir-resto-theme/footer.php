<?php
/**
 * Pied de page.
 */

defined( 'ABSPATH' ) || exit;

$nrt_phone   = nrt_contact( 'phone' );
$nrt_email   = nrt_contact( 'email' );
$nrt_address = nrt_contact( 'address' );
$nrt_signature = nrt_core() ? trim( (string) nrt_contact( 'signature' ) ) : 'Une application de';
$nrt_social  = array_filter( array( 'Facebook' => nrt_contact( 'facebook' ), 'Instagram' => nrt_contact( 'instagram' ), 'TikTok' => nrt_contact( 'tiktok' ), 'YouTube' => nrt_contact( 'youtube' ), 'LinkedIn' => nrt_contact( 'linkedin' ) ) );
$nrt_login   = nrt_login_url();
?>
</main>
<?php if ( ! nrt_elementor_location( 'footer' ) ) : ?>
<footer class="site-foot">
	<?php if ( is_active_sidebar( 'nrt-pied' ) ) : ?>
	<div class="wrap foot-widgets"><?php dynamic_sidebar( 'nrt-pied' ); ?></div>
	<?php endif; ?>
	<div class="wrap">
		<div class="foot-by">
			<?php if ( '' !== $nrt_signature ) : ?>
			<span><?php echo esc_html( $nrt_signature ); ?></span>
				<?php if ( ! nrt_section_image( nrt_contact( 'signature_image' ) ) ) : ?>
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/nasir-consulting.png' ); ?>" alt="Nasir Consulting" width="172" height="96" loading="lazy">
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php if ( $nrt_phone || $nrt_email || $nrt_address ) : ?>
		<address>
			<?php if ( $nrt_phone ) : ?><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $nrt_phone ) ); ?>"><?php echo esc_html( $nrt_phone ); ?></a><?php endif; ?>
			<?php if ( $nrt_email ) : ?><a href="<?php echo esc_url( 'mailto:' . $nrt_email ); ?>"><?php echo esc_html( $nrt_email ); ?></a><?php endif; ?>
			<?php if ( $nrt_address ) : ?><span><?php echo nl2br( esc_html( $nrt_address ) ); ?></span><?php endif; ?>
		</address>
		<?php endif; ?>
		<nav aria-label="Pied de page">
			<?php wp_nav_menu( array( 'theme_location' => 'pied', 'container' => false, 'menu_class' => 'menu', 'depth' => 1, 'fallback_cb' => 'nrt_default_menu' ) ); ?>
			<?php if ( $nrt_login ) : ?><a href="<?php echo esc_url( $nrt_login ); ?>">Espace restaurant</a><?php endif; ?>
		</nav>
		<?php if ( $nrt_social ) : ?>
		<ul class="foot-social" aria-label="Réseaux sociaux">
			<?php foreach ( $nrt_social as $nrt_name => $nrt_url ) : ?><li><a href="<?php echo esc_url( $nrt_url ); ?>"><?php echo esc_html( $nrt_name ); ?></a></li><?php endforeach; ?>
		</ul>
		<?php endif; ?>
		<p class="legal">© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
