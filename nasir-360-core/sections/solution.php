<?php
/**
 * Une solution maison à la une.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_fond   = sanitize_hex_color( $a['fond'] ) ? $a['fond'] : '#10183F';
$n360_accent = sanitize_hex_color( $a['accent'] ) ? $a['accent'] : '#E8453C';
$n360_points = array();
foreach ( (array) $a['points'] as $n360_p ) {
	if ( is_array( $n360_p ) && ! empty( $n360_p['texte'] ) ) {
		$n360_points[] = $n360_p['texte'];
	}
}
$n360_ecrans = 'ecrans' === $a['mise'];
$n360_ordi   = $n360_ecrans ? N360_Sections::image( $a['ecran'], 'large', array( 'sizes' => '(max-width: 900px) 100vw, 60vw' ) ) : '';
$n360_tel    = $n360_ecrans ? N360_Sections::image( $a['telephone'], 'large', array( 'sizes' => '(max-width: 900px) 40vw, 20vw' ) ) : '';
$n360_tete   = 'h1' === $a['balise']; // La section ouvre la page : titre sur toute la largeur et fil d'Ariane.
$n360_titre  = n360_enseigne( $a['titre'], array( 'balise' => $a['balise'], 'hauteur' => $n360_tete ? 0.75 : 1 ) );
$n360_qr     = N360_Sections::oui( $a['qr'] ) ? n360_url( is_array( $a['qr_lien'] ) ? $a['qr_lien']['url'] : $a['qr_lien'] ) : '';
$n360_logo   = N360_Sections::image( $a['logo'], 'medium_large', array( 'sizes' => '280px', 'loading' => 'eager' ) );
$n360_leger  = ! $n360_ecrans && 'leger' === $a['voile'];
// « Voir le film » l'ouvre sur place, comme dans les listes de films.
$n360_film = N360_Sections::film_lie( $a['lien2'] );
?>
<section class="n360-solution n360-solution--<?php echo $n360_ecrans ? 'ecrans' : 'film'; ?><?php echo $n360_tete ? ' n360-solution--tete' : ''; ?><?php echo $n360_leger ? ' n360-solution--leger' : ''; ?>" style="--fond:<?php echo esc_attr( $n360_fond ); ?>;--accent:<?php echo esc_attr( $n360_accent ); ?>">
	<?php if ( ! $n360_ecrans ) : ?>
		<div class="n360-solution__fond"><?php echo N360_Sections::boucle( $a['film'], $a['affiche'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
	<?php endif; ?>
	<div class="n360-cadre n360-solution__grille">
		<?php if ( $n360_tete ) : ?>
			<div class="n360-solution__titre"><?php echo N360_Seo::fil_html() . $n360_titre; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
		<?php if ( $n360_ordi || $n360_tel ) : ?>
			<div class="n360-solution__ecrans">
				<?php if ( $n360_ordi ) : ?>
					<div class="n360-solution__ordi"><?php echo $n360_ordi; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
				<?php if ( $n360_tel ) : ?>
					<div class="n360-solution__tel"><?php echo $n360_tel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<div class="n360-solution__texte">
			<?php echo $n360_tete ? '' : $n360_titre; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $n360_logo ) : ?>
				<div class="n360-solution__logo"><?php echo $n360_logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>
			<?php if ( $a['accroche'] ) : ?>
				<p class="n360-solution__accroche"><?php echo esc_html( $a['accroche'] ); ?></p>
			<?php endif; ?>
			<?php if ( $a['texte'] ) : ?>
				<p<?php echo N360_Sections::modifiable( 'texte' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['texte'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<?php endif; ?>
			<?php if ( $n360_points ) : ?>
				<ul class="n360-solution__points"><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360_points ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
			<?php endif; ?>
			<div class="n360-actions">
				<?php if ( $a['bouton1'] ) : ?>
					<a class="n360-bouton n360-bouton--blanc"<?php echo n360_attributs_lien( $a['lien1'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton1'] ); ?></a>
				<?php endif; ?>
				<?php if ( $a['bouton2'] ) : ?>
					<a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( $a['lien2'] ) . ( $n360_film ? ' ' . $n360_film : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton2'] ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $n360_qr ) : ?>
			<div class="n360-solution__qr"><?php echo N360_Qr::chevalet( $n360_qr, $a['qr_titre'], $a['qr_texte'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		<?php endif; ?>
	</div>
</section>
