<?php
/**
 * Résultats de recherche.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
global $wp_query;
$n360t_n = (int) $wp_query->found_posts;
?>
<header class="n360t-tete n360t-cadre">
	<?php n360t_fil(); ?>
	<h1 class="n360t-article__titre"><?php echo $n360t_n ? esc_html( sprintf( '%d %s pour « %s »', $n360t_n, $n360t_n > 1 ? 'résultats' : 'résultat', get_search_query( false ) ) ) : esc_html( sprintf( 'Rien trouvé pour « %s »', get_search_query( false ) ) ); ?></h1>
	<?php get_search_form(); ?>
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
		<p class="n360t-chapo">Essayez avec un mot plus court, ou <a href="<?php echo esc_url( n360t_contact() ); ?>">posez-nous directement la question</a>.</p>
	<?php endif; ?>
</div>
<?php
get_footer();
