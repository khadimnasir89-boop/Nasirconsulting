<?php
/**
 * L'équipe : les portraits prennent les deux formes du logo, l'arche et la courbe.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_equipe = N360_Types::liste( 'nc_team' );
if ( ! $n360_equipe ) {
	return;
}
$n360_h = $a['titre'] ? 'h3' : 'h2';

/*
 * Colonnes par écran : celles qui remplissent le mieux les rangées. S'il reste de la place,
 * la dernière personne la prend, son texte à côté de sa photo. Il n'y a jamais de vide à droite.
 */
$n360_nb       = count( $n360_equipe );
$n360_colonnes = function ( $choix ) use ( $n360_nb ) {
	$mieux = array( 1, PHP_INT_MAX );
	foreach ( $choix as $c ) {
		$reste = ( $c - $n360_nb % $c ) % $c;
		if ( $reste < $mieux[1] ) {
			$mieux = array( $c, $reste );
		}
	}
	return $mieux;
};
$n360_tab    = $n360_colonnes( array( 3, 4, 2 ) );
$n360_ord    = $n360_colonnes( array( 5, 6, 4 ) );
$n360_grille = sprintf( '--tel-fin:%d;--tab:%d;--tab-fin:%d;--ord:%d;--ord-fin:%d', 1 + $n360_nb % 2, $n360_tab[0], 1 + $n360_tab[1], $n360_ord[0], 1 + $n360_ord[1] );
?>
<section class="n360-bloc-s n360-equipe<?php echo $a['titre'] || $a['intro'] ? '' : ' est-sans-titre'; ?>">
	<div class="n360-cadre">
		<?php if ( $a['titre'] || $a['intro'] ) : ?>
			<div class="n360-tete">
				<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $a['intro'] ) : ?>
					<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<ul class="n360-equipe__liste" style="<?php echo esc_attr( $n360_grille ); ?>">
			<?php
			foreach ( $n360_equipe as $n360_m ) :
				$n360_lien  = n360_champ( $n360_m->ID, 'linkedin' );
				$n360_photo = get_the_post_thumbnail( $n360_m, 'medium_large', array( 'alt' => 'Portrait de ' . $n360_m->post_title, 'sizes' => '(max-width: 560px) 50vw, (max-width: 1024px) 33vw, 20vw' ) );
				?>
				<li>
					<div class="n360-equipe__photo"><?php echo $n360_photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<div class="n360-equipe__texte">
					<?php printf( '<%1$s>%2$s</%1$s>', $n360_h, esc_html( $n360_m->post_title ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Balise fixe. ?>
					<p class="n360-equipe__role"><?php echo esc_html( n360_champ( $n360_m->ID, 'role' ) ); ?></p>
					<?php if ( N360_Sections::oui( $a['bios'] ) && $n360_m->post_content ) : ?>
						<div class="n360-equipe__bio"><?php echo preg_replace( '/\b[A-Z]{2,}-\d+\b(?![^<]*>)/', '<span class="n360-lie">$0</span>', wp_kses_post( wpautop( $n360_m->post_content ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Texte déjà filtré ; un code comme « SC-900 » reste sur une ligne. ?></div>
					<?php endif; ?>
					<?php if ( $n360_lien ) : ?>
						<a class="n360-lien"<?php echo n360_attributs_lien( $n360_lien ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>LinkedIn<span class="screen-reader-text"> de <?php echo esc_html( $n360_m->post_title ); ?></span></a>
					<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
