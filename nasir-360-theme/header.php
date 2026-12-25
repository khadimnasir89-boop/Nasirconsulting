<?php
/**
 * En-tête du site.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'n360t' ); ?>>
<?php wp_body_open(); ?>
<a class="n360t-aller" href="#contenu">Aller au contenu</a>
<?php if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'header' ) ) : ?>
<header class="n360t-entete" data-entete>
	<div class="n360t-cadre n360t-entete__rang">
		<?php n360t_logo(); ?>
		<button type="button" class="n360t-ouvrir" aria-expanded="false" aria-controls="n360t-menu" data-ouvrir><span data-ouvrir-texte>Menu</span></button>
		<nav class="n360t-menu" id="n360t-menu" aria-label="Menu principal">
			<?php n360t_menu_principal(); ?>
			<a class="n360t-bouton n360t-menu__devis" href="<?php echo esc_url( n360t_contact() ); ?>" data-devis-suivi>Demander un devis</a>
		</nav>
	</div>
</header>
<?php endif; ?>
<main id="contenu" class="n360t-contenu" tabindex="-1">
