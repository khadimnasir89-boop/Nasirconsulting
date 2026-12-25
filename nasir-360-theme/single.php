<?php
/**
 * Article.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	if ( n360t_construit() ) :
		the_content();
	else :
		?>
		<article <?php post_class( 'n360t-article' ); ?>>
			<header class="n360t-tete n360t-cadre">
				<?php n360t_fil(); ?>
				<h1 class="n360t-article__titre"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="n360t-chapo"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<p class="n360t-article__infos">Publié le <time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>, <?php echo esc_html( n360t_lecture( get_the_ID() ) ); ?></p>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="n360t-cadre n360t-article__image"><?php the_post_thumbnail( 'full', array( 'loading' => 'eager' ) ); ?></div>
			<?php endif; ?>
			<div class="n360t-cadre"><div class="n360-corps">
				<?php
				the_content();
				wp_link_pages();
				?>
			</div></div>
		</article>
		<?php
		$n360t_autres = get_posts( array( 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ) ) );
		if ( $n360t_autres ) :
			?>
			<section class="n360t-suite">
				<div class="n360t-cadre">
					<?php n360t_enseigne( "À lire\nensuite", array( 'balise' => 'h2', 'classe' => 'n360t-suite__titre' ) ); ?>
					<ul class="n360t-entrees">
						<?php
						foreach ( $n360t_autres as $post ) : // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Nécessaire à setup_postdata.
							setup_postdata( $post );
							n360t_extrait( 'h3' );
						endforeach;
						wp_reset_postdata();
						?>
					</ul>
				</div>
			</section>
			<?php
		endif;
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		n360t_section( 'appel' );
	endif;
endwhile;
get_footer();
