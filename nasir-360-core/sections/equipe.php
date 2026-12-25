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
		<ul class="n360-equipe__liste">
			<?php
			foreach ( $n360_equipe as $n360_m ) :
				$n360_lien  = n360_champ( $n360_m->ID, 'linkedin' );
				$n360_photo = get_the_post_thumbnail( $n360_m, 'medium_large', array( 'alt' => 'Portrait de ' . $n360_m->post_title, 'sizes' => '(max-width: 700px) 50vw, 25vw' ) );
				?>
				<li>
					<div class="n360-equipe__photo"><?php echo $n360_photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<?php printf( '<%1$s>%2$s</%1$s>', $n360_h, esc_html( $n360_m->post_title ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Balise fixe. ?>
					<p class="n360-equipe__role"><?php echo esc_html( n360_champ( $n360_m->ID, 'role' ) ); ?></p>
					<?php if ( N360_Sections::oui( $a['bios'] ) && $n360_m->post_content ) : ?>
						<div class="n360-equipe__bio"><?php echo wp_kses_post( wpautop( $n360_m->post_content ) ); ?></div>
					<?php endif; ?>
					<?php if ( $n360_lien ) : ?>
						<a class="n360-lien"<?php echo n360_attributs_lien( $n360_lien ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>LinkedIn<span class="screen-reader-text"> de <?php echo esc_html( $n360_m->post_title ); ?></span></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
