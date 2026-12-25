<?php
/**
 * Derniers articles du blog.
 *
 * @var array $a Réglages.
 * @package Nasir360
 */

defined( 'ABSPATH' ) || exit;

$n360_articles = get_posts( array( 'numberposts' => max( 1, (int) $a['nombre'] ), 'suppress_filters' => false ) );
if ( ! $n360_articles ) {
	return;
}
?>
<section class="n360-bloc-s n360-journal">
	<div class="n360-cadre n360-journal__grille">
		<div class="n360-journal__tete">
			<?php echo n360_enseigne( $a['titre'], array( 'hauteur' => $a['hauteur'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php if ( $a['bouton'] ) : ?>
				<a class="n360-bouton n360-bouton--trait"<?php echo n360_attributs_lien( $a['lien'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html( $a['bouton'] ); ?></a>
			<?php endif; ?>
		</div>
		<ul class="n360-journal__liste">
			<?php foreach ( $n360_articles as $n360_p ) : ?>
				<li>
					<h3><a href="<?php echo esc_url( get_permalink( $n360_p ) ); ?>"><?php echo esc_html( get_the_title( $n360_p ) ); ?></a></h3>
					<p><?php echo esc_html( get_the_excerpt( $n360_p ) ); ?></p>
					<time datetime="<?php echo esc_attr( get_the_date( 'c', $n360_p ) ); ?>"><?php echo esc_html( get_the_date( 'j F Y', $n360_p ) ); ?></time>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
