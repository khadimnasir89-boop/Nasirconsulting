<?php
defined( 'ABSPATH' ) || exit;

$styles = array( 'base' );
require NResto_View::path( 'tete' );
?>
<main class="solo">
	<h1><?php echo esc_html( $title ); ?></h1>
	<p><?php echo esc_html( $text ); ?></p>
	<?php if ( is_user_logged_in() && ! current_user_can( 'manage_options' ) ) : ?>
	<a class="btn btn-line" href="<?php echo esc_url( wp_logout_url( NResto_Router::url( 'espace' ) ) ); ?>">Se déconnecter</a>
	<?php endif; ?>
</main>
</body>
</html>
