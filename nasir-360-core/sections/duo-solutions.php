<?php
/**
 * Les solutions de l'agence, côte à côte.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_cartes = array();
foreach ( (array) $a['solutions'] as $n360_s ) {
	$n360_p = is_array( $n360_s ) && ! empty( $n360_s['solution'] ) ? N360_Sections::contenu( $n360_s['solution'] ) : null;
	if ( $n360_p ) {
		$n360_cartes[] = array( $n360_p, $n360_s );
	}
}
if ( ! $n360_cartes ) {
	return;
}
?>
<section class="n360-bloc-s n360-duos">
	<div class="n360-cadre">
		<div class="n360-tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<ul class="n360-duos__liste">
			<?php
			foreach ( $n360_cartes as $n360_c ) :
				list( $n360_p, $n360_s ) = $n360_c;
				$n360_fond = ! empty( $n360_s['fond'] ) && sanitize_hex_color( $n360_s['fond'] ) ? $n360_s['fond'] : '#10183F';
				$n360_film = N360_Sections::media_url( isset( $n360_s['film'] ) ? $n360_s['film'] : '' );
				$n360_vue  = isset( $n360_s['image'] ) ? $n360_s['image'] : '';
				?>
				<li class="n360-duo-carte" style="--fond:<?php echo esc_attr( $n360_fond ); ?>">
					<div class="n360-duo-carte__vue">
						<?php
						$n360_visuel = $n360_film ? N360_Sections::boucle( $n360_s['film'], $n360_vue ) : N360_Sections::image( $n360_vue, 'large', array( 'sizes' => '(max-width: 900px) 92vw, 46vw' ) );
						echo $n360_visuel; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans les fonctions.
						?>
					</div>
					<div class="n360-duo-carte__texte">
						<h3><?php echo esc_html( $n360_p->post_title ); ?></h3>
						<?php if ( ! empty( $n360_s['accroche'] ) ) : ?>
							<p class="n360-duo-carte__accroche"><?php echo esc_html( $n360_s['accroche'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $n360_s['texte'] ) ) : ?>
							<p><?php echo n360_texte( $n360_s['texte'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
						<?php endif; ?>
						<div class="n360-actions">
							<a class="n360-bouton n360-bouton--blanc" href="<?php echo esc_url( get_permalink( $n360_p ) ); ?>">Découvrir <?php echo esc_html( $n360_p->post_title ); ?></a>
							<a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( ! empty( $n360_s['demo'] ) ? $n360_s['demo'] : '/contact/' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Demander une démonstration<span class="screen-reader-text"> de <?php echo esc_html( $n360_p->post_title ); ?></span></a>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
