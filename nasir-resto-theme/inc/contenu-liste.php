<?php
/**
 * Liste d'articles : blog, archives, recherche.
 */

defined( 'ABSPATH' ) || exit;

if ( is_search() ) {
	$nrt_title = 'Résultats pour « ' . get_search_query( false ) . ' »';
} elseif ( is_archive() ) {
	$nrt_title = wp_strip_all_tags( get_the_archive_title() );
} else {
	$nrt_blog  = (int) get_option( 'page_for_posts' );
	$nrt_title = $nrt_blog ? get_the_title( $nrt_blog ) : 'Actualités';
}
?>
<header class="page-head"><div class="wrap">
	<h1><?php echo esc_html( $nrt_title ); ?></h1>
	<?php if ( is_archive() && get_the_archive_description() ) : ?><div class="lead"><?php echo wp_kses_post( get_the_archive_description() ); ?></div><?php endif; ?>
</div></header>
<div class="wrap">
	<?php if ( have_posts() ) : ?>
	<ul class="posts">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
		<li <?php post_class(); ?>>
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
			<div>
				<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php the_excerpt(); ?>
			</div>
			<?php if ( has_post_thumbnail() ) : ?><a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'medium' ); ?></a><?php endif; ?>
		</li>
		<?php endwhile; ?>
	</ul>
	<?php the_posts_pagination( array( 'prev_text' => 'Page précédente', 'next_text' => 'Page suivante', 'mid_size' => 1 ) ); ?>
	<?php else : ?>
	<div class="empty">
		<p><?php echo is_search() ? 'Aucun article ne correspond. Essayez un autre mot.' : 'Aucun article pour le moment.'; ?></p>
		<?php get_search_form(); ?>
	</div>
	<?php endif; ?>
</div>
