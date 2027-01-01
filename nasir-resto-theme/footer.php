<?php
/**
 * Pied de page.
 */

defined( 'ABSPATH' ) || exit;

$nrt_phone   = nrt_contact( 'phone' );
$nrt_email   = nrt_contact( 'email' );
$nrt_address = nrt_contact( 'address' );
$nrt_login   = nrt_login_url();
?>
</main>
<?php if ( ! nrt_elementor_location( 'footer' ) ) : ?>
<footer class="site-foot">
	<?php if ( is_active_sidebar( 'nrt-pied' ) ) : ?>
	<div class="wrap foot-widgets"><?php dynamic_sidebar( 'nrt-pied' ); ?></div>
	<?php endif; ?>
	<div class="wrap">
		<p class="foot-by">
			<span>Une application de</span>
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/nasir-consulting.png' ); ?>" alt="Nasir Consulting" width="172" height="96" loading="lazy">
		</p>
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
		<p class="legal">© <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
	</div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
