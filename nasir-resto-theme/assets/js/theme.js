/* Menu mobile, simulateur de l'accueil, QR code de démonstration. */
( function () {
	'use strict';

	/* Menu mobile */
	document.addEventListener( 'click', function ( e ) {
		var toggle = e.target.closest( '.nav-toggle' ), nav = document.getElementById( 'site-nav' );
		if ( toggle ) {
			var open = toggle.getAttribute( 'aria-expanded' ) !== 'true';
			toggle.setAttribute( 'aria-expanded', String( open ) );
			nav.classList.toggle( 'open', open );
			toggle.textContent = open ? 'Fermer' : 'Menu';
		} else if ( nav && nav.classList.contains( 'open' ) && e.target.closest( '.site-nav a' ) ) {
			document.querySelector( '.nav-toggle' ).click();
		}
	} );

	/* Simulateur : mêmes mots et mêmes couleurs que l'application. */
	var STEPS = [
		{ step: 'new', word: 'Reçue', text: 'Votre commande n° 8 est bien arrivée.', state: 'Nouvelle commande', next: 'Envoyer en cuisine', color: 'kitchen', paid: 'À payer' },
		{ step: 'kitchen', word: 'En cuisine', text: 'Votre commande n° 8 se prépare.', state: 'En cuisine', next: 'Commande prête', color: 'ready', paid: 'À payer' },
		{ step: 'ready', word: 'Prête', text: 'Votre commande n° 8 arrive à votre table.', state: 'Prête à servir', next: 'Servie à table', color: 'served', paid: 'À payer' },
		{ step: 'served', word: 'Servie', text: 'Bon appétit ! Vous pouvez payer ici, par mobile money ou en espèces.', state: 'Servie, à encaisser', next: 'Encaisser', color: 'new', paid: 'À payer' },
		{ step: 'served', word: 'Payée', text: '10\u00a0500\u00a0FCFA payés. Merci et à bientôt.', state: 'Servie et payée', next: 'Recommencer', color: 'ink', paid: 'Payée' }
	];
	function show( sim, index ) {
		var s = STEPS[ index ], before = sim.dataset.step, client = sim.querySelector( '.sim-client' );
		sim.dataset.index = index;
		sim.dataset.step = s.step;
		sim.dataset.next = s.color;
		sim.querySelector( '.sim-word' ).textContent = s.word;
		sim.querySelector( '.sim-text' ).textContent = s.text;
		sim.querySelector( '.ticket-state' ).textContent = s.state;
		sim.querySelector( '.sim-next' ).textContent = s.next;
		sim.querySelector( '.ticket-paid' ).textContent = s.paid;
		var at = Math.min( index, 3 );
		sim.querySelectorAll( '.steps li' ).forEach( function ( li, i ) {
			li.className = i < at || index >= 3 ? 'done' : i === at ? 'now' : '';
		} );
		if ( before !== s.step ) {
			client.style.setProperty( '--before', 'var(--' + before + ')' );
			client.classList.remove( 'moving' );
			void client.offsetWidth;
			client.classList.add( 'moving' );
		}
	}
	document.addEventListener( 'click', function ( e ) {
		var next = e.target.closest( '.sim-next' );
		if ( ! next ) { return; }
		var sim = next.closest( '.sim' );
		sim.dataset.touched = '1';
		show( sim, ( Number( sim.dataset.index || 0 ) + 1 ) % STEPS.length );
	} );

	/* Un seul mouvement automatique : la première étape avance quand le simulateur est à l'écran, pour montrer le lien entre les deux côtés. */
	function hint( sim ) {
		if ( sim.dataset.hint || ! ( 'IntersectionObserver' in window ) || matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) { return; }
		sim.dataset.hint = '1';
		var seen = new IntersectionObserver( function ( entries ) {
			if ( ! entries[ 0 ].isIntersecting ) { return; }
			seen.disconnect();
			setTimeout( function () { if ( ! sim.dataset.touched ) { show( sim, 1 ); } }, 1500 );
		}, { threshold: 0.55 } );
		seen.observe( sim );
	}

	/* Le téléphone du client : sur grand écran, il reste en place et change d'écran avec l'étape lue. Sans script, chaque étape garde son téléphone. */
	function film( box ) {
		var steps = [].slice.call( box.querySelectorAll( 'li[data-state]' ) );
		if ( box.dataset.film || ! steps.length || ! ( 'IntersectionObserver' in window ) ) { return; }
		box.dataset.film = '1';
		var stage = document.createElement( 'div' ), phone = document.createElement( 'div' );
		stage.className = 'film-stage';
		phone.className = 'phone';
		steps.forEach( function ( li ) { phone.appendChild( li.querySelector( 'picture' ).cloneNode( true ) ); } );
		stage.appendChild( phone );
		box.appendChild( stage );
		function go( at ) {
			stage.dataset.state = steps[ at ].dataset.state;
			steps.forEach( function ( li, i ) {
				li.classList.toggle( 'now', i === at );
				phone.children[ i ].classList.toggle( 'now', i === at );
			} );
		}
		go( 0 );
		box.classList.add( 'on' );
		var seen = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( e ) { if ( e.isIntersecting ) { go( steps.indexOf( e.target ) ); } } );
		}, { rootMargin: '-50% 0px -50% 0px' } );
		steps.forEach( function ( li ) { seen.observe( li ); } );
	}

	/* QR code de la table de démonstration, généré par l'extension Core. */
	function draw( box ) {
		if ( box.firstChild || typeof window.qrcode !== 'function' ) { return; }
		var qr = window.qrcode( 0, 'M' );
		qr.addData( box.dataset.qr );
		qr.make();
		box.innerHTML = qr.createSvgTag( { cellSize: 4, margin: 0, scalable: true } );
	}

	function start( root ) {
		root.querySelectorAll( '.sim' ).forEach( hint );
		root.querySelectorAll( '.film' ).forEach( film );
		root.querySelectorAll( '[data-qr]' ).forEach( draw );
	}
	/* Une section remplacée dans l'aperçu de l'administration. */
	document.addEventListener( 'nresto:section', function ( e ) { start( e.target ); } );
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () { start( document ); } );
	} else {
		start( document );
	}
	/* Dans l'éditeur Elementor, une section est redessinée à chaque modification. */
	window.addEventListener( 'elementor/frontend/init', function () {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( scope ) { start( scope[ 0 ] || scope ); } );
	} );
}() );
