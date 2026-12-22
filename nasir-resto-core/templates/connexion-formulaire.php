<?php
/**
 * Formulaire de connexion du gérant, commun au Core et aux thèmes. Variable : $error.
 */

defined( 'ABSPATH' ) || exit;
?>
<form method="post" action="<?php echo esc_url( NResto_Router::url( 'espace' ) ); ?>">
	<?php if ( $error ) : ?><p class="alert" role="alert"><?php echo esc_html( $error ); ?></p><?php endif; ?>
	<?php wp_nonce_field( 'nresto_login', '_wpnonce', false ); ?>
	<label class="field"><span>E-mail</span><input class="input" name="log" type="text" inputmode="email" autocomplete="username" autocapitalize="none" required></label>
	<label class="field"><span>Mot de passe</span><input class="input" name="pwd" type="password" autocomplete="current-password" required></label>
	<button class="btn btn-wide" name="nresto_login" value="1">Se connecter</button>
</form>
