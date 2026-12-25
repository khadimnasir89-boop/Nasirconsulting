<?php
/**
 * Appel à projet, en fin de page.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_titre  = $a['titre'] ? $a['titre'] : n360_reglage( 'appel_titre' );
$n360_texte  = $a['texte'] ? $a['texte'] : n360_reglage( 'appel_texte' );
$n360_bouton = $a['bouton'] ? $a['bouton'] : n360_reglage( 'appel_bouton', 'Demander un devis' );
$n360_wa     = n360_whatsapp( $a['whatsapp'] );
$n360_tel    = n360_tel();
?>
<section class="n360-appel">
	<?php echo n360_svg_nc( 'n360-appel__nc' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<div class="n360-cadre">
		<?php echo n360_enseigne( $n360_titre ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="n360-appel__bas">
			<p class="n360-appel__texte"><?php echo n360_texte( $n360_texte ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
			<div class="n360-actions n360-appel__actions">
				<a class="n360-bouton"<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $n360_bouton ); ?></a>
				<?php if ( $n360_tel ) : ?>
					<a class="n360-bouton n360-bouton--trait" href="<?php echo esc_url( $n360_tel, array( 'tel' ) ); ?>">Appeler<span class="screen-reader-text"> le <?php echo esc_html( n360_reglage( 'telephone' ) ); ?></span></a>
				<?php endif; ?>
				<?php if ( $n360_wa ) : ?>
					<a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( $n360_wa ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>WhatsApp</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
