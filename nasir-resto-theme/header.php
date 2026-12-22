<?php
/**
 * En-tête du site.
 */

defined( 'ABSPATH' ) || exit;

$nrt_login = nrt_login_url();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#contenu">Aller au contenu</a>
<?php if ( ! nrt_elementor_location( 'header' ) ) : ?>
<header class="site-head">
	<div class="wrap">
		<?php nrt_brand(); ?>
		<button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-nav">Menu</button>
		<nav class="site-nav" id="site-nav" aria-label="Menu principal">
			<?php wp_nav_menu( array( 'theme_location' => 'principal', 'container' => false, 'menu_class' => 'menu', 'depth' => 2, 'fallback_cb' => 'nrt_default_menu' ) ); ?>
			<?php if ( $nrt_login ) : ?><a class="btn btn-line" href="<?php echo esc_url( $nrt_login ); ?>">Espace restaurant</a><?php endif; ?>
		</nav>
	</div>
</header>
<?php endif; ?>
<main id="contenu">
