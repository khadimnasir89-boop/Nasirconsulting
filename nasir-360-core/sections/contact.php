<?php
/**
 * Formulaire de devis et coordonnées.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Préremplissage d'un formulaire public, nettoyé ici.
$n360_choix = isset( $_GET['poles'] ) && is_string( $_GET['poles'] ) ? N360_Contact::actuels( array_map( 'sanitize_title', explode( ',', wp_unslash( $_GET['poles'] ) ) ) ) : array();
$n360_motif = isset( $_GET['motif'] ) && is_string( $_GET['motif'] ) ? sanitize_key( wp_unslash( $_GET['motif'] ) ) : 'devis';
$n360_de    = isset( $_GET['de'] ) && is_string( $_GET['de'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_GET['de'] ) ), 0, 160 ) : '';
$n360_prises = isset( $_GET['tarifs'] ) ? N360_Tarifs::choisies( wp_unslash( $_GET['tarifs'] ) ) : array();
// phpcs:enable
foreach ( $n360_prises as $n360_l ) {
	$n360_choix = array_unique( array_merge( $n360_choix, $n360_l['services'] ) );
}
$n360_retour  = N360_Contact::retour();
$n360_err     = $n360_retour ? $n360_retour['erreurs'] : array();
$n360_coord   = N360_Sections::oui( $a['coordonnees'] );
$n360_wa      = n360_whatsapp( 'Bonjour, je souhaite vous parler d’un projet.' );
$n360_tel     = n360_tel();
$n360_email   = n360_reglage( 'email' );
$n360_donnees = n360_attributs_lien( $a['donnees'] );

/*
 * Un champ : son libellé, son aide, puis l'erreur éventuelle, juste en dessous.
 */
$n360_ligne = function ( $nom, $libelle, $type, $attr, $requis, $aide = '', $classe = '' ) use ( $n360_err ) {
	$e       = isset( $n360_err[ $nom ] ) ? $n360_err[ $nom ] : '';
	$decrit  = ( $aide ? 'n360-' . $nom . '-aide ' : '' ) . 'n360-' . $nom . '-erreur';
	$communs = sprintf( 'id="n360-%1$s" name="%1$s" aria-describedby="%2$s"%3$s%4$s %5$s', esc_attr( $nom ), esc_attr( $decrit ), $requis ? ' required' : '', $e ? ' aria-invalid="true"' : '', $attr );
	if ( 'zone' === $type ) {
		$champ = '<textarea ' . $communs . ' rows="7"></textarea>';
	} elseif ( is_array( $type ) ) {
		$champ = '<select ' . $communs . '>' . implode( '', $type ) . '</select>';
	} else {
		$champ = '<input type="' . esc_attr( $type ) . '" ' . $communs . '>';
	}
	printf(
		'<div class="n360-saisie %1$s"><label for="n360-%2$s">%3$s <span>%4$s</span></label>%5$s%6$s<span class="n360-saisie__erreur" id="n360-%2$s-erreur" data-erreur="%2$s">%7$s</span></div>',
		esc_attr( $classe ),
		esc_attr( $nom ),
		esc_html( $libelle ),
		$requis ? 'obligatoire' : 'facultatif',
		$aide ? '<span class="n360-saisie__aide" id="n360-' . esc_attr( $nom ) . '-aide">' . esc_html( $aide ) . '</span>' : '',
		$champ, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs fixes, valeurs échappées à la construction.
		esc_html( $e )
	);
};
$n360_options = function ( $liste, $choisi, $cles = true ) {
	$o = array();
	foreach ( $liste as $cle => $nom ) {
		$v   = $cles ? $cle : $nom;
		$o[] = '<option value="' . esc_attr( $v ) . '"' . selected( $v, $choisi, false ) . '>' . esc_html( $nom ) . '</option>';
	}
	return $o;
};
?>
<section class="n360-contact" id="devis">
	<div class="n360-cadre">
		<?php if ( $n360_coord ) : ?>
			<ul class="n360-joindre">
				<?php if ( $n360_tel ) : ?>
					<li><a href="<?php echo esc_url( $n360_tel, array( 'tel' ) ); ?>"><span>Appeler</span> <strong><?php echo esc_html( n360_reglage( 'telephone' ) ); ?></strong></a></li>
				<?php endif; ?>
				<?php if ( $n360_wa ) : ?>
					<li><a<?php echo n360_attributs_lien( $n360_wa ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><span>WhatsApp</span> <strong>Ouvrir une conversation</strong></a></li>
				<?php endif; ?>
				<?php if ( $n360_email ) : ?>
					<li><a href="mailto:<?php echo esc_attr( $n360_email ); ?>"><span>E-mail</span> <strong><?php echo n360_email_html( $n360_email ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?></strong></a></li>
				<?php endif; ?>
			</ul>
		<?php endif; ?>
		<div class="n360-contact__grille<?php echo $n360_coord ? '' : ' n360-contact__grille--seul'; ?>">
			<form class="n360-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-devis-form novalidate>
				<?php if ( $a['sous_titre'] ) : ?>
					<h2><?php echo esc_html( $a['sous_titre'] ); ?></h2>
				<?php endif; ?>
				<input type="hidden" name="action" value="n360_devis">
				<input type="hidden" name="jeton" value="<?php echo esc_attr( N360_Contact::jeton() ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_url( (string) get_permalink() ); ?>">
				<input type="hidden" name="origine" value="<?php echo esc_attr( $n360_de ); ?>">
				<p class="n360-piege" aria-hidden="true"><label>Laissez ce champ vide <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></p>

				<div class="n360-estimation" id="estimation" data-estimation data-prix="<?php echo esc_attr( N360_Tarifs::en_vigueur() ); ?>"<?php echo $n360_prises ? '' : ' hidden'; ?>>
					<h3>Votre estimation</h3>
					<ul data-estimation-lignes>
						<?php foreach ( $n360_prises as $n360_l ) : ?>
							<li<?php echo N360_Tarifs::donnees( $n360_l ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?>><span><?php echo esc_html( $n360_l['complet'] ); ?></span> <strong><?php echo esc_html( N360_Tarifs::prix_complet( $n360_l ) ); ?></strong></li>
						<?php endforeach; ?>
					</ul>
					<dl class="n360-estimation__total" data-estimation-total>
						<?php foreach ( N360_Tarifs::bas_de_facture( N360_Tarifs::totaux( $n360_prises ) ) as $n360_quoi => $n360_montant ) : ?>
							<div><dt><?php echo esc_html( $n360_quoi ); ?></dt><dd><?php echo esc_html( $n360_montant ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
					<p>Le devis confirme les quantités, les formats et les délais.<?php echo N360_Tarifs::mention() ? ' ' . esc_html( N360_Tarifs::mention() ) : ''; ?>
						<?php if ( N360_Tarifs::page() ) : ?>
							<a class="n360-lien" href="<?php echo esc_url( N360_Tarifs::page() ); ?>">Modifier ma sélection</a>
						<?php endif; ?>
					</p>
					<input type="hidden" name="tarifs" value="<?php echo esc_attr( implode( ',', array_keys( $n360_prises ) ) ); ?>">
				</div>

				<?php $n360_ligne( 'motif', 'Motif', $n360_options( N360_Contact::motifs(), $n360_motif ), '', true, '', 'n360-saisie--motif' ); ?>

				<fieldset class="n360-choix">
					<legend>Services <span>plusieurs choix possibles</span></legend>
					<?php foreach ( N360_Contact::choix() as $n360_slug => $n360_nom ) : ?>
						<label><input type="checkbox" name="poles[]" value="<?php echo esc_attr( $n360_slug ); ?>" <?php checked( in_array( $n360_slug, $n360_choix, true ) ); ?>><span><?php echo esc_html( $n360_nom ); ?></span></label>
					<?php endforeach; ?>
					<div class="n360-choix__bas">
						<p role="status" data-compte><?php echo $n360_choix ? esc_html( count( $n360_choix ) > 1 ? count( $n360_choix ) . ' services sélectionnés' : '1 service sélectionné' ) : 'Aucun service sélectionné'; ?></p>
						<button type="button" data-vider hidden>Réinitialiser</button>
					</div>
				</fieldset>

				<div class="n360-form__deux">
					<?php
					$n360_ligne( 'nom', 'Nom et prénom', 'text', 'autocomplete="name"', true );
					$n360_ligne( 'email', 'E-mail', 'email', 'autocomplete="email" inputmode="email"', true );
					$n360_ligne( 'telephone', 'Téléphone ou WhatsApp', 'tel', 'autocomplete="tel" inputmode="tel" placeholder="+221 77 000 00 00"', false, 'Recommandé, avec l’indicatif du pays.' );
					$n360_ligne( 'organisation', 'Organisation', 'text', 'autocomplete="organization"', false, 'Pour les entreprises et les institutions.' );
					?>
				</div>
				<?php $n360_ligne( 'message', 'Votre projet', 'zone', '', true, 'Que voulez-vous obtenir ? À qui vous adressez-vous ? Pour quand ?' ); ?>
				<div class="n360-form__deux">
					<?php
					$n360_ligne( 'budget', 'Budget en FCFA', $n360_options( N360_Contact::budgets(), 'À définir', false ), '', false );
					$n360_ligne( 'debut', 'Date de début souhaitée', 'date', 'min="' . esc_attr( wp_date( 'Y-m-d' ) ) . '"', false );
					?>
				</div>
				<div class="n360-saisie n360-saisie--case">
					<label><input type="checkbox" name="accord" value="1" required aria-describedby="n360-accord-erreur"><span>J’accepte que mes informations soient utilisées pour traiter ma demande.</span></label>
					<?php if ( $n360_donnees ) : ?>
						<a class="n360-lien"<?php echo $n360_donnees; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?>>Ce que nous faisons de vos données</a>
					<?php endif; ?>
					<span class="n360-saisie__erreur" id="n360-accord-erreur" data-erreur="accord"><?php echo esc_html( isset( $n360_err['accord'] ) ? $n360_err['accord'] : '' ); ?></span>
				</div>
				<p class="n360-form__envoi"><button class="n360-bouton" type="submit"><?php echo esc_html( $a['bouton'] ); ?></button></p>
				<p class="n360-form__message<?php echo $n360_retour ? ( $n360_retour['ok'] ? ' est-ok' : ' est-souci' ) : ''; ?>" role="status" tabindex="-1" data-message><?php echo $n360_retour ? esc_html( $n360_retour['message'] ) : ''; ?></p>
			</form>

			<?php if ( $n360_coord ) : ?>
				<div class="n360-coord">
					<?php if ( $n360_tel ) : ?>
						<p class="n360-coord__direct"><span>Téléphone</span><a href="<?php echo esc_url( $n360_tel, array( 'tel' ) ); ?>"><?php echo esc_html( n360_reglage( 'telephone' ) ); ?></a></p>
					<?php endif; ?>
					<?php if ( $n360_wa ) : ?>
						<p class="n360-coord__direct"><span>WhatsApp</span><a<?php echo n360_attributs_lien( $n360_wa ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Ouvrir une conversation</a></p>
					<?php endif; ?>
					<?php if ( $n360_email ) : ?>
						<p class="n360-coord__direct"><span>E-mail</span><a href="mailto:<?php echo esc_attr( $n360_email ); ?>"><?php echo n360_email_html( $n360_email ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé dans la fonction. ?></a></p>
					<?php endif; ?>
					<p><span>Adresse</span><?php echo esc_html( n360_reglage( 'adresse' ) ); ?><br><?php echo esc_html( n360_reglage( 'ville' ) . ', ' . n360_reglage( 'pays' ) ); ?>
						<?php if ( n360_reglage( 'itineraire' ) ) : ?>
							<br><a class="n360-lien"<?php echo n360_attributs_lien( n360_reglage( 'itineraire' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Voir l’itinéraire</a>
						<?php endif; ?>
					</p>
					<?php if ( n360_reglage( 'horaires' ) ) : ?>
						<p><span>Horaires</span><?php echo nl2br( esc_html( n360_reglage( 'horaires' ) ) ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>
