<?php
/**
 * Menu ouvert par le QR code d'une table.
 */

defined( 'ABSPATH' ) || exit;

$title      = $restaurant->name . ', ' . $table->name;
$color      = $restaurant->color;
$styles     = array( 'base', 'client' );
$body_class = 'carte';
$logo       = nresto_image( $restaurant->logo_id );
$cover      = nresto_image( $restaurant->settings['cover_id'], 'large' );
$menu       = array_values( array_filter( $menu, function ( $c ) { return (bool) $c['items']; } ) );
$all_items  = $menu ? array_merge( ...array_column( $menu, 'items' ) ) : array();
$featured   = array_filter( $all_items, function ( $i ) { return $i['featured'] && $i['photo'] && $i['available']; } );
require NResto_View::path( 'tete' );
?>
<header class="menu-head<?php echo $cover ? ' with-cover' : ''; ?>">
	<?php if ( $cover ) : ?><img class="cover" src="<?php echo esc_url( $cover ); ?>" alt="" fetchpriority="high"><?php endif; ?>
	<span class="table-sign"><?php echo esc_html( $table->name ); ?></span>
	<div class="menu-name">
		<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="" width="60" height="60"><?php endif; ?>
		<div>
			<h1><?php echo esc_html( $restaurant->name ); ?></h1>
			<?php if ( $restaurant->settings['welcome'] ) : ?><p><?php echo esc_html( $restaurant->settings['welcome'] ); ?></p><?php endif; ?>
		</div>
	</div>
</header>
<div id="running"></div>
<?php if ( ! $restaurant->is_open ) : ?>
<p class="notice-closed"><?php echo nresto_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Le restaurant ne prend pas de commande pour le moment. Vous pouvez consulter le menu.</span></p>
<?php endif; ?>

<?php if ( ! $menu ) : ?>
<main class="solo"><h2>Le menu arrive bientôt</h2><p>Demandez la carte à un serveur.</p></main>
<?php else : ?>
<div class="cats-bar">
	<nav class="cats" aria-label="Catégories">
		<?php foreach ( $menu as $nresto_c ) : ?><a href="#c<?php echo (int) $nresto_c['id']; ?>"><?php echo esc_html( $nresto_c['name'] ); ?></a><?php endforeach; ?>
	</nav>
	<?php if ( count( $all_items ) > 7 ) : ?>
	<button type="button" class="btn-icon" id="search-open" aria-label="Chercher un plat" aria-expanded="false" aria-controls="search-box"><?php echo nresto_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	<div class="search" id="search-box" role="search" hidden>
		<?php echo nresto_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<input class="input" type="search" id="search" aria-label="Chercher un plat" placeholder="Chercher un plat" autocomplete="off" enterkeyhint="search">
		<button type="button" class="btn-icon" id="search-close" aria-label="Fermer la recherche"><?php echo nresto_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	</div>
	<?php endif; ?>
</div>
<main class="dishes">
	<p class="nothing" id="nothing" role="status" hidden>Aucun plat ne correspond.</p>
	<?php if ( $featured ) : ?>
	<div class="stars" id="stars">
		<h2>La maison vous conseille</h2>
		<ul>
		<?php foreach ( $featured as $nresto_i ) : ?>
			<li><button type="button" class="star" data-open="<?php echo (int) $nresto_i['id']; ?>">
				<img src="<?php echo esc_url( $nresto_i['photo'] ); ?>" alt="">
				<span><strong><?php echo esc_html( $nresto_i['name'] ); ?></strong><span class="num star-price"><?php echo esc_html( nresto_money( $nresto_i['price'] ) ); ?></span></span>
			</button></li>
		<?php endforeach; ?>
		</ul>
	</div>
	<?php endif; ?>
	<?php
	foreach ( $menu as $nresto_c ) :
		// Cartes en photo si la moitié des plats en ont une, liste sinon.
		$nresto_photos = count( array_filter( array_column( $nresto_c['items'], 'image' ) ) );
		$nresto_cards  = $nresto_photos * 2 >= count( $nresto_c['items'] );
		?>
	<section id="c<?php echo (int) $nresto_c['id']; ?>">
		<h2><?php echo esc_html( $nresto_c['name'] ); ?></h2>
		<ul class="<?php echo $nresto_cards ? 'cards' : 'rows'; ?>">
		<?php foreach ( $nresto_c['items'] as $nresto_i ) : ?>
			<li class="dish<?php echo $nresto_i['available'] ? '' : ' off'; ?>" data-id="<?php echo (int) $nresto_i['id']; ?>">
				<button type="button" class="dish-open" data-open="<?php echo (int) $nresto_i['id']; ?>">
					<?php if ( $nresto_i['image'] || $nresto_cards ) : ?>
					<span class="pic"><?php if ( $nresto_i['image'] ) : ?><img src="<?php echo esc_url( $nresto_cards ? $nresto_i['photo'] : $nresto_i['image'] ); ?>" alt="" loading="lazy"><?php else : echo nresto_icon( 'plate' ); endif; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span class="what">
						<span class="dish-name"><?php echo esc_html( $nresto_i['name'] ); ?></span>
						<?php if ( $nresto_i['description'] ) : ?><span class="desc"><?php echo esc_html( $nresto_i['description'] ); ?></span><?php endif; ?>
						<span class="price num"><?php echo esc_html( nresto_money( $nresto_i['price'] ) ); ?></span>
					</span>
				</button>
				<?php if ( ! $nresto_i['available'] ) : ?>
				<span class="gone">Épuisé</span>
				<?php elseif ( $restaurant->is_open ) : ?>
				<div class="qty" data-n="0">
					<button type="button" class="less" aria-label="Retirer un <?php echo esc_attr( $nresto_i['name'] ); ?>"><?php echo nresto_icon( 'minus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
					<output>0</output>
					<button type="button" class="more" aria-label="Ajouter un <?php echo esc_attr( $nresto_i['name'] ); ?>"><?php echo nresto_icon( 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
				</div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
		</ul>
	</section>
	<?php endforeach; ?>
</main>

<div class="basket"><button type="button" id="open-basket"><b class="num" id="basket-n">0</b><span>Voir ma commande</span><span class="num" id="basket-sum"></span></button></div>

<dialog class="sheet dish-sheet" id="dish-sheet" aria-labelledby="dish-title">
	<button type="button" class="btn-icon sheet-x" id="dish-close" aria-label="Fermer"><?php echo nresto_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
	<div id="dish-body"></div>
</dialog>

<dialog class="sheet" id="sheet" aria-labelledby="sheet-title">
	<form id="order-form">
		<div class="sheet-head"><h2 id="sheet-title">Votre commande, <?php echo esc_html( $table->name ); ?></h2><button type="button" class="btn-icon" id="close-sheet" aria-label="Fermer"><?php echo nresto_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button></div>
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
		'open'  => (bool) $restaurant->is_open,
		'table' => $table->token,
		'track' => NResto_Router::url( 'suivi', 'JETON' ),
		'items' => array_map(
			function ( $i ) {
				return array( 'id' => $i['id'], 'name' => $i['name'], 'price' => $i['price'], 'ok' => $i['available'], 'desc' => $i['description'], 'photo' => $i['photo'], 'image' => $i['image'] );
			},
			$all_items
		),
	)
);
?>;</script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/commun.js' ) ); ?>"></script>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/menu.js' ) ); ?>"></script>
</body>
</html>
