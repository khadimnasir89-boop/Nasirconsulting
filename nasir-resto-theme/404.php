<?php
/**
 * Page introuvable.
 */

defined( 'ABSPATH' ) || exit;

get_header();
if ( ! nrt_elementor_location( 'single' ) ) :
	?>
<section class="lost">
	<div class="wrap">
		<h1>Page introuvable</h1>
		<p class="lead">L’adresse a changé ou contient une erreur. Si vous avez scanné un QR code à table, scannez-le à nouveau ou demandez à un serveur.</p>
		<p><a class="btn btn-light" href="<?php echo esc_url( home_url( '/' ) ); ?>">Aller à l’accueil</a></p>
	</div>
</section>
	<?php
endif;
get_footer();
