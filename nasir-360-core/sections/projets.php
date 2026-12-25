<?php
/**
 * Réalisations : chaque projet prend la couleur de son client.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_choix  = array_filter( array_map( 'absint', (array) $a['choix'] ) );
$n360_nombre = max( 1, (int) $a['nombre'] );
$n360_tous   = N360_Types::liste( 'nc_project' );
if ( $n360_choix ) {
	$n360_montres = N360_Types::liste( 'nc_project', array( 'include' => $n360_choix, 'orderby' => 'post__in' ) );
} else {
	$n360_montres = array_slice( $n360_tous, 0, $n360_nombre );
}
if ( ! $n360_montres ) {
	return;
}
$n360_filtre   = N360_Sections::oui( $a['filtre'] );
$n360_secteurs = array();
$n360_ids      = wp_list_pluck( $n360_montres, 'ID' );
$n360_reste    = array_filter(
	$n360_tous,
	function ( $p ) use ( $n360_ids ) {
		return ! in_array( $p->ID, $n360_ids, true );
	}
);
if ( $n360_filtre ) {
	foreach ( $n360_montres as $n360_p ) {
		foreach ( (array) get_the_terms( $n360_p, 'nc_sector' ) as $n360_t ) {
			if ( $n360_t instanceof WP_Term ) {
				$n360_secteurs[ $n360_t->slug ] = $n360_t->name;
			}
		}
	}
}
?>
<section class="n360-bloc-s n360-projets<?php echo $a['titre'] || $a['intro'] ? '' : ' est-sans-titre'; ?>" <?php echo $n360_filtre ? 'data-filtre' : ''; ?>>
	<div class="n360-cadre">
		<?php if ( $a['titre'] || $a['intro'] ) : ?>
			<div class="n360-tete">
				<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php if ( $a['intro'] ) : ?>
					<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php if ( count( $n360_secteurs ) > 1 ) : ?>
			<div class="n360-filtres" role="group" aria-label="Filtrer par secteur" hidden>
				<button type="button" aria-pressed="true" data-secteur="">Tous</button>
				<?php foreach ( $n360_secteurs as $n360_slug => $n360_nom ) : ?>
					<button type="button" aria-pressed="false" data-secteur="<?php echo esc_attr( $n360_slug ); ?>"><?php echo esc_html( $n360_nom ); ?></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<ul class="n360-mur<?php echo 4 === count( $n360_montres ) && ! $n360_filtre ? ' n360-mur--quatre' : ''; ?>">
			<?php
			foreach ( $n360_montres as $n360_p ) {
				echo N360_Medias::tuile_projet( $n360_p, $a['titre'] ? 'h3' : 'h2' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction.
			}
			if ( $n360_filtre ) :
				?>
				<li class="n360-tuile n360-tuile--appel" data-secteurs="*"><a href="<?php echo esc_url( n360_url( '/contact/' ) ); ?>"><div class="n360-tuile__texte"><p class="n360-tuile__invite">Et le vôtre&nbsp;?</p><p>Demander un devis</p></div></a></li>
				<?php
			endif;
			?>
		</ul>
		<?php if ( ( N360_Sections::oui( $a['reste'] ) && $n360_reste ) || $a['bouton'] ) : ?>
			<div class="n360-projets__fin">
				<?php if ( N360_Sections::oui( $a['reste'] ) && $n360_reste ) : ?>
					<p>Aussi pour
						<?php
						$n360_liens = array();
						foreach ( $n360_reste as $n360_p ) {
							$n360_liens[] = '<a href="' . esc_url( get_permalink( $n360_p ) ) . '">' . esc_html( $n360_p->post_title ) . '</a>';
						}
						$n360_dernier = array_pop( $n360_liens );
						echo $n360_liens ? implode( ', ', $n360_liens ) . ' et ' . $n360_dernier : $n360_dernier; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						?>.</p>
				<?php endif; ?>
				<?php if ( $a['bouton'] ) : ?>
					<a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton'] ); ?></a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
