<?php
/**
 * Encadré d'une page de service : prestations, avantages et demande de devis.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_id = (int) $a['service'] ? (int) $a['service'] : get_the_ID();
$n360_s  = $n360_id ? get_post( $n360_id ) : null;
if ( ! $n360_s || 'nc_service' !== $n360_s->post_type ) {
	if ( n360_dans_editeur() ) {
		echo '<p>Choisissez un service dans les réglages de ce bloc.</p>';
	}
	return;
}
$n360_blocs = array(
	'Prestations'            => n360_lignes( n360_champ( $n360_s->ID, 'prestations' ) ),
	'Les avantages pour vous' => n360_lignes( n360_champ( $n360_s->ID, 'avantages' ) ),
);
$n360_wa = n360_whatsapp( 'Bonjour, je souhaite un devis pour : ' . $n360_s->post_title . '.' );
?>
<aside class="n360-aside">
	<?php foreach ( $n360_blocs as $n360_nom => $n360_liste ) : ?>
		<?php if ( $n360_liste ) : ?>
			<h2><?php echo esc_html( $n360_nom ); ?></h2>
			<ul><li><?php echo implode( '</li><li>', array_map( 'esc_html', $n360_liste ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></li></ul>
		<?php endif; ?>
	<?php endforeach; ?>
	<div class="n360-actions">
		<a class="n360-bouton" href="<?php echo esc_url( N360_Medias::lien_devis( $n360_s->post_name, 'devis', $n360_s->post_title ) ); ?>" rel="nofollow"><?php echo esc_html( $a['bouton'] ); ?></a>
		<?php if ( $n360_wa ) : ?>
			<a class="n360-lien"<?php echo n360_attributs_lien( $n360_wa ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>Écrire sur WhatsApp</a>
		<?php endif; ?>
	</div>
</aside>
