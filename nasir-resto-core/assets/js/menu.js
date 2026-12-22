/* Menu : panier et envoi de la commande. */
( function () {
	'use strict';
	var N = window.NResto, C = window.NRESTO, el = N.el, $ = N.$;
	var items = {}, cartKey = 'nresto-panier-' + C.table;
	C.items.forEach( function ( i ) { items[ i.id ] = i; } );

	/* Commande en cours : toujours visible en haut du menu. */
	var mine = N.myOrders( C.rid );
	if ( mine.length ) {
		N.call( C.api, 'client/track?t=' + mine.slice( -12 ).join( ',' ) ).then( function ( d ) {
			var open = d.orders.filter( function ( o ) { return o.status !== 'cancelled' && ( o.status !== 'served' || o.payment !== 'paid' ); } );
			var o = open[ open.length - 1 ];
			if ( ! o ) { return; }
			var a = el( 'a', { 'class': 'running', href: C.track.replace( 'JETON', o.token ) },
				el( 'span', {}, 'Commande n° ' + o.number + ' : ' + N.words[ o.status ].toLowerCase() ), el( 'span', {}, 'Suivre' ) );
			N.paint( a, o.status );
			$( 'running' ).append( a );
		} ).catch( function () {} );
	}

	/* Catégorie affichée. */
	var tabs = Array.prototype.slice.call( document.querySelectorAll( '.cats a' ) );
	if ( tabs.length && 'IntersectionObserver' in window ) {
		var spy = new IntersectionObserver( function ( list ) {
			list.forEach( function ( e ) {
				if ( ! e.isIntersecting ) { return; }
				tabs.forEach( function ( a ) {
					var on = a.hash === '#' + e.target.id;
					if ( on ) { a.setAttribute( 'aria-current', 'true' ); a.parentNode.scrollTo( { left: a.offsetLeft - 60, behavior: 'smooth' } ); } else { a.removeAttribute( 'aria-current' ); }
				} );
			} );
		}, { rootMargin: '-60px 0px -75% 0px' } );
		document.querySelectorAll( '.dishes section' ).forEach( function ( s ) { spy.observe( s ); } );
	}

	if ( ! $( 'sheet' ) ) { return; }

	/* Panier gardé dans le téléphone : un rechargement ne le perd pas. */
	var cart = N.store.get( cartKey ) || {};
	if ( ! cart.lines || Date.now() - cart.at > 108e5 ) { cart = { lines: {} }; }
	Object.keys( cart.lines ).forEach( function ( id ) { if ( ! items[ id ] || ! items[ id ].ok ) { delete cart.lines[ id ]; } } );

	function ids() { return Object.keys( cart.lines ); }
	function count() { return ids().reduce( function ( n, id ) { return n + cart.lines[ id ].qty; }, 0 ); }
	function total() { return ids().reduce( function ( n, id ) { return n + cart.lines[ id ].qty * items[ id ].price; }, 0 ); }
	function save() {
		cart.at = Date.now();
		cart.key = null; // Le contenu change : ce sera une nouvelle commande.
		N.store.set( cartKey, cart );
	}
	function change( id, by ) {
		var line = cart.lines[ id ] || { qty: 0, note: '' };
		line.qty = Math.max( 0, Math.min( 50, line.qty + by ) );
		if ( line.qty ) { cart.lines[ id ] = line; } else { delete cart.lines[ id ]; }
		save();
		draw();
	}
	function stepper( id ) {
		var n = cart.lines[ id ].qty, name = items[ id ].name;
		return el( 'div', { 'class': 'qty', 'data-n': String( n ) },
			el( 'button', { type: 'button', 'aria-label': 'Retirer un ' + name, onclick: function () { change( id, -1 ); } }, '−' ),
			el( 'output', {}, String( n ) ),
			el( 'button', { type: 'button', 'aria-label': 'Ajouter un ' + name, onclick: function () { change( id, 1 ); } }, '+' ) );
	}
	function draw() {
		document.querySelectorAll( '.dish' ).forEach( function ( li ) {
			var q = li.querySelector( '.qty' );
			if ( ! q ) { return; }
			var n = cart.lines[ li.dataset.id ] ? cart.lines[ li.dataset.id ].qty : 0;
			q.dataset.n = n;
			q.querySelector( 'output' ).textContent = n;
		} );
		$( 'basket-n' ).textContent = count();
		$( 'basket-sum' ).textContent = $( 'sheet-sum' ).textContent = N.money( total() );
		document.querySelector( '.basket' ).classList.toggle( 'on', count() > 0 );
		if ( ! count() && $( 'sheet' ).open ) { $( 'sheet' ).close(); }
		N.fill( $( 'lines' ), ids().map( function ( id ) {
			var line = cart.lines[ id ], item = items[ id ];
			var note = el( 'input', { 'class': 'input', maxlength: '190', 'aria-label': 'Précision pour ' + item.name, placeholder: 'Sans piment, bien cuit…', oninput: function () { line.note = note.value; save(); } } );
			note.value = line.note;
			var add = el( 'button', { type: 'button', 'class': 'add-note', onclick: function () { add.replaceWith( note ); note.focus(); } }, 'Ajouter une précision' );
			return el( 'li', {},
				el( 'div', {}, el( 'strong', {}, item.name ), el( 'span', { 'class': 'num' }, N.money( item.price * line.qty ) ) ),
				stepper( id ),
				line.note ? note : add );
		} ) );
	}
	document.querySelectorAll( '.dish .qty' ).forEach( function ( q ) {
		var id = q.closest( '.dish' ).dataset.id;
		q.querySelector( '.less' ).addEventListener( 'click', function () { change( id, -1 ); } );
		q.querySelector( '.more' ).addEventListener( 'click', function () { change( id, 1 ); } );
	} );

	$( 'open-basket' ).addEventListener( 'click', function () { $( 'sheet' ).showModal(); } );
	$( 'close-sheet' ).addEventListener( 'click', function () { $( 'sheet' ).close(); } );
	$( 'sheet' ).addEventListener( 'click', function ( e ) { if ( e.target === $( 'sheet' ) ) { $( 'sheet' ).close(); } } );

	function fail( message ) {
		$( 'order-error' ).textContent = message;
		$( 'order-error' ).hidden = false;
	}
	$( 'order-form' ).addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var send = $( 'send' );
		if ( send.disabled ) { return; }
		send.disabled = true;
		send.textContent = 'Envoi…';
		$( 'order-error' ).hidden = true;
		// Même clé si le réseau coupe et que le client réessaie : une seule commande arrive au restaurant.
		if ( ! cart.key ) {
			cart.key = Date.now().toString( 36 ) + '-' + Array.prototype.map.call( crypto.getRandomValues( new Uint8Array( 12 ) ), function ( b ) { return b.toString( 16 ).padStart( 2, '0' ); } ).join( '' );
			N.store.set( cartKey, cart );
		}
		N.call( C.api, 'client/orders', {
			table: C.table,
			key: cart.key,
			total: total(),
			customer: $( 'customer' ).value,
			note: $( 'note' ).value,
			items: ids().map( function ( id ) { return { id: Number( id ), qty: cart.lines[ id ].qty, note: cart.lines[ id ].note }; } )
		} ).then( function ( d ) {
			N.store.set( 'nresto-prenom', $( 'customer' ).value );
			N.store.set( cartKey, null );
			N.myOrders( C.rid, d.token );
			location.href = d.url;
		} ).catch( function ( err ) {
			if ( err.data && err.data.items ) {
				err.data.items.forEach( function ( id ) {
					delete cart.lines[ id ];
					if ( items[ id ] ) { items[ id ].ok = false; }
					var row = document.querySelector( '.dish[data-id="' + id + '"]' );
					if ( row ) {
						row.classList.add( 'off' );
						var q = row.querySelector( '.qty' );
						if ( q ) { q.replaceWith( el( 'span', { 'class': 'gone' }, 'Épuisé' ) ); }
					}
				} );
				save();
			}
			if ( err.data && err.data.prices ) {
				Object.keys( err.data.prices ).forEach( function ( id ) {
					items[ id ].price = err.data.prices[ id ];
					var p = document.querySelector( '.dish[data-id="' + id + '"] .price' );
					if ( p ) { p.textContent = N.money( items[ id ].price ); }
				} );
				save();
			}
			draw();
			fail( err.message );
			send.disabled = false;
			send.textContent = 'Envoyer la commande';
		} );
	} );
	$( 'customer' ).value = N.store.get( 'nresto-prenom' ) || '';
	window.addEventListener( 'pageshow', function ( e ) { if ( e.persisted ) { location.reload(); } } );
	draw();
}() );
