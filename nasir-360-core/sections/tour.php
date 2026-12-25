<?php
/**
 * Les services, en un tour complet : chaque pôle occupe sa part des 360 degrés.
 * L'anneau sert aussi à composer une demande de devis.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_poles = N360_Types::liste( 'nc_service', array( 'numberposts' => 12 ) );
$n360_n     = count( $n360_poles );
if ( ! $n360_n ) {
	return;
}
$n360_part = 360 / $n360_n;
?>
<section class="n360-tour" data-tour data-part="<?php echo esc_attr( round( $n360_part, 2 ) ); ?>">
	<div class="n360-cadre">
		<div class="n360-tour__tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
		<div class="n360-tour__corps">
			<div class="n360-tour__anneau">
				<div class="n360-anneau">
					<?php echo N360_Medias::anneau( $n360_poles ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<p class="n360-anneau__centre" role="status">
						<strong data-degres>360°</strong>
						<span data-consigne><?php echo esc_html( $n360_n ); ?> pôles au choix</span>
					</p>
				</div>
				<a class="n360-bouton n360-bouton--blanc" data-devis<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton'] ); ?></a>
			</div>
			<ul class="n360-tour__liste">
				<?php
				foreach ( $n360_poles as $n360_i => $n360_p ) :
					$n360_question = n360_champ( $n360_p->ID, 'question' );
					$n360_court    = n360_champ( $n360_p->ID, 'court' );
					?>
					<li class="n360-pole" data-pole="<?php echo esc_attr( $n360_p->post_name ); ?>" data-nom="<?php echo esc_attr( $n360_court ? $n360_court : $n360_p->post_title ); ?>">
						<?php if ( $n360_question ) : ?>
							<p class="n360-pole__question"><?php echo n360_lier( esc_html( $n360_question ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé avant la liaison. ?></p>
						<?php endif; ?>
						<div class="n360-pole__reponse">
							<h3><a href="<?php echo esc_url( get_permalink( $n360_p ) ); ?>"><?php echo esc_html( $n360_p->post_title ); ?></a></h3>
							<p><?php echo esc_html( $n360_p->post_excerpt ); ?></p>
							<?php
							if ( N360_Sections::oui( $a['details'] ) ) :
								$n360_prestations = n360_lignes( n360_champ( $n360_p->ID, 'prestations' ) );
								if ( $n360_prestations ) :
									?>
									<ul class="n360-pole__prestations"><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360_prestations ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
									<?php
								endif;
							endif;
							?>
							<p class="n360-pole__actions">
								<button type="button" class="n360-pole__choix" aria-pressed="false" data-choix hidden>Ajouter à mon devis</button>
								<a class="n360-lien" href="<?php echo esc_url( get_permalink( $n360_p ) ); ?>">Voir le service<span class="screen-reader-text"> <?php echo esc_html( $n360_p->post_title ); ?></span></a>
							</p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
