<?php
/**
 * Listes d'articles : modèle de repli.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<header class="n360t-tete n360t-cadre">
	<?php n360t_fil(); ?>
	<?php n360t_enseigne( is_archive() ? n360t_couper( wp_strip_all_tags( get_the_archive_title() ), 2 ) : get_bloginfo( 'name' ) ); ?>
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
		<p class="n360t-chapo">Aucun contenu pour le moment.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
