<?php
/**
 * Suivi d'une commande et paiement.
 */

defined( 'ABSPATH' ) || exit;

$title      = 'Commande ' . (int) $order->number . ', ' . $restaurant->name;
$color      = $restaurant->color;
$styles     = array( 'base', 'client' );
$body_class = 'suivi';
require NResto_View::path( 'tete' );
?>
<div id="offline" class="offline" role="status" hidden>Connexion perdue. Nouvelle tentative…</div>
<main>
	<section class="beacon" id="beacon" aria-live="polite">
		<div class="wipe"></div>
		<div class="beacon-top"><span><?php echo esc_html( $restaurant->name ); ?></span><span class="table-sign"><?php echo esc_html( $order->table_name ); ?></span></div>
		<div class="beacon-main"><div class="dial" id="dial" aria-hidden="true"></div><div><h1 id="state-word"></h1><p id="state-text"></p></div></div>
		<ol class="steps" id="steps"></ol>
	</section>
	<div class="tabs" id="tabs" hidden></div>
	<div class="after">
		<div class="block" id="notify" hidden>
			<h2>Être prévenu même écran éteint</h2>
			<p class="hint">Recevez une notification à chaque étape de votre commande.</p>
			<button type="button" class="btn btn-wide" id="notify-on" style="margin-top:.85rem">Me prévenir</button>
		</div>
		<section class="block" id="pay"></section>
		<section class="block" id="detail"></section>
		<?php if ( $menu_url ) : ?><a class="btn btn-wide btn-line" id="more" href="<?php echo esc_url( $menu_url ); ?>">Commander autre chose</a><?php endif; ?>
	</div>
</main>
<script>window.NRESTO=<?php
NResto_Router::json(
	array(
		'api'     => rest_url( 'nresto/v1/' ),
		'rid'     => $restaurant->id,
		'name'    => $restaurant->name,
		'token'   => $order->token,
		'orders'  => $views,
		'options' => array_values( NResto_Payments::options( $restaurant ) ),
		'now'     => time(),
		'push'    => NResto_Push::public_key(),
		'worker'  => NRESTO_URL . 'assets/js/notifications.js',
	)
);
?>;</script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/commun.js' ) ); ?>"></script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/suivi.js' ) ); ?>"></script>
</body>
</html>
