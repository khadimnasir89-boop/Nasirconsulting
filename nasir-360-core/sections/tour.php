<?php
/**
 * Les services, en un tour complet : chaque pôle occupe sa part des 360 degrés.
 * L'anneau compose une demande de devis, gardée d'une page à l'autre.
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
$n360_part    = 360 / $n360_n;
$n360_details = N360_Sections::oui( $a['details'] );
?>
<section class="n360-tour<?php echo $n360_details ? ' n360-tour--details' : ''; ?>" data-tour data-part="<?php echo esc_attr( round( $n360_part, 2 ) ); ?>">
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
					<?php echo N360_Medias::anneau( $n360_poles, 0, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<p class="n360-anneau__centre" aria-hidden="true">
						<strong data-degres>360°</strong>
						<span data-consigne><?php echo esc_html( $n360_n ); ?> pôles au choix</span>
					</p>
				</div>
				<div class="n360-panier" data-panier>
					<p class="n360-panier__compte" role="status" data-compte>Aucun service sélectionné</p>
					<ul class="n360-panier__liste" data-choisis></ul>
					<div class="n360-panier__actions">
						<a class="n360-bouton n360-bouton--blanc" data-devis<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton'] ); ?></a>
						<?php if ( N360_Tarifs::page() ) : ?>
							<a class="n360-lien" href="<?php echo esc_url( N360_Tarifs::page() ); ?>">Voir les tarifs</a>
						<?php endif; ?>
						<button type="button" class="n360-panier__vider" data-vider hidden>Réinitialiser</button>
					</div>
				</div>
			</div>
			<ul class="n360-tour__liste">
				<?php
				foreach ( $n360_poles as $n360_p ) :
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
							$n360_prestations = $n360_details ? n360_lignes( n360_champ( $n360_p->ID, 'prestations' ) ) : array();
							if ( $n360_prestations ) :
								?>
								<ul class="n360-pole__prestations"><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360_prestations ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
							<?php endif; ?>
							<p class="n360-pole__actions">
								<button type="button" class="n360-pole__choix" aria-pressed="false" data-choix hidden><span class="n360-pole__coche" aria-hidden="true"></span><span data-choix-texte>Ajouter à mon devis</span><span class="screen-reader-text"> : <?php echo esc_html( $n360_p->post_title ); ?></span></button>
								<a class="n360-lien" href="<?php echo esc_url( get_permalink( $n360_p ) ); ?>">Voir le service<span class="screen-reader-text"> <?php echo esc_html( $n360_p->post_title ); ?></span></a>
							</p>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
</section>
