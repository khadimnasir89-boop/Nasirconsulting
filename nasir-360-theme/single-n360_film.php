<?php
/**
 * Un film : le lecteur, l'histoire, puis le texte affiché à l'écran.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	if ( n360t_construit() || ! class_exists( 'N360_Medias' ) ) :
		the_content();
	else :
		$n360t_id      = get_the_ID();
		$n360t_f       = N360_Medias::film( $n360t_id );
		$n360t_affiche = $n360t_f['affiche'] ? (string) wp_get_attachment_image_url( $n360t_f['affiche'], 'full' ) : '';
		$n360t_texte   = n360_lignes( n360_champ( $n360t_id, 'transcription' ) );
		$n360t_projet  = n360_champ( $n360t_id, 'projet' );
		$n360t_projet  = $n360t_projet ? get_page_by_path( $n360t_projet, OBJECT, 'nc_project' ) : null;
		$n360t_boucle  = $n360t_f['boucle'] ? (string) wp_get_attachment_url( $n360t_f['boucle'] ) : '';
		$n360t_format  = array( '9:16' => 'haut', '16:9' => 'large', '1:1' => 'carre' );
		?>
		<article <?php post_class( 'n360t-film' ); ?>>
			<div class="n360t-cadre n360t-film__grille n360t-film__grille--<?php echo esc_attr( $n360t_format[ $n360t_f['format'] ] ); ?>">
				<div class="n360t-film__lecteur">
					<?php if ( $n360t_f['youtube'] ) : ?>
						<iframe src="<?php echo esc_url( 'https://www.youtube-nocookie.com/embed/' . $n360t_f['youtube'] . '?rel=0' ); ?>" title="<?php echo esc_attr( get_the_title() ); ?>" loading="lazy" allow="encrypted-media; fullscreen" allowfullscreen></iframe>
					<?php elseif ( $n360t_f['url'] ) : ?>
						<video src="<?php echo esc_url( $n360t_f['url'] ); ?>" poster="<?php echo esc_url( $n360t_affiche ); ?>" controls playsinline preload="none"></video>
					<?php elseif ( $n360t_boucle ) : ?>
						<video src="<?php echo esc_url( $n360t_boucle ); ?>" poster="<?php echo esc_url( $n360t_affiche ); ?>" controls loop muted playsinline preload="none"></video>
					<?php else : ?>
						<?php the_post_thumbnail( 'full' ); ?>
					<?php endif; ?>
				</div>
				<div class="n360t-film__texte">
					<?php n360t_fil(); ?>
					<h1><?php the_title(); ?></h1>
					<p class="n360t-chapo"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<div class="n360-corps"><?php the_content(); ?></div>
					<?php if ( $n360t_texte ) : ?>
						<details class="n360t-film__transcription">
							<summary>Lire le texte du film</summary>
							<ul><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360t_texte ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
						</details>
					<?php endif; ?>
					<p class="n360t-film__liens">
						<a class="n360t-bouton" href="<?php echo esc_url( n360t_contact() ); ?>">Parler de mon film</a>
						<?php if ( $n360t_projet && 'publish' === $n360t_projet->post_status ) : ?>
							<a class="n360t-lien" href="<?php echo esc_url( get_permalink( $n360t_projet ) ); ?>">Voir le projet <?php echo esc_html( $n360t_projet->post_title ); ?></a>
						<?php endif; ?>
						<?php if ( $n360t_f['large'] ) : ?>
							<a class="n360t-lien" href="<?php echo esc_url( $n360t_f['large'] ); ?>" <?php echo N360_Medias::donnees_film( $n360t_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Voir en grand écran</a>
						<?php endif; ?>
					</p>
				</div>
			</div>
		</article>
		<?php
		$n360t_autres = wp_list_pluck( N360_Types::liste( 'n360_film', array( 'exclude' => array( $n360t_id ) ) ), 'ID' ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams -- Liste courte.
		if ( $n360t_autres ) {
			n360t_section( 'films', array( 'titre' => "Un autre\nfilm", 'intro' => '', 'choix' => $n360t_autres ) );
		}
		n360t_section( 'appel' );
	endif;
endwhile;
get_footer();
