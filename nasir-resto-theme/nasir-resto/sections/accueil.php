<?php
/**
 * Accueil : le titre, puis un simulateur. Le visiteur tient le rôle du gérant et voit l'écran du client changer. Variable : $s (voir NResto_Site::section).
 */

defined( 'ABSPATH' ) || exit;

$nrt_steps = array( 'Reçue', 'En cuisine', 'Prête', 'Servie' );
?>
<section class="sec hero" id="accueil">
	<div class="wrap hero-text">
		<h1><?php echo esc_html( $s['title'] ); ?></h1>
		<div>
			<?php if ( $s['text'] ) : ?><p class="lead"><?php echo esc_html( $s['text'] ); ?></p><?php endif; ?>
			<p class="actions">
				<?php if ( $s['button'] && $s['link'] ) : ?><a class="btn" href="<?php echo esc_url( $s['link'] ); ?>"><?php echo esc_html( $s['button'] ); ?></a><?php endif; ?>
				<?php if ( NResto_Site::demo() ) : ?><a class="more-link" href="#essai">Essayer comme un client</a><?php endif; ?>
			</p>
		</div>
	</div>
	<div class="sim" data-step="new">
		<div class="sim-client">
			<div class="sim-wipe"></div>
			<p class="sim-who">Sur le téléphone du client</p>
			<div class="sim-main" aria-live="polite">
				<p class="sim-word">Reçue</p>
				<p class="sim-text">Votre commande n° 8 est bien arrivée.</p>
			</div>
			<ol class="steps">
				<?php foreach ( $nrt_steps as $nrt_i => $nrt_step ) : ?><li<?php echo 0 === $nrt_i ? ' class="now"' : ''; ?>><?php echo esc_html( $nrt_step ); ?></li><?php endforeach; ?>
			</ol>
		</div>
		<div class="sim-resto">
			<p class="sim-who">Sur l’écran du restaurant</p>
			<div class="ticket">
				<p class="ticket-state">Nouvelle commande</p>
				<div class="ticket-body">
					<p class="ticket-table">Table 5</p>
					<ul>
						<li><b>2 ×</b><span>Yassa poulet <mark>Sans piment</mark></span></li>
						<li><b>1 ×</b><span>Dibi agneau</span></li>
					</ul>
					<p class="ticket-sum"><b>10&nbsp;500&nbsp;FCFA</b><span class="ticket-paid">À payer</span></p>
					<button type="button" class="btn sim-next">Envoyer en cuisine</button>
				</div>
			</div>
		</div>
	</div>
</section>
