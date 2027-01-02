<?php
/**
 * Films et motion design réalisés par l'agence.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_choix = array_filter( array_map( 'absint', (array) $a['choix'] ) );
$n360_films = $n360_choix
	? N360_Types::liste( 'n360_film', array( 'include' => $n360_choix, 'orderby' => 'post__in' ) )
	: N360_Types::liste( 'n360_film', array( 'numberposts' => max( 1, (int) $a['nombre'] ), 'exclude' => array_filter( array( N360_Medias::$en_scene ) ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams -- Un seul film écarté.
if ( ! $n360_films ) {
	return;
}
$n360_rail = 'grille' !== $a['mise'];

if ( 'une' === $a['mise'] ) :
	$n360_f      = $n360_films[0];
	$n360_infos  = N360_Medias::film( $n360_f->ID );
	$n360_duree  = $n360_infos['duree'] ? n360_duree( $n360_infos['duree'] ) : '';
	$n360_vue    = N360_Sections::media_id( $a['vue'] ) ? $a['vue'] : $n360_infos['affiche'];
	$n360_visuel = N360_Sections::media_url( $a['extrait'] ) ? N360_Sections::boucle( $a['extrait'], $n360_vue, 'n360-film__couche' ) : N360_Sections::image( $n360_vue, 'full', array( 'sizes' => '(max-width: 767px) 178vw, 94vw', 'alt' => '', 'class' => 'n360-film__couche' ) );
	// Un film vertical a aussi son extrait debout : il remplace l'image couchée sur téléphone.
	$n360_debout = '9:16' === $n360_infos['format'] && $n360_infos['affiche'] ? N360_Sections::boucle( $n360_infos['boucle'], $n360_infos['affiche'], 'n360-film__debout' ) : '';
	?>
<section class="n360-films n360-films--une">
	<div class="n360-cadre">
		<?php if ( $a['titre'] || $a['intro'] ) : ?>
			<div class="n360-tete">
				<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $a['intro'] ) : ?>
					<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<a class="n360-film__vue<?php echo $n360_debout ? ' a-debout' : ''; ?>" href="<?php echo esc_url( get_permalink( $n360_f ) ); ?>" <?php echo N360_Medias::donnees_film( $n360_f->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php echo $n360_visuel . $n360_debout; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans les fonctions. ?>
			<span class="n360-film__lire"><span class="n360-film__fleche" aria-hidden="true"></span><span><?php echo esc_html( 'Regarder le film' . ( $n360_duree ? ', ' . $n360_duree : '' ) ); ?></span><span class="screen-reader-text"> : <?php echo esc_html( $n360_f->post_title ); ?></span></span>
		</a>
		<?php if ( $a['bouton'] ) : ?>
			<p class="n360-films__fin"><a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton'] ); ?></a></p>
		<?php endif; ?>
	</div>
</section>
	<?php
	return;
endif;
?>
<section class="n360-films n360-films--<?php echo $n360_rail ? 'rail' : 'grille'; ?><?php echo ! $n360_rail && count( $n360_films ) < 5 ? ' n360-films--peu' : ''; ?><?php echo $a['titre'] || $a['intro'] ? '' : ' est-sans-titre'; ?>">
	<div class="n360-cadre">
		<?php if ( $a['titre'] || $a['intro'] ) : ?>
			<div class="n360-tete">
				<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $a['intro'] ) : ?>
					<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<ul class="n360-films__liste"<?php echo $n360_rail ? ' tabindex="0" aria-label="Films, liste à faire défiler"' : ''; ?>>
			<?php
			foreach ( $n360_films as $n360_f ) {
				echo N360_Medias::carte_film( $n360_f, ! $n360_rail, $a['titre'] ? 'h3' : 'h2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction.
			}
			?>
		</ul>
		<?php if ( $a['bouton'] ) : ?>
			<p class="n360-films__fin"><a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton'] ); ?></a></p>
		<?php endif; ?>
	</div>
</section>
