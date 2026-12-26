<?php
/**
 * Questions fréquentes. Les réponses sont dans la page, même repliées : Google et les IA les lisent.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_questions = array();
foreach ( (array) $a['questions'] as $n360_q ) {
	if ( is_array( $n360_q ) && ! empty( $n360_q['question'] ) && ! empty( $n360_q['reponse'] ) ) {
		$n360_questions[] = $n360_q;
	}
}
if ( ! $n360_questions ) {
	return;
}
N360_Schema::faq( $n360_questions );
?>
<section class="n360-bloc-s n360-faq">
	<div class="n360-cadre n360-faq__grille">
		<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<div class="n360-faq__liste">
			<?php foreach ( $n360_questions as $n360_i => $n360_q ) : ?>
				<details<?php echo 0 === $n360_i ? ' open' : ''; ?>>
					<summary><h3><?php echo n360_lier( esc_html( $n360_q['question'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé juste avant. ?></h3></summary>
					<p><?php echo n360_texte( $n360_q['reponse'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
