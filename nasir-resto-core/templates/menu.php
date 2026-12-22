<?php
/**
 * Menu ouvert par le QR code d'une table.
 */

defined( 'ABSPATH' ) || exit;

$title  = $restaurant->name . ', ' . $table->name;
$color  = $restaurant->color;
$styles = array( 'base', 'client' );
$logo   = nresto_image( $restaurant->logo_id );
$menu   = array_values( array_filter( $menu, function ( $c ) { return (bool) $c['items']; } ) );
require NResto_View::path( 'tete' );
?>
<header class="menu-head">
	<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="" width="56" height="56"><?php endif; ?>
	<h1><?php echo esc_html( $restaurant->name ); ?></h1>
	<span class="table-sign"><?php echo esc_html( $table->name ); ?></span>
	<?php if ( $restaurant->settings['welcome'] ) : ?><p style="grid-column:1/-1"><?php echo esc_html( $restaurant->settings['welcome'] ); ?></p><?php endif; ?>
</header>
<div id="running"></div>
<?php if ( ! $restaurant->is_open ) : ?>
<p class="notice-closed">Le restaurant ne prend pas de commande pour le moment. Vous pouvez consulter le menu.</p>
<?php endif; ?>

<?php if ( ! $menu ) : ?>
<main class="solo"><h2>Le menu arrive bientôt</h2><p>Demandez la carte à un serveur.</p></main>
<?php else : ?>
<nav class="cats" aria-label="Catégories">
	<?php foreach ( $menu as $nresto_c ) : ?><a href="#c<?php echo (int) $nresto_c['id']; ?>"><?php echo esc_html( $nresto_c['name'] ); ?></a><?php endforeach; ?>
</nav>
<main class="dishes">
	<?php foreach ( $menu as $nresto_c ) : ?>
	<section id="c<?php echo (int) $nresto_c['id']; ?>">
		<h2><?php echo esc_html( $nresto_c['name'] ); ?></h2>
		<ul>
		<?php foreach ( $nresto_c['items'] as $nresto_i ) : ?>
			<li class="dish<?php echo $nresto_i['available'] ? '' : ' off'; ?>" data-id="<?php echo (int) $nresto_i['id']; ?>">
				<div>
					<h3><?php echo esc_html( $nresto_i['name'] ); ?></h3>
					<?php if ( $nresto_i['description'] ) : ?><p class="desc"><?php echo esc_html( $nresto_i['description'] ); ?></p><?php endif; ?>
					<p class="price num"><?php echo esc_html( nresto_money( $nresto_i['price'] ) ); ?></p>
				</div>
				<div class="side">
					<?php if ( $nresto_i['image'] ) : ?><img src="<?php echo esc_url( $nresto_i['image'] ); ?>" alt="" width="104" height="104" loading="lazy"><?php endif; ?>
					<?php if ( ! $nresto_i['available'] ) : ?>
					<span class="gone">Épuisé</span>
					<?php elseif ( $restaurant->is_open ) : ?>
					<div class="qty" data-n="0">
						<button type="button" class="less" aria-label="Retirer un <?php echo esc_attr( $nresto_i['name'] ); ?>">−</button>
						<output>0</output>
						<button type="button" class="more" aria-label="Ajouter un <?php echo esc_attr( $nresto_i['name'] ); ?>">+</button>
					</div>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
		</ul>
	</section>
	<?php endforeach; ?>
</main>

<div class="basket"><button type="button" id="open-basket"><b class="num" id="basket-n">0</b><span>Voir ma commande</span><span class="num" id="basket-sum"></span></button></div>

<dialog class="sheet" id="sheet" aria-labelledby="sheet-title">
	<form id="order-form">
		<div class="sheet-head"><h2 id="sheet-title">Votre commande, <?php echo esc_html( $table->name ); ?></h2><button type="button" class="sheet-close" id="close-sheet">Fermer</button></div>
		<div class="sheet-body">
			<ul class="lines" id="lines"></ul>
			<label class="field"><span>Votre prénom (facultatif)</span><input class="input" id="customer" maxlength="60" autocomplete="given-name"></label>
			<label class="field"><span>Message pour le restaurant (facultatif)</span><input class="input" id="note" maxlength="300" placeholder="Allergie, chaise bébé…"></label>
		</div>
		<div class="sheet-foot">
			<p class="alert" id="order-error" role="alert" hidden></p>
			<p class="sum"><span>Total</span><span class="num" id="sheet-sum"></span></p>
			<button class="btn btn-wide" id="send">Envoyer la commande</button>
			<p class="hint">Rien à payer maintenant. Vous réglez ensuite, quand vous voulez.</p>
		</div>
	</form>
</dialog>
<?php endif; ?>
<script>window.NRESTO=<?php
NResto_Router::json(
	array(
		'api'   => rest_url( 'nresto/v1/' ),
		'rid'   => $restaurant->id,
		'table' => $table->token,
		'track' => NResto_Router::url( 'suivi', 'JETON' ),
		'items' => array_reduce(
			$menu,
			function ( $all, $c ) {
				foreach ( $c['items'] as $i ) {
					$all[] = array( 'id' => $i['id'], 'name' => $i['name'], 'price' => $i['price'], 'ok' => $i['available'] );
				}
				return $all;
			},
			array()
		),
	)
);
?>;</script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/commun.js' ) ); ?>"></script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/menu.js' ) ); ?>"></script>
</body>
</html>
