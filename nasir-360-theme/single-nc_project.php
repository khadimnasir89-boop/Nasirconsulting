<?php
/**
 * Une réalisation, racontée comme une étude de cas. La page prend la couleur du client.
 *
 * L'ordre ne change pas d'un projet à l'autre : le défi, la réflexion, la réponse, les livrables,
 * les résultats, puis le témoignage. Une partie sans contenu n'est pas affichée.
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
		$n360t_mot    = n360_champ( $n360t_id, 'temoignage' );
		$n360t_mot    = $n360t_mot ? get_page_by_path( $n360t_mot, OBJECT, 'nc_testimonial' ) : null;
		$n360t_missions   = n360_lignes( n360_champ( $n360t_id, 'missions' ) );
		$n360t_objectifs  = n360_lignes( n360_champ( $n360t_id, 'objectifs' ) );
		$n360t_livrables  = array_filter(
			function_exists( 'n360_livrables' ) ? n360_livrables( $n360t_id ) : array(),
			function ( $l ) use ( $n360t_grande ) {
				return $l['id'] !== $n360t_grande; // Déjà en grand, en haut de la page.
			}
		);
		$n360t_resultats  = function_exists( 'n360_resultats' ) ? n360_resultats( $n360t_id ) : array();
		$n360t_parties    = array_filter(
			array(
				'Le défi'                   => (string) n360_champ( $n360t_id, 'defi' ),
				'La réflexion stratégique'  => (string) n360_champ( $n360t_id, 'reflexion' ),
				'La réponse créative'       => (string) n360_champ( $n360t_id, 'reponse' ),
			),
			'trim'
		);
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
					<?php n360t_enseigne( n360t_couper( get_the_title(), mb_strlen( get_the_title() ) > 11 ? 2 : 1 ), array( 'hauteur' => 1, 'classe' => 'n360t-projet__titre' ) ); ?>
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
					<div class="n360-corps n360t-projet__resume"><?php the_content(); ?></div>
					<?php foreach ( $n360t_parties as $n360t_nom => $n360t_texte ) : ?>
						<section>
							<h2><?php echo esc_html( $n360t_nom ); ?></h2>
							<div class="n360-corps"><?php echo wp_kses_post( wpautop( $n360t_texte ) ); ?></div>
						</section>
					<?php endforeach; ?>
					<?php if ( $n360t_objectifs ) : ?>
						<section>
							<h2>Objectifs</h2>
							<ul class="n360t-arcs"><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360t_objectifs ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
						</section>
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
			<?php if ( $n360t_livrables ) : ?>
				<section class="n360t-livrables">
					<div class="n360t-cadre">
						<h2>Les livrables</h2>
						<ul>
							<?php foreach ( n360t_ranger( $n360t_livrables ) as $n360t_l ) : ?>
								<li class="n360t-livrable--<?php echo esc_attr( $n360t_l['forme'] . ( $n360t_l['panneau'] ? ' n360t-livrable--panneau' : '' ) ); ?>" style="--part:<?php echo absint( $n360t_l['part'] ); ?>">
									<figure>
										<?php echo wp_get_attachment_image( $n360t_l['id'], 'large', false, array( 'sizes' => 'large' === $n360t_l['forme'] ? '(max-width: 767px) 92vw, ' . absint( $n360t_l['part'] * 8 ) . 'vw' : '(max-width: 767px) 60vw, 300px' ) ); ?>
										<?php if ( $n360t_l['legende'] ) : ?>
											<figcaption><?php echo esc_html( $n360t_l['legende'] ); ?></figcaption>
										<?php endif; ?>
									</figure>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</section>
			<?php endif; ?>
			<?php if ( $n360t_resultats ) : ?>
				<section class="n360t-resultats">
					<div class="n360t-cadre">
						<h2>Les résultats vérifiables</h2>
						<ul>
							<?php foreach ( $n360t_resultats as $n360t_r ) : ?>
								<li><strong><?php echo esc_html( $n360t_r[0] ); ?></strong> <span><?php echo esc_html( $n360t_r[1] ); ?></span> <small><?php echo esc_html( $n360t_r[2] ); ?>. Source : <?php echo esc_html( $n360t_r[3] ); ?>.</small></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</section>
			<?php endif; ?>
			<?php if ( $n360t_mot && 'publish' === $n360t_mot->post_status ) : ?>
				<section class="n360t-parole">
					<div class="n360t-cadre">
						<figure>
							<blockquote><?php echo wp_kses_post( wpautop( $n360t_mot->post_content ) ); ?></blockquote>
							<figcaption><strong><?php echo esc_html( $n360t_mot->post_title ); ?></strong><?php echo n360_champ( $n360t_mot->ID, 'role' ) ? ', ' . esc_html( n360_champ( $n360t_mot->ID, 'role' ) ) : ''; ?></figcaption>
						</figure>
					</div>
				</section>
			<?php endif; ?>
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
						echo N360_Medias::tuile_projet( $n360t_p, 'h2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction.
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
