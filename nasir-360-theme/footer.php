<?php
/**
 * Pied de page : le numéro de téléphone en enseigne, comme sur les devantures de Dakar.
 *
 * @package Nasir360Theme
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<?php
if ( ! function_exists( 'elementor_theme_do_location' ) || ! elementor_theme_do_location( 'footer' ) ) :
	$n360t_tel = n360t_reglage( 'telephone' );
	$n360t_wa  = function_exists( 'n360_whatsapp' ) ? n360_whatsapp( 'Bonjour, je souhaite vous parler d’un projet.' ) : '';
	$n360t_nom = n360t_reglage( 'nom', get_bloginfo( 'name' ) );
	?>
<footer class="n360t-pied">
	<div class="n360t-cadre">
		<?php if ( $n360t_tel && function_exists( 'n360_tel' ) ) : ?>
			<a class="n360t-pied__tel" href="<?php echo esc_url( n360_tel(), array( 'tel' ) ); ?>" aria-label="<?php echo esc_attr( 'Appeler le ' . $n360t_tel ); ?>">
				<?php
				// Sur téléphone, le numéro passe sur deux rangées, après l'indicatif et le préfixe.
				$n360t_parts = preg_split( '/\s+/', trim( $n360t_tel ) );
				$n360t_coupe = count( $n360t_parts ) > 3 ? implode( ' ', array_slice( $n360t_parts, 0, 2 ) ) . ' | ' . implode( ' ', array_slice( $n360t_parts, 2 ) ) : $n360t_tel;
				n360t_enseigne( $n360t_coupe, array( 'balise' => 'p', 'hauteur' => 1 ) );
				?>
			</a>
		<?php endif; ?>
		<div class="n360t-pied__colonnes">
			<div class="n360t-pied__agence">
				<?php n360t_logo(); ?>
				<p><?php echo esc_html( n360t_reglage( 'signature', get_bloginfo( 'description' ) ) ); ?></p>
				<a class="n360t-bouton" href="<?php echo esc_url( n360t_contact() ); ?>" data-devis-suivi>Demander un devis</a>
			</div>
			<?php if ( class_exists( 'N360_Types' ) ) : ?>
				<?php $n360t_services = N360_Types::liste( 'nc_service', array( 'numberposts' => 8 ) ); ?>
				<?php if ( $n360t_services ) : ?>
					<nav aria-labelledby="n360t-pied-services">
						<h2 id="n360t-pied-services">Services</h2>
						<ul>
							<?php foreach ( $n360t_services as $n360t_s ) : ?>
								<li><a href="<?php echo esc_url( get_permalink( $n360t_s ) ); ?>"><?php echo esc_html( $n360t_s->post_title ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php endif; ?>
				<?php $n360t_solutions = N360_Types::liste( 'n360_solution', array( 'numberposts' => 6 ) ); ?>
				<nav aria-labelledby="n360t-pied-agence">
					<?php if ( $n360t_solutions ) : ?>
						<h2>Solutions</h2>
						<ul>
							<?php foreach ( $n360t_solutions as $n360t_s ) : ?>
								<li><a href="<?php echo esc_url( get_permalink( $n360t_s ) ); ?>"><?php echo esc_html( $n360t_s->post_title ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
					<h2 id="n360t-pied-agence">Agence</h2>
					<?php wp_nav_menu( array( 'theme_location' => 'n360_pied', 'container' => false, 'depth' => 1, 'fallback_cb' => false ) ); ?>
				</nav>
			<?php endif; ?>
			<div class="n360t-pied__contact">
				<h2>Contact</h2>
				<address>
					<?php if ( n360t_reglage( 'email' ) ) : ?>
						<a href="mailto:<?php echo esc_attr( n360t_reglage( 'email' ) ); ?>"><?php echo str_replace( '@', '@<wbr>', esc_html( n360t_reglage( 'email' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Échappé, puis un point de coupure après l'arobase. ?></a><br>
					<?php endif; ?>
					<?php if ( $n360t_wa ) : ?>
						<a href="<?php echo esc_url( $n360t_wa ); ?>" target="_blank" rel="noopener">Écrire sur WhatsApp</a><br>
					<?php endif; ?>
					<?php if ( n360t_reglage( 'adresse' ) ) : ?>
						<span><?php echo esc_html( n360t_reglage( 'adresse' ) ); ?><br><?php echo esc_html( n360t_reglage( 'ville' ) . ', ' . n360t_reglage( 'pays' ) ); ?></span>
					<?php endif; ?>
				</address>
				<ul class="n360t-reseaux">
					<?php
					foreach ( array( 'linkedin' => 'LinkedIn', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X', 'tiktok' => 'TikTok', 'youtube' => 'YouTube' ) as $n360t_r => $n360t_libelle ) :
						$n360t_url = n360t_reglage( $n360t_r );
						if ( ! $n360t_url ) {
							continue;
						}
						?>
						<li><a href="<?php echo esc_url( $n360t_url ); ?>" target="_blank" rel="noopener me"><?php echo n360t_reseau( $n360t_r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Dessin fixe. ?><span class="screen-reader-text"><?php echo esc_html( $n360t_libelle ); ?></span></a></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<p class="n360t-pied__bas">
			<span>© <?php echo esc_html( wp_date( 'Y' ) . ' ' . $n360t_nom ); ?>. Tous droits réservés.</span>
			<?php $n360t_ml = get_page_by_path( 'mentions-legales' ); ?>
			<?php if ( $n360t_ml ) : ?>
				<a href="<?php echo esc_url( get_permalink( $n360t_ml ) ); ?>"><?php echo esc_html( get_the_title( $n360t_ml ) ); ?></a>
			<?php endif; ?>
		</p>
	</div>
</footer>
	<?php if ( $n360t_tel && ! is_page( 'contact' ) ) : ?>
<nav class="n360t-raccourcis" aria-label="Nous joindre" data-raccourcis>
	<a href="<?php echo esc_url( function_exists( 'n360_tel' ) ? n360_tel() : '', array( 'tel' ) ); ?>">Appeler</a>
	<?php if ( $n360t_wa ) : ?>
		<a href="<?php echo esc_url( $n360t_wa ); ?>" target="_blank" rel="noopener">WhatsApp</a>
	<?php endif; ?>
	<a href="<?php echo esc_url( n360t_contact() ); ?>" data-devis-suivi>Devis</a>
</nav>
	<?php endif; ?>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
