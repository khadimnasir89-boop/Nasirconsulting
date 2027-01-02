<?php
/**
 * Simulateur : le visiteur tient le comptoir et fait avancer une commande, le téléphone du client suit.
 * Sans JavaScript, la première étape reste affichée, sans bouton.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

// Mêmes mots et mêmes couleurs que dans l'application.
$n360_etapes = array(
	array( 'recue', 'Reçue', 'Votre commande n° 8 est bien arrivée.', 'Nouvelle commande', 'Envoyer en cuisine', 'cuisine' ),
	array( 'cuisine', 'En cuisine', 'Votre commande n° 8 se prépare.', 'En cuisine', 'Commande prête', 'prete' ),
	array( 'prete', 'Prête', 'Votre commande n° 8 arrive à votre table.', 'Prête à servir', 'Servie à table', 'servie' ),
	array( 'servie', 'Servie', 'Bon appétit ! Vous pouvez payer ici, par mobile money ou en espèces.', 'Servie, à encaisser', 'Encaisser', 'recue' ),
	array( 'servie', 'Payée', trim( $a['total'] . ' payés. Merci et à bientôt.' ), 'Servie et payée', 'Recommencer', 'fin' ),
);
$n360_script = array();
foreach ( $n360_etapes as $n360_e ) {
	$n360_script[] = array( 'e' => $n360_e[0], 'p' => $n360_e[2], 't' => $n360_e[3], 'b' => $n360_e[4], 's' => $n360_e[5] );
}
?>
<section class="n360-comptoir" data-comptoir="<?php echo esc_attr( wp_json_encode( $n360_script, JSON_UNESCAPED_UNICODE ) ); ?>" data-pas="0" data-etape="recue" data-suite="cuisine">
	<div class="n360-cadre">
		<div class="n360-tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['intro'] ) : ?>
				<div class="n360-chapo"><p<?php echo N360_Sections::modifiable( 'intro' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo n360_texte( $a['intro'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p></div>
			<?php endif; ?>
		</div>
	</div>
	<div class="n360-comptoir__scene">
		<div class="n360-comptoir__resto">
			<p class="n360-comptoir__qui">Sur l’écran du restaurant</p>
			<div class="n360-ticket">
				<p class="n360-ticket__etat" data-ticket-etat><?php echo esc_html( $n360_etapes[0][3] ); ?></p>
				<div class="n360-ticket__corps">
					<p class="n360-ticket__table"><?php echo esc_html( $a['table'] ); ?></p>
					<ul>
						<?php foreach ( (array) $a['plats'] as $n360_p ) : ?>
							<?php if ( is_array( $n360_p ) && ! empty( $n360_p['plat'] ) ) : ?>
								<li><b><?php echo esc_html( empty( $n360_p['nombre'] ) ? '1' : $n360_p['nombre'] ); ?>&nbsp;×</b> <span><?php echo esc_html( $n360_p['plat'] ); ?><?php echo empty( $n360_p['precision'] ) ? '' : ' <mark>' . esc_html( $n360_p['precision'] ) . '</mark>'; ?></span></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
					<p class="n360-ticket__total"><b><?php echo esc_html( $a['total'] ); ?></b> <span data-ticket-regle>À payer</span></p>
					<button type="button" class="n360-ticket__bouton" data-ticket-bouton hidden><?php echo esc_html( $n360_etapes[0][4] ); ?></button>
				</div>
			</div>
		</div>
		<div class="n360-comptoir__client">
			<span class="n360-comptoir__vague" aria-hidden="true"></span>
			<p class="n360-comptoir__qui">Sur le téléphone du client</p>
			<div class="n360-comptoir__ecran">
				<?php echo n360_enseigne( implode( "\n", wp_list_pluck( $n360_etapes, 1 ) ), array( 'balise' => 'p', 'classe' => 'n360-comptoir__mots', 'attributs' => 'aria-hidden="true"' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<p class="n360-comptoir__phrase" aria-live="polite"><strong class="screen-reader-text" data-client-mot><?php echo esc_html( $n360_etapes[0][1] ); ?>.</strong> <span data-client-phrase><?php echo esc_html( $n360_etapes[0][2] ); ?></span></p>
			</div>
			<ol class="n360-comptoir__etapes" aria-hidden="true">
				<?php foreach ( array_slice( $n360_etapes, 0, 4 ) as $n360_i => $n360_e ) : ?>
					<li<?php echo 0 === $n360_i ? ' class="est-ici"' : ''; ?>><?php echo esc_html( $n360_e[1] ); ?></li>
				<?php endforeach; ?>
			</ol>
		</div>
	</div>
</section>
