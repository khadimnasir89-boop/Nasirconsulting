<?php
/**
 * Écrans d'une application, étape par étape.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_fond = sanitize_hex_color( $a['fond'] ) ? $a['fond'] : '#EDF0FA';
// Téléphones par rangées de trois. Sinon ils vont par deux, leur texte à côté : la ligne est toujours pleine.
$n360_tels = count( array_filter( (array) $a['ecrans'], function ( $e ) { return is_array( $e ) && ( ! isset( $e['format'] ) || 'ordi' !== $e['format'] ); } ) );
?>
<section class="n360-ecrans" style="--fond:<?php echo esc_attr( $n360_fond ); ?>">
	<div class="n360-cadre">
		<div class="n360-tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<ol class="n360-ecrans__liste<?php echo $n360_tels % 3 ? ' n360-ecrans__liste--paires' : ' n360-ecrans__liste--trois'; ?>">
			<?php
			foreach ( (array) $a['ecrans'] as $n360_e ) :
				if ( ! is_array( $n360_e ) ) {
					continue;
				}
				$n360_format = isset( $n360_e['format'] ) && 'ordi' === $n360_e['format'] ? 'ordi' : 'tel';
				$n360_img    = N360_Sections::image( isset( $n360_e['image'] ) ? $n360_e['image'] : '', 'large', array( 'sizes' => 'ordi' === $n360_format ? '(max-width: 900px) 92vw, 46vw' : '(max-width: 480px) 62vw, 300px' ) );
				?>
				<li class="n360-ecran n360-ecran--<?php echo esc_attr( $n360_format ); ?>">
					<?php if ( $n360_img ) : ?>
						<div class="n360-ecran__vue"><?php echo $n360_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<?php endif; ?>
					<h3><?php echo esc_html( isset( $n360_e['titre'] ) ? $n360_e['titre'] : '' ); ?></h3>
					<p><?php echo n360_texte( isset( $n360_e['texte'] ) ? $n360_e['texte'] : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
