<?php
/**
 * Accueil : l'enseigne, avec le film de l'agence joué dans le ruban du logo.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_film    = N360_Sections::media_url( $a['film'] );
$n360_affiche = N360_Sections::media_url( $a['affiche'], 'full' );
$n360_t       = n360_trace_nc();
$n360_uid     = wp_unique_id( 'n360-fenetre-' );
$n360_nc      = '<span class="n360-ens__nc" data-nc><svg viewBox="0 0 1000 681.3" aria-hidden="true" focusable="false"><path fill="#10183F" d="' . $n360_t['ruban'] . '"/>';
if ( $n360_affiche ) {
	$n360_nc .= '<clipPath id="' . esc_attr( $n360_uid ) . '"><path d="' . $n360_t['ruban'] . '"/></clipPath><image href="' . esc_url( $n360_affiche ) . '" x="-110" y="0" width="1212" height="681.3" preserveAspectRatio="xMidYMid slice" clip-path="url(#' . esc_attr( $n360_uid ) . ')"/>';
}
$n360_nc .= '<path class="n360-ens__pointe" fill="var(--n360-corail)" d="' . $n360_t['pointe'] . '"/></svg></span>';

$n360_lie     = $a['film_lie'] ? get_post( (int) $a['film_lie'] ) : null;
$n360_legende = $a['legende'];
if ( ! $n360_legende && $n360_lie ) {
	$n360_legende = $n360_lie->post_title;
}
$n360_zoom = $n360_film && N360_Sections::oui( $a['zoom'] );
?>
<section class="n360-hero<?php echo $n360_zoom ? ' n360-hero--zoom' : ''; ?>" data-hero>
	<div class="n360-hero__scene">
		<div class="n360-cadre n360-hero__contenu">
			<?php
			echo n360_enseigne( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé par le moteur.
				$a['titre'],
				array(
					'balise'  => 'h1',
					'hauteur' => $a['hauteur'],
					'classe'  => 'n360-hero__titre',
					'nc'      => $n360_nc,
				)
			);
			?>
			<div class="n360-hero__bas">
				<?php if ( $a['intro'] ) : ?>
					<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
				<?php endif; ?>
				<div class="n360-actions">
					<?php if ( $a['bouton1'] ) : ?>
						<a class="n360-bouton"<?php echo n360_attributs_lien( $a['lien1'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton1'] ); ?></a>
					<?php endif; ?>
					<?php if ( $a['bouton2'] ) : ?>
						<a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( $a['lien2'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton2'] ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php if ( $n360_film ) : ?>
			<div class="n360-hero__film" data-hero-film>
				<video data-src="<?php echo esc_url( $n360_film ); ?>"<?php echo $n360_affiche ? ' poster="' . esc_url( $n360_affiche ) . '"' : ''; ?> muted loop playsinline preload="none" aria-hidden="true" tabindex="-1"></video>
				<div class="n360-hero__legende">
					<?php if ( $n360_legende ) : ?>
						<p><?php echo esc_html( $n360_legende ); ?></p>
					<?php endif; ?>
					<?php if ( $n360_lie ) : ?>
						<a class="n360-bouton n360-bouton--blanc" href="<?php echo esc_url( get_permalink( $n360_lie ) ); ?>" <?php echo N360_Medias::donnees_film( $n360_lie->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Voir le film avec le son</a>
					<?php endif; ?>
					<button type="button" class="n360-pause" data-pause aria-pressed="false"><span class="n360-pause__icone" aria-hidden="true"></span><span data-pause-texte>Mettre en pause</span></button>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
