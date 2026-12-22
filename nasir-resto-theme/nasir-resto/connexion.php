<?php
/**
 * Connexion du gérant, dans l'habillage du site. Remplace le modèle du Core. Variable : $error.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'pre_get_document_title',
	function () {
		return 'Espace restaurant, ' . get_bloginfo( 'name' );
	}
);
get_header();
?>
<section class="login">
	<div class="wrap">
		<div>
			<h1>Espace restaurant</h1>
			<p class="lead">Recevez les commandes de vos tables, envoyez-les en cuisine et tenez votre menu à jour.</p>
		</div>
		<div class="login-box">
			<?php require NRESTO_PATH . 'templates/connexion-formulaire.php'; ?>
			<p><a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">Mot de passe oublié</a></p>
		</div>
	</div>
</section>
<?php
get_footer();
