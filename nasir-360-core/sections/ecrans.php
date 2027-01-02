<?php
/**
 * Écrans d'une application, étape par étape.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_fond   = sanitize_hex_color( $a['fond'] ) ? $a['fond'] : '#EDF0FA';
$n360_ecrans = array();
$n360_tels   = 0;
foreach ( (array) $a['ecrans'] as $n360_e ) {
	if ( is_array( $n360_e ) ) {
		$n360_e['format'] = isset( $n360_e['format'] ) && in_array( $n360_e['format'], array( 'ordi', 'large' ), true ) ? $n360_e['format'] : 'tel';
		$n360_tels       += 'tel' === $n360_e['format'] ? 1 : 0;
		$n360_ecrans[]    = $n360_e;
	}
}
// Quatre téléphones tiennent côte à côte ; sur un petit écran, ils défilent. Trois vont ensemble. Sinon ils vont
// par deux, leur texte à côté : la ligne est toujours pleine.
$n360_rang  = 4 === $n360_tels && 4 === count( $n360_ecrans ) ? 'quatre' : ( $n360_tels % 3 ? 'paires' : 'trois' );
$n360_sizes = array( 'tel' => '(max-width: 480px) 62vw, 300px', 'ordi' => '(max-width: 900px) 92vw, 46vw', 'large' => '(max-width: 900px) 92vw, 94vw' );
?>
<section class="n360-ecrans" style="--fond:<?php echo esc_attr( $n360_fond ); ?>">
	<div class="n360-cadre">
		<div class="n360-tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<ol class="n360-ecrans__liste n360-ecrans__liste--<?php echo esc_attr( $n360_rang ); ?>"<?php echo 'quatre' === $n360_rang ? ' tabindex="0" aria-label="Écrans, liste à faire défiler"' : ''; ?>>
			<?php
			foreach ( $n360_ecrans as $n360_e ) :
				$n360_format = $n360_e['format'];
				$n360_img    = N360_Sections::image( isset( $n360_e['image'] ) ? $n360_e['image'] : '', 'large' === $n360_format ? 'full' : 'large', array( 'sizes' => $n360_sizes[ $n360_format ] ) );
				$n360_petite = 'tel' === $n360_format || empty( $n360_e['petite'] ) ? null : wp_get_attachment_image_src( N360_Sections::media_id( $n360_e['petite'] ), 'full' );
				$n360_titre  = isset( $n360_e['titre'] ) ? $n360_e['titre'] : '';
				$n360_texte  = isset( $n360_e['texte'] ) ? $n360_e['texte'] : '';
				$n360_faits  = 'large' === $n360_format ? array_filter( array_map( function ( $l ) { return array_map( 'trim', explode( '|', $l, 2 ) ); }, n360_lignes( $n360_texte ) ), function ( $f ) { return isset( $f[1] ); } ) : array();
				?>
				<li class="n360-ecran n360-ecran--<?php echo esc_attr( $n360_format ); ?>">
					<?php if ( $n360_img ) : ?>
						<div class="n360-ecran__vue">
							<?php if ( $n360_petite ) : ?>
								<picture><source media="(max-width: 699px)" srcset="<?php echo esc_url( $n360_petite[0] ); ?>" width="<?php echo (int) $n360_petite[1]; ?>" height="<?php echo (int) $n360_petite[2]; ?>"><?php echo $n360_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></picture>
							<?php else : ?>
								<?php echo $n360_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php if ( $n360_titre ) : ?>
						<h3><?php echo esc_html( $n360_titre ); ?></h3>
					<?php endif; ?>
					<?php if ( $n360_faits ) : ?>
						<dl class="n360-ecran__faits">
							<?php foreach ( $n360_faits as $n360_f ) : ?>
								<div><dt><?php echo esc_html( $n360_f[0] ); ?></dt><dd><?php echo n360_texte( $n360_f[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></dd></div>
							<?php endforeach; ?>
						</dl>
					<?php elseif ( $n360_texte ) : ?>
						<p><?php echo n360_texte( $n360_texte ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
