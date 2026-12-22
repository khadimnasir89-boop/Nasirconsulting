<?php
/**
 * QR codes à imprimer : quatre cartes A6 par feuille A4.
 */

defined( 'ABSPATH' ) || exit;

$title  = 'QR codes, ' . $restaurant->name;
$color  = $restaurant->color;
$styles = array( 'base', 'impression' );
$logo   = nresto_image( $restaurant->logo_id );
require NResto_View::path( 'tete' );
?>
<header class="tools">
	<div><h1>QR codes à imprimer</h1><p>Quatre cartes par feuille A4. Dans la fenêtre d’impression, choisissez une échelle de 100 % et activez les graphiques d’arrière-plan.</p></div>
	<button type="button" class="btn" onclick="window.print()"<?php echo $tables ? '' : ' disabled'; ?>>Imprimer</button>
</header>
<?php if ( ! $tables ) : ?><p class="solo">Ajoutez d’abord des tables dans « Tables et QR ».</p><?php endif; ?>
<main>
<?php foreach ( array_chunk( $tables, 4 ) as $nresto_page ) : ?>
	<section class="a4">
	<?php foreach ( $nresto_page as $nresto_t ) : ?>
		<article class="a6">
			<header>
				<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt=""><?php endif; ?>
				<span><?php echo esc_html( $restaurant->name ); ?></span>
			</header>
			<h2><?php echo esc_html( $nresto_t['name'] ); ?></h2>
			<div class="qr" data-url="<?php echo esc_url( $nresto_t['url'] ); ?>"></div>
			<p><strong>Scannez pour commander</strong>Suivez votre plat et payez depuis votre téléphone.</p>
		</article>
	<?php endforeach; ?>
	</section>
<?php endforeach; ?>
</main>
<script src="<?php echo esc_url( NResto_Router::asset( 'js/vendor-qrcode.js' ) ); ?>"></script>
<script>
document.querySelectorAll( '.qr' ).forEach( function ( box ) {
	var qr = qrcode( 0, 'Q' );
	qr.addData( box.dataset.url );
	qr.make();
	box.innerHTML = qr.createSvgTag( { cellSize: 4, margin: 16, scalable: true } );
} );
</script>
</body>
</html>
