<?php
/**
 * L'agence en chiffres. Un chiffre sans période ou sans source n'est pas affiché.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_comptes = array( '{realisations}' => 'nc_project', '{films}' => 'n360_film', '{solutions}' => 'n360_solution', '{services}' => 'nc_service', '{references}' => 'nc_partner' );
$n360_lignes  = array();
foreach ( (array) $a['chiffres'] as $n360_c ) {
	if ( ! is_array( $n360_c ) || empty( $n360_c['valeur'] ) ) {
		continue;
	}
	$n360_v = $n360_c['valeur'];
	foreach ( $n360_comptes as $n360_cle => $n360_type ) {
		if ( false !== strpos( $n360_v, $n360_cle ) ) {
			$n360_nb = wp_count_posts( $n360_type );
			$n360_v  = str_replace( $n360_cle, (string) (int) ( isset( $n360_nb->publish ) ? $n360_nb->publish : 0 ), $n360_v );
		}
	}
	if ( empty( $n360_c['periode'] ) || empty( $n360_c['source'] ) ) {
		if ( n360_dans_editeur() ) {
			echo '<p>Le chiffre « ' . esc_html( $n360_v ) . ' » attend sa période et sa source : il reste caché sur le site.</p>';
		}
		continue;
	}
	if ( '0' !== trim( $n360_v ) ) {
		$n360_lignes[] = array( $n360_v, isset( $n360_c['libelle'] ) ? $n360_c['libelle'] : '', $n360_c['periode'], $n360_c['source'] );
	}
}
if ( ! $n360_lignes ) {
	return;
}
?>
<section class="n360-bloc-s n360-chiffres">
	<div class="n360-cadre n360-chiffres__grille">
		<div class="n360-chiffres__tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<ul class="n360-chiffres__liste">
			<?php foreach ( $n360_lignes as $n360_l ) : ?>
				<li>
					<strong><?php echo esc_html( $n360_l[0] ); ?></strong>
					<div>
						<p><?php echo esc_html( $n360_l[1] ); ?></p>
						<p class="n360-chiffres__source"><?php echo esc_html( $n360_l[2] ); ?>. Source : <?php echo esc_html( $n360_l[3] ); ?>.</p>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
