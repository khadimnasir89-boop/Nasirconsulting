<?php
/**
 * Espace du gérant. Les vues sont construites par assets/js/espace.js.
 */

defined( 'ABSPATH' ) || exit;

$title      = $restaurant->name . ', espace restaurant';
$styles     = array( 'base', 'espace' );
$body_class = 'espace';
require NResto_View::path( 'tete' );

$nresto_is_admin    = current_user_can( 'manage_options' );
$nresto_leave       = $nresto_is_admin ? admin_url( 'admin.php?page=nresto' ) : html_entity_decode( wp_logout_url( NResto_Router::url( 'espace' ) ), ENT_QUOTES );
$nresto_leave_label = $nresto_is_admin ? 'Tous les restaurants' : 'Se déconnecter';
?>
<header class="bar">
	<strong class="who" id="who"><?php echo esc_html( $restaurant->name ); ?></strong>
	<nav id="nav" aria-label="Espace restaurant">
		<a href="#commandes">Commandes <b id="nav-new" hidden></b></a>
		<a href="#cuisine">Cuisine <b id="nav-kitchen" hidden></b></a>
		<a href="#menu">Menu</a>
		<a href="#tables">Tables et QR</a>
		<a href="#caisse">Caisse</a>
		<a href="#reglages">Réglages</a>
	</nav>
	<div class="bar-end">
		<button type="button" class="switch" id="open" role="switch" aria-checked="true"><i></i><span></span></button>
		<a href="<?php echo esc_url( $nresto_leave ); ?>"><?php echo esc_html( $nresto_leave_label ); ?></a>
	</div>
</header>
<p class="strip strip-off" id="offline" role="status" hidden>Connexion perdue. Les nouvelles commandes n’arrivent plus sur cet écran. Vérifiez le Wi-Fi.</p>
<button type="button" class="strip strip-sound" id="sound" hidden>Appuyez ici pour entendre les nouvelles commandes</button>
<main id="view" tabindex="-1"></main>
<div class="toast" id="toast" role="status"></div>
<dialog class="box" id="box"></dialog>
<script>window.NRESTO=<?php
NResto_Router::json(
	array(
		'api'       => rest_url( 'nresto/v1/' ),
		'nonce'     => wp_create_nonce( 'wp_rest' ),
		'ajax'      => admin_url( 'admin-ajax.php' ),
		'rid'       => $restaurant->id,
		'live'      => NResto_Live::url( $restaurant->live_key ),
		'print'     => add_query_arg( $nresto_is_admin ? array( 'restaurant' => $restaurant->id ) : array(), NResto_Router::url( 'impression' ) ),
		'admin'     => $nresto_is_admin,
		'leave'     => array( $nresto_leave, $nresto_leave_label ),
		'operators' => NResto_Restaurants::OPERATORS + array( 'card' => 'Carte bancaire', 'cash' => 'Espèces' ),
	)
);
?>;</script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/commun.js' ) ); ?>"></script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/vendor-qrcode.js' ) ); ?>"></script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/espace.js' ) ); ?>"></script>
</body>
</html>
