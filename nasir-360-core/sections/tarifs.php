<?php
/**
 * La grille tarifaire. Chaque prestation se coche : l'estimation suit le visiteur jusqu'au formulaire.
 * Sans JavaScript, le bouton du bas envoie les cases cochées à la page de contact.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

N360_Tarifs::charger();
$n360_grille = N360_Tarifs::grille();
if ( $a['rubrique'] && isset( $n360_grille[ $a['rubrique'] ] ) ) {
	$n360_grille = array( $a['rubrique'] => $n360_grille[ $a['rubrique'] ] );
}
$n360_lignes = N360_Tarifs::lignes();

/*
 * La case d'une prestation. Son libellé couvre toute la ligne : on peut cliquer n'importe où.
 */
$n360_case = function ( $cle, $verbe ) use ( $n360_lignes ) {
	$l = $n360_lignes[ $cle ];
	return '<label class="n360-cocher"><input type="checkbox" name="tarifs[]" value="' . esc_attr( $cle ) . '"' . N360_Tarifs::donnees( $l ) . '><span class="screen-reader-text">' . esc_html( $verbe . ' ' . $l['complet'] . ', ' . N360_Tarifs::prix_complet( $l ) ) . '</span></label>';
};
$n360_pluriel = function ( $n, $un, $plusieurs ) {
	return $n . ' ' . ( $n > 1 ? $plusieurs : $un );
};
?>
<form class="n360-tarifs" method="get" action="<?php echo esc_url( n360_url( '/contact/' ) . '#estimation' ); ?>" data-tarifs data-prix="<?php echo esc_attr( N360_Tarifs::en_vigueur() ); ?>">
	<?php if ( count( $n360_grille ) > 1 ) : ?>
		<div class="n360-tarifs__nav" data-tarifs-nav>
			<div class="n360-cadre">
				<nav aria-label="Rubriques de la grille">
					<ul>
						<?php foreach ( $n360_grille as $n360_r => $n360_rubrique ) : ?>
							<li><a href="#<?php echo esc_attr( $n360_r ); ?>"><?php echo esc_html( $n360_rubrique['court'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
				<button type="button" data-imprimer hidden>Imprimer la grille</button>
			</div>
		</div>
		<p class="n360-tarifs__date" data-date hidden></p>
	<?php endif; ?>

	<?php foreach ( $n360_grille as $n360_r => $n360_rubrique ) : ?>
		<?php
		$n360_formes = wp_list_pluck( $n360_rubrique['groupes'], 'forme' );
		$n360_liste  = ! array_diff( $n360_formes, array( 'liste' ) );
		$n360_note   = trim( (string) $n360_rubrique['note'] );
		$n360_mot    = '';
		if ( $n360_note ) {
			$n360_mot = '<div class="n360-rubrique__note">' . ( $n360_rubrique['note_titre'] ? '<h3>' . esc_html( $n360_rubrique['note_titre'] ) . '</h3>' : '' ) . '<p>' . n360_texte( $n360_note ) . '</p></div>';
		}
		?>
		<section class="n360-rubrique n360-rubrique--<?php echo $n360_liste ? 'liste' : 'forfaits'; ?>" id="<?php echo esc_attr( $n360_r ); ?>" data-rubrique>
			<div class="n360-cadre">
				<div class="n360-rubrique__tete">
					<?php echo n360_enseigne( $n360_rubrique['titre'], array( 'hauteur' => $n360_liste ? 1 : 0.6 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo $n360_mot; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé ci-dessus. ?>
				</div>
				<div class="n360-rubrique__groupes">
					<?php foreach ( $n360_rubrique['groupes'] as $n360_groupe ) : ?>
						<?php $n360_unite = 'FCFA ' . N360_Tarifs::UNITES[ $n360_groupe['unite'] ]; ?>

						<?php if ( 'formules' === $n360_groupe['forme'] ) : ?>
							<div class="n360-groupe" data-exclusif>
								<div class="n360-groupe__tete"><h3><?php echo esc_html( $n360_groupe['titre'] ); ?></h3><p><?php echo esc_html( $n360_unite ); ?></p></div>
								<ul class="n360-formules" style="--n:<?php echo esc_attr( count( $n360_groupe['lignes'] ) ); ?>">
									<?php foreach ( $n360_groupe['lignes'] as $n360_cle => $n360_l ) : ?>
										<li class="n360-formule">
											<div class="n360-formule__haut">
												<h4><?php echo esc_html( $n360_l['nom'] ); ?></h4>
												<?php echo $n360_case( $n360_cle, 'Choisir' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											</div>
											<div class="n360-formule__prix"><?php echo n360_enseigne( N360_Tarifs::prix( $n360_l['prix'] ), array( 'balise' => 'p' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><p><?php echo esc_html( $n360_unite ); ?></p></div>
											<ul class="n360-planche">
												<li>
													<span class="n360-planche__formes" aria-hidden="true"><?php if ( $n360_l['publications'] > $n360_l['reels'] ) : ?><i class="est-publication" style="--q:<?php echo esc_attr( $n360_l['publications'] - $n360_l['reels'] ); ?>"></i><?php endif; ?><?php if ( $n360_l['reels'] ) : ?><i class="est-reel" style="--q:<?php echo esc_attr( $n360_l['reels'] ); ?>"></i><?php endif; ?></span>
													<?php echo esc_html( $n360_pluriel( $n360_l['publications'], 'publication', 'publications' ) . ( $n360_l['reels'] ? ', dont ' . $n360_pluriel( $n360_l['reels'], 'Reel', 'Reels' ) : '' ) ); ?>
												</li>
												<li>
													<span class="n360-planche__formes" aria-hidden="true"><i class="est-story" style="--q:<?php echo esc_attr( $n360_l['stories'] ); ?>"></i></span>
													<?php echo esc_html( $n360_pluriel( $n360_l['stories'], 'story', 'stories' ) . ' en plus' ); ?>
												</li>
												<li>
													<span class="n360-planche__formes" aria-hidden="true"><i class="est-seance" style="--q:<?php echo esc_attr( $n360_l['seances'] ); ?>"></i></span>
													<?php echo esc_html( $n360_pluriel( $n360_l['seances'], 'séance', 'séances' ) . ' photo et vidéo' ); ?>
												</li>
											</ul>
										</li>
									<?php endforeach; ?>
								</ul>
								<?php $n360_avec = wp_list_pluck( array_filter( $n360_groupe['lignes'], function ( $l ) { return ! empty( $l['plus'] ); } ), 'nom' ); ?>
								<div class="n360-inclus">
									<?php if ( ! empty( $n360_groupe['inclus'] ) ) : ?>
										<div><h4>Dans chaque formule</h4><ul><li><?php echo implode( '</li><li>', array_map( 'esc_html', n360_lignes( $n360_groupe['inclus'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul></div>
									<?php endif; ?>
									<?php if ( ! empty( $n360_groupe['plus'] ) && $n360_avec ) : ?>
										<div><h4><?php echo esc_html( 'Avec ' . implode( ' et ', $n360_avec ) . ', aussi' ); ?></h4><ul><li><?php echo implode( '</li><li>', array_map( 'esc_html', n360_lignes( $n360_groupe['plus'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul></div>
									<?php endif; ?>
								</div>
							</div>

						<?php elseif ( 'niveaux' === $n360_groupe['forme'] ) : ?>
							<div class="n360-groupe" data-exclusif>
								<ol class="n360-escalier" style="--n:<?php echo esc_attr( count( $n360_groupe['lignes'] ) ); ?>">
									<li class="n360-escalier__titre">
										<h3><?php echo esc_html( $n360_groupe['titre'] ); ?></h3>
										<?php if ( ! empty( $n360_groupe['phrase'] ) ) : ?>
											<p><?php echo esc_html( $n360_groupe['phrase'] ); ?></p>
										<?php endif; ?>
									</li>
									<?php
									$n360_i     = 0;
									$n360_avant = '';
									foreach ( $n360_groupe['lignes'] as $n360_cle => $n360_l ) :
										++$n360_i;
										?>
										<li class="n360-marche" style="--i:<?php echo esc_attr( $n360_i ); ?>">
											<div class="n360-marche__tete">
												<div class="n360-marche__nom"><h4><?php echo esc_html( $n360_l['nom'] ); ?></h4><?php echo $n360_case( $n360_cle, 'Choisir' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
												<p class="n360-marche__prix"><strong><?php echo esc_html( N360_Tarifs::prix( $n360_l['prix'] ) ); ?></strong> <?php echo esc_html( $n360_unite ); ?></p>
											</div>
											<div class="n360-marche__bloc">
												<?php if ( $n360_avant ) : ?>
													<p>Tout <?php echo esc_html( $n360_avant ); ?>, et en plus :</p>
												<?php endif; ?>
												<ul><li><?php echo implode( '</li><li>', array_map( 'esc_html', n360_lignes( $n360_l['texte'] ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
											</div>
										</li>
										<?php
										$n360_avant = $n360_l['nom'];
									endforeach;
									?>
								</ol>
							</div>

						<?php else : ?>
							<div class="n360-groupe">
								<div class="n360-groupe__tete"><h3><?php echo esc_html( $n360_groupe['titre'] ); ?></h3><p><?php echo esc_html( $n360_unite ); ?></p></div>
								<ul class="n360-prix-liste">
									<?php foreach ( $n360_groupe['lignes'] as $n360_cle => $n360_l ) : ?>
										<li class="n360-prix">
											<?php echo $n360_case( $n360_cle, 'Ajouter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
											<h4><?php echo esc_html( $n360_l['nom'] ); ?></h4>
											<p class="n360-prix__texte"><?php echo esc_html( $n360_l['texte'] ); ?></p>
											<p class="n360-prix__montant<?php echo $n360_l['prix'] ? '' : ' est-devis'; ?>"><strong><?php echo esc_html( N360_Tarifs::prix( $n360_l['prix'] ) ); ?></strong><?php echo $n360_l['prix'] ? ' <span>FCFA</span>' : ''; ?></p>
										</li>
									<?php endforeach; ?>
								</ul>
								<?php if ( ! empty( $n360_groupe['phrase'] ) ) : ?>
									<p class="n360-groupe__phrase"><?php echo esc_html( $n360_groupe['phrase'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endforeach; ?>

	<div class="n360-ticket" data-ticket>
		<div class="n360-cadre">
			<div class="n360-ticket__detail" id="n360-ticket-detail" data-ticket-detail hidden>
				<h2>Votre estimation</h2>
				<ul data-ticket-lignes></ul>
				<p>Ce sont des tarifs de départ. Le devis confirme les quantités, les formats et les délais.<?php echo N360_Tarifs::mention() ? ' ' . esc_html( N360_Tarifs::mention() ) : ''; ?></p>
				<button type="button" data-ticket-vider>Tout retirer</button>
			</div>
			<div class="n360-ticket__bas">
				<button type="button" class="n360-ticket__ouvrir" aria-expanded="false" aria-controls="n360-ticket-detail" data-ticket-ouvrir hidden><span data-ticket-nombre></span></button>
				<p class="n360-ticket__total" role="status" data-ticket-total>Cochez les prestations qui vous intéressent.</p>
				<div class="n360-actions">
					<?php if ( n360_whatsapp() ) : ?>
						<a class="n360-bouton n360-bouton--trait" href="<?php echo esc_url( n360_whatsapp( 'Bonjour, je souhaite un devis.' ) ); ?>" target="_blank" rel="noopener" data-ticket-whatsapp="<?php echo esc_url( n360_whatsapp() ); ?>">WhatsApp</a>
					<?php endif; ?>
					<button type="submit" class="n360-bouton"><?php echo esc_html( $a['bouton'] ); ?></button>
				</div>
			</div>
		</div>
	</div>
</form>
