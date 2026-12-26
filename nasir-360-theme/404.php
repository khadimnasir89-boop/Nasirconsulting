<?php
/**
 * Page introuvable.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<header class="n360t-tete n360t-cadre">
	<?php n360t_enseigne( "Cette adresse\nn’existe plus" ); ?>
	<p class="n360t-chapo">La page a peut-être changé de place. Cherchez-la par un mot, ou repartez d’ici.</p>
	<?php get_search_form(); ?>
	<ul class="n360t-reperes">
		<?php
		foreach ( array( 'nos-services', 'solutions', 'tarifs', 'nos-realisations', 'films', 'blog', 'contact' ) as $n360t_slug ) :
			$n360t_p = get_page_by_path( $n360t_slug );
			if ( $n360t_p ) :
				?>
				<li><a href="<?php echo esc_url( get_permalink( $n360t_p ) ); ?>"><?php echo esc_html( get_the_title( $n360t_p ) ); ?></a></li>
				<?php
			endif;
		endforeach;
		?>
	</ul>
</header>
<?php
get_footer();
