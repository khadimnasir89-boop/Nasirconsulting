<?php
/**
 * Le blog.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
$n360t_page = (int) get_option( 'page_for_posts' );
$n360t_mot  = $n360t_page ? get_post_field( 'post_excerpt', $n360t_page ) : '';
?>
<header class="n360t-tete n360t-cadre">
	<?php n360t_fil(); ?>
	<?php n360t_enseigne( "Conseils et retours\nd’expérience" ); ?>
	<p class="n360t-chapo"><?php echo esc_html( $n360t_mot ? $n360t_mot : 'Sites internet, réseaux sociaux, référencement : ce que nos projets nous apprennent, avec des exemples d’ici.' ); ?></p>
</header>
<div class="n360t-cadre">
	<?php if ( have_posts() ) : ?>
		<ul class="n360t-entrees">
			<?php
			while ( have_posts() ) :
				the_post();
				n360t_extrait();
			endwhile;
			?>
		</ul>
		<?php n360t_pagination(); ?>
	<?php else : ?>
		<p>Le premier article arrive bientôt.</p>
	<?php endif; ?>
</div>
<?php
n360t_section( 'appel' );
get_footer();
