<?php
/**
 * Connexion du gérant.
 */

defined( 'ABSPATH' ) || exit;

$title      = 'Espace restaurant, TerangaScan';
$styles     = array( 'base' );
$body_class = 'connexion';
require NResto_View::path( 'tete' );
?>
<main class="solo">
	<strong class="maker">TerangaScan</strong>
	<h1>Espace restaurant</h1>
	<p>Recevez les commandes de vos tables, envoyez-les en cuisine et tenez votre menu à jour.</p>
	<?php require NRESTO_PATH . 'templates/connexion-formulaire.php'; ?>
	<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Mot de passe oublié</a>
</main>
</body>
</html>
