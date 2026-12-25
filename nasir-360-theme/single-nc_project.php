<?php
/**
 * Une réalisation : la page prend la couleur du client.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
while ( have_posts() ) :
	the_post();
	if ( n360t_construit() || ! function_exists( 'n360_champ' ) ) :
		the_content();
	else :
		$n360t_id     = get_the_ID();
		$n360t_fond   = sanitize_hex_color( (string) n360_champ( $n360t_id, 'couleur' ) );
		$n360t_fond   = $n360t_fond ? $n360t_fond : '#2D3A8C';
		$n360t_clair  = N360_Medias::est_clair( $n360t_fond );
		$n360t_cadre  = n360_champ( $n360t_id, 'cadrage' );
		$n360t_grande = (int) n360_champ( $n360t_id, 'grande' );
		$n360t_site   = n360_champ( $n360t_id, 'site' );
		$n360t_film   = n360_champ( $n360t_id, 'film' );
		$n360t_film   = $n360t_film ? get_page_by_path( $n360t_film, OBJECT, 'n360_film' ) : null;
		$n360t_missions  = n360_lignes( n360_champ( $n360t_id, 'missions' ) );
		$n360t_objectifs = n360_lignes( n360_champ( $n360t_id, 'objectifs' ) );
		$n360t_services  = array();
		foreach ( n360_lignes( n360_champ( $n360t_id, 'services' ) ) as $n360t_slug ) {
			$n360t_s = get_page_by_path( $n360t_slug, OBJECT, 'nc_service' );
			if ( $n360t_s && 'publish' === $n360t_s->post_status ) {
				$n360t_services[] = '<a href="' . esc_url( get_permalink( $n360t_s ) ) . '">' . esc_html( $n360t_s->post_title ) . '</a>';
			}
		}
		?>
		<article <?php post_class( 'n360t-projet' . ( $n360t_clair ? ' est-clair' : '' ) ); ?> style="--c:<?php echo esc_attr( $n360t_fond ); ?>">
			<header class="n360t-projet__tete">
				<div class="n360t-cadre">
					<?php n360t_fil(); ?>
					<?php n360t_enseigne( n360t_couper( get_the_title(), mb_strlen( get_the_title() ) > 11 ? 2 : 1 ), array( 'hauteur' => 1 ) ); ?>
					<div class="n360t-projet__intro">
						<p class="n360t-chapo"><?php echo esc_html( get_the_excerpt() ); ?></p>
						<?php if ( $n360t_site ) : ?>
							<a class="n360t-bouton n360t-bouton--fond" href="<?php echo esc_url( $n360t_site ); ?>" target="_blank" rel="noopener">Voir le site<span class="screen-reader-text"> de <?php the_title(); ?>, nouvel onglet</span></a>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( $n360t_grande ) : ?>
					<div class="n360t-cadre n360t-projet__visuel n360t-projet__visuel--<?php echo esc_attr( $n360t_cadre ? $n360t_cadre : 'site' ); ?>">
						<?php echo wp_get_attachment_image( $n360t_grande, 'full', false, array( 'sizes' => '(max-width: 1560px) 94vw, 1520px', 'loading' => 'eager' ) ); ?>
					</div>
				<?php elseif ( has_post_thumbnail() ) : ?>
					<div class="n360t-cadre n360t-projet__logo"><?php the_post_thumbnail( 'full', array( 'loading' => 'eager' ) ); ?></div>
				<?php endif; ?>
			</header>
			<div class="n360t-cadre n360t-projet__corps">
				<div class="n360t-projet__texte">
					<div class="n360-corps"><?php the_content(); ?></div>
					<?php if ( $n360t_objectifs ) : ?>
						<h2>Objectifs</h2>
						<ul class="n360t-arcs"><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360t_objectifs ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
					<?php endif; ?>
				</div>
				<dl class="n360t-projet__fiche">
					<?php if ( n360_champ( $n360t_id, 'client' ) ) : ?>
						<div><dt>Client</dt><dd><?php echo esc_html( n360_champ( $n360t_id, 'client' ) ); ?></dd></div>
					<?php endif; ?>
					<?php if ( $n360t_missions ) : ?>
						<div><dt>Missions</dt><dd><ul><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360t_missions ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul></dd></div>
					<?php endif; ?>
					<?php if ( $n360t_services ) : ?>
						<div><dt>Services</dt><dd><ul><li><?php echo implode( '</li><li>', $n360t_services ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé plus haut. ?></li></ul></dd></div>
					<?php endif; ?>
					<?php if ( n360_champ( $n360t_id, 'annee' ) ) : ?>
						<div><dt>Date</dt><dd><?php echo esc_html( n360_champ( $n360t_id, 'annee' ) ); ?></dd></div>
					<?php endif; ?>
				</dl>
			</div>
			<?php if ( $n360t_film && 'publish' === $n360t_film->post_status ) : ?>
				<section class="n360-bloc-s n360t-projet__film">
					<div class="n360t-cadre">
						<?php n360t_enseigne( "Le film\ndu projet", array( 'balise' => 'h2', 'hauteur' => 1 ) ); ?>
						<ul><?php echo N360_Medias::carte_film( $n360t_film, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?></ul>
					</div>
				</section>
			<?php endif; ?>
		</article>
		<?php
		// Les deux réalisations suivantes, dans l'ordre du site.
		$n360t_tous  = N360_Types::liste( 'nc_project' );
		$n360t_place = array_search( $n360t_id, wp_list_pluck( $n360t_tous, 'ID' ), true );
		$n360t_apres = array();
		for ( $n360t_i = 1; $n360t_i <= 2 && count( $n360t_tous ) > $n360t_i; $n360t_i++ ) {
			$n360t_apres[] = $n360t_tous[ ( (int) $n360t_place + $n360t_i ) % count( $n360t_tous ) ];
		}
		if ( $n360t_apres ) :
			?>
			<nav class="n360-bloc-s n360t-apres" aria-label="Autres réalisations">
				<div class="n360t-cadre">
				<ul class="n360-mur est-filtre">
					<?php
					foreach ( $n360t_apres as $n360t_p ) {
						echo N360_Medias::tuile_projet( $n360t_p ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction.
					}
					?>
				</ul>
				</div>
			</nav>
			<?php
		endif;
		n360t_section( 'appel' );
	endif;
endwhile;
get_footer();
