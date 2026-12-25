<?php
/**
 * Formulaire de devis et coordonnées.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_poles  = N360_Types::liste( 'nc_service', array( 'numberposts' => 12 ) );
$n360_outils = N360_Types::liste( 'n360_solution', array( 'numberposts' => 6 ) );
$n360_choix  = isset( $_GET['poles'] ) && is_string( $_GET['poles'] ) ? array_map( 'sanitize_title', explode( ',', wp_unslash( $_GET['poles'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Présélection nettoyée.
$n360_retour = N360_Contact::retour();
$n360_err    = $n360_retour ? $n360_retour['erreurs'] : array();
$n360_coord  = N360_Sections::oui( $a['coordonnees'] );
$n360_wa     = n360_whatsapp( 'Bonjour, je souhaite vous parler d’un projet.' );

$n360_ligne = function ( $nom, $libelle, $type, $attr, $requis ) use ( $n360_err ) {
	$e = isset( $n360_err[ $nom ] ) ? $n360_err[ $nom ] : '';
	printf(
		'<p class="n360-saisie"><label for="n360-%1$s">%2$s%3$s</label>%4$s<span class="n360-saisie__erreur" id="n360-%1$s-erreur" data-erreur="%1$s">%5$s</span></p>',
		esc_attr( $nom ),
		esc_html( $libelle ),
		$requis ? '' : ' <span>facultatif</span>',
		'zone' === $type
			? sprintf( '<textarea id="n360-%1$s" name="%1$s" rows="6" %2$s %3$s></textarea>', esc_attr( $nom ), $attr, $requis ? 'required' : '' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs fixes.
			: sprintf( '<input id="n360-%1$s" name="%1$s" type="%2$s" %3$s %4$s>', esc_attr( $nom ), esc_attr( $type ), $attr, $requis ? 'required' : '' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributs fixes.
		esc_html( $e )
	);
};
?>
<section class="n360-contact" id="devis">
	<div class="n360-cadre n360-contact__grille<?php echo $n360_coord ? '' : ' n360-contact__grille--seul'; ?>">
		<form class="n360-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-devis-form novalidate>
			<?php if ( $a['sous_titre'] ) : ?>
				<h2><?php echo esc_html( $a['sous_titre'] ); ?></h2>
			<?php endif; ?>
			<input type="hidden" name="action" value="n360_devis">
			<input type="hidden" name="jeton" value="<?php echo esc_attr( N360_Contact::jeton() ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_url( (string) get_permalink() ); ?>">
			<p class="n360-piege" aria-hidden="true"><label>Laissez ce champ vide <input type="text" name="site_web" tabindex="-1" autocomplete="off"></label></p>

			<fieldset class="n360-choix">
				<legend>De quoi avez-vous besoin ?</legend>
				<?php foreach ( array_merge( $n360_poles, $n360_outils ) as $n360_p ) : ?>
					<label><input type="checkbox" name="poles[]" value="<?php echo esc_attr( $n360_p->post_name ); ?>" <?php checked( in_array( $n360_p->post_name, $n360_choix, true ) ); ?>><span><?php echo esc_html( n360_champ( $n360_p->ID, 'court' ) ? n360_champ( $n360_p->ID, 'court' ) : $n360_p->post_title ); ?></span></label>
				<?php endforeach; ?>
			</fieldset>

			<div class="n360-form__deux">
				<?php
				$n360_ligne( 'nom', 'Votre nom', 'text', 'autocomplete="name"', true );
				$n360_ligne( 'organisation', 'Votre organisation', 'text', 'autocomplete="organization"', false );
				$n360_ligne( 'email', 'E-mail', 'email', 'autocomplete="email" inputmode="email"', true );
				$n360_ligne( 'telephone', 'Téléphone ou WhatsApp', 'tel', 'autocomplete="tel" inputmode="tel"', false );
				?>
			</div>
			<?php $n360_ligne( 'message', 'Votre projet', 'zone', 'placeholder="Votre activité, ce que vous voulez changer, votre échéance."', true ); ?>
			<p class="n360-saisie n360-saisie--case">
				<label><input type="checkbox" name="accord" value="1" required><span>J’accepte que mes informations soient utilisées pour traiter ma demande.</span></label>
				<span class="n360-saisie__erreur" data-erreur="accord"><?php echo esc_html( isset( $n360_err['accord'] ) ? $n360_err['accord'] : '' ); ?></span>
			</p>
			<p class="n360-form__envoi"><button class="n360-bouton" type="submit"><?php echo esc_html( $a['bouton'] ); ?></button></p>
			<p class="n360-form__message<?php echo $n360_retour ? ( $n360_retour['ok'] ? ' est-ok' : ' est-souci' ) : ''; ?>" role="status" data-message><?php echo $n360_retour ? esc_html( $n360_retour['message'] ) : ''; ?></p>
		</form>

		<?php if ( $n360_coord ) : ?>
			<div class="n360-coord">
				<?php if ( n360_reglage( 'telephone' ) ) : ?>
					<p><span>Téléphone</span><a href="<?php echo esc_url( n360_tel(), array( 'tel' ) ); ?>"><?php echo esc_html( n360_reglage( 'telephone' ) ); ?></a></p>
				<?php endif; ?>
				<?php if ( $n360_wa ) : ?>
					<p><span>WhatsApp</span><a<?php echo n360_attributs_lien( $n360_wa ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Ouvrir une conversation</a></p>
				<?php endif; ?>
				<?php if ( n360_reglage( 'email' ) ) : ?>
					<p><span>E-mail</span><a href="mailto:<?php echo esc_attr( n360_reglage( 'email' ) ); ?>"><?php echo esc_html( n360_reglage( 'email' ) ); ?></a></p>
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
</section>
