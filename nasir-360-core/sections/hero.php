<?php
/**
 * Accueil : l'enseigne, avec le film de l'agence joué dans le ruban du logo.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_lie     = N360_Sections::contenu( $a['film_lie'] );
$n360_infos   = $n360_lie ? N360_Medias::film( $n360_lie->ID ) : array( 'url' => '', 'textes' => '', 'affiche' => 0, 'duree' => 0 );
$n360_film    = N360_Sections::media_url( $a['film'] );
$n360_film    = $n360_film ? $n360_film : $n360_infos['url'];
$n360_affiche = N360_Sections::media_url( $a['affiche'], 'full' );
$n360_affiche = $n360_affiche ? $n360_affiche : ( $n360_infos['affiche'] ? (string) wp_get_attachment_image_url( $n360_infos['affiche'], 'full' ) : '' );
$n360_t       = n360_trace_nc();
$n360_uid     = wp_unique_id( 'n360-fenetre-' );
$n360_nc      = '<span class="n360-ens__nc" data-nc><svg viewBox="0 0 1000 681.3" aria-hidden="true" focusable="false"><path fill="#10183F" d="' . $n360_t['ruban'] . '"/>';
if ( $n360_affiche ) {
	$n360_nc .= '<clipPath id="' . esc_attr( $n360_uid ) . '"><path d="' . $n360_t['ruban'] . '"/></clipPath><image href="' . esc_url( $n360_affiche ) . '" x="-110" y="0" width="1212" height="681.3" preserveAspectRatio="xMidYMid slice" clip-path="url(#' . esc_attr( $n360_uid ) . ')"/>';
}
$n360_nc .= '<path class="n360-ens__pointe" fill="var(--n360-corail)" d="' . $n360_t['pointe'] . '"/></svg></span>';

$n360_legende = $a['legende'] ? $a['legende'] : n360_reglage( 'signature' );
$n360_zoom    = $n360_film && N360_Sections::oui( $a['zoom'] );
$n360_titre   = n360_enseigne(
	$a['titre'],
	array(
		'balise'  => 'h1',
		'hauteur' => $a['hauteur'],
		'classe'  => 'n360-hero__titre',
		'nc'      => $n360_nc,
	)
);
// Hauteur du titre rapportée à sa largeur : elle sert à le faire tenir au-dessus des boutons.
$n360_ratio = preg_match( '/--r:([\d.]+)/', $n360_titre, $n360_m ) ? $n360_m[1] : '.5';
?>
<section class="n360-hero<?php echo $n360_zoom ? ' n360-hero--zoom' : ''; ?>" data-hero>
	<div class="n360-hero__scene">
		<div class="n360-cadre n360-hero__contenu">
			<div class="n360-hero__bloc" style="--r:<?php echo esc_attr( $n360_ratio ); ?>">
				<?php echo $n360_titre; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé par le moteur. ?>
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
		</div>
		<?php if ( $n360_film ) : ?>
			<div class="n360-hero__film" data-hero-film>
				<div class="n360-hero__image">
					<video data-src="<?php echo esc_url( $n360_film ); ?>"<?php echo $n360_affiche ? ' poster="' . esc_url( $n360_affiche ) . '"' : ''; ?> muted loop playsinline preload="none" aria-label="<?php echo esc_attr( $n360_lie ? $n360_lie->post_title : 'Film de l’agence' ); ?>">
						<?php if ( $n360_infos['textes'] ) : ?>
							<track kind="subtitles" srclang="fr" label="Français" src="<?php echo esc_url( $n360_infos['textes'] ); ?>">
						<?php endif; ?>
					</video>
					<p class="n360-hero__soustitre" data-soustitre aria-hidden="true"></p>
				</div>
				<div class="n360-hero__legende">
					<?php if ( $n360_legende ) : ?>
						<p><?php echo esc_html( $n360_legende ); ?></p>
					<?php endif; ?>
					<div class="n360-hero__commandes">
						<button type="button" class="n360-commande" data-son aria-pressed="false" hidden><span class="n360-commande__son" aria-hidden="true"></span><span data-son-texte>Activer le son</span></button>
						<button type="button" class="n360-commande" data-pause aria-pressed="false" hidden><span class="n360-commande__pause" aria-hidden="true"></span><span data-pause-texte>Mettre en pause</span></button>
						<?php if ( $n360_lie && ( $n360_infos['url'] || ! empty( $n360_infos['youtube'] ) ) ) : ?>
							<a class="n360-commande n360-commande--plein" href="<?php echo esc_url( get_permalink( $n360_lie ) ); ?>" <?php echo N360_Medias::donnees_film( $n360_lie->ID ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Voir le film<?php echo $n360_infos['duree'] ? ', ' . esc_html( n360_duree( $n360_infos['duree'] ) ) : ''; ?></a>
						<?php endif; ?>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>
