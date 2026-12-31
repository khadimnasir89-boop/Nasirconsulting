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
				N.icon( N.icons[ o.status ] ), el( 'span', {}, 'Commande n° ' + o.number + ' : ' + N.words[ o.status ].toLowerCase() ), el( 'span', { 'class': 'follow' }, 'Suivre' ), N.icon( 'next' ) );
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
		}, { rootMargin: '-76px 0px -70% 0px' } );
		document.querySelectorAll( '.dishes section' ).forEach( function ( s ) { spy.observe( s ); } );
	}

	if ( ! $( 'sheet' ) ) { return; }

	/* Recherche dans le menu, sans tenir compte des accents. */
	function plain( t ) { return t.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /œ/g, 'oe' ).toLowerCase(); }
	function search( text ) {
		var words = plain( text ).split( /\s+/ ).filter( Boolean ), hits = 0;
		document.querySelectorAll( '.dishes section' ).forEach( function ( s ) {
			var some = false;
			s.querySelectorAll( '.dish' ).forEach( function ( li ) {
				var i = items[ li.dataset.id ], t = plain( i.name + ' ' + i.desc );
				li.hidden = ! words.every( function ( w ) { return t.indexOf( w ) > -1; } );
				if ( ! li.hidden ) { some = true; hits++; }
			} );
			s.hidden = ! some;
		} );
		$( 'nothing' ).hidden = hits > 0;
		if ( $( 'stars' ) ) { $( 'stars' ).hidden = words.length > 0; }
	}
	if ( $( 'search-open' ) ) {
		var toggle = function ( on ) {
			$( 'search-box' ).hidden = ! on;
			$( 'search-open' ).setAttribute( 'aria-expanded', String( on ) );
			if ( on ) { $( 'search' ).focus(); } else { $( 'search' ).value = ''; search( '' ); $( 'search-open' ).focus(); }
		};
		$( 'search-open' ).addEventListener( 'click', function () { toggle( true ); } );
		$( 'search-close' ).addEventListener( 'click', function () { toggle( false ); } );
		$( 'search' ).addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) { toggle( false ); } } );
		$( 'search' ).addEventListener( 'input', function () {
			search( this.value );
			var top = document.querySelector( '.dishes' ).getBoundingClientRect().top + scrollY - 76;
			if ( scrollY > top ) { scrollTo( 0, top ); }
		} );
	}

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
	function stepper( name, n, by ) {
		return el( 'div', { 'class': 'qty', 'data-n': String( n ) },
			el( 'button', { type: 'button', 'class': 'less', 'aria-label': 'Retirer un ' + name, onclick: function () { by( -1 ); } }, N.icon( 'minus' ) ),
			el( 'output', {}, String( n ) ),
			el( 'button', { type: 'button', 'class': 'more', 'aria-label': 'Ajouter un ' + name, onclick: function () { by( 1 ); } }, N.icon( 'plus' ) ) );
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
			return el( 'li', { 'data-line': id },
				item.image ? el( 'img', { src: item.image, alt: '' } ) : el( 'span', { 'class': 'no-pic' }, N.icon( 'plate' ) ),
				el( 'div', {}, el( 'strong', {}, item.name ), el( 'span', { 'class': 'num' }, N.money( item.price * line.qty ) ) ),
				stepper( item.name, line.qty, function ( by ) {
					change( id, by );
					// La liste vient d'être redessinée : on rend le focus au même bouton.
					var again = document.querySelector( '[data-line="' + id + '"] ' + ( by > 0 ? '.more' : '.less' ) );
					if ( again ) { again.focus(); }
				} ),
				line.note ? note : add );
		} ) );
	}
	document.querySelectorAll( '.dish .qty' ).forEach( function ( q ) {
		var id = q.closest( '.dish' ).dataset.id;
		q.querySelector( '.less' ).addEventListener( 'click', function () { change( id, -1 ); } );
		q.querySelector( '.more' ).addEventListener( 'click', function () { change( id, 1 ); } );
	} );

	/* Fiche d'un plat : grande photo, quantité et précision avant l'ajout. */
	function openDish( id ) {
		var item = items[ id ], n = 1, line = cart.lines[ id ], can = C.open && item.ok;
		var note = el( 'input', { 'class': 'input', maxlength: '190', placeholder: 'Sans piment, bien cuit…' } );
		note.value = line ? line.note : '';
		var count = el( 'div', {} ), add = el( 'button', { type: 'button', 'class': 'btn btn-wide', onclick: function () {
			change( id, n );
			if ( cart.lines[ id ] ) { cart.lines[ id ].note = note.value.trim(); save(); draw(); }
			$( 'dish-sheet' ).close();
			var b = document.querySelector( '.basket' );
			b.classList.remove( 'bump' );
			void b.offsetWidth;
			b.classList.add( 'bump' );
		} } );
		function show( by ) {
			n = Math.max( 1, Math.min( 50, n + ( by || 0 ) ) );
			N.fill( count, stepper( item.name, n, show ) );
			N.fill( add, 'Ajouter', el( 'span', { 'class': 'num' }, N.money( n * item.price ) ) );
			if ( by ) { count.querySelector( by > 0 ? '.more' : '.less' ).focus(); }
		}
		N.fill( $( 'dish-body' ),
			item.photo ? el( 'img', { 'class': 'dish-photo', src: item.photo, alt: '' } ) : null,
			el( 'div', { 'class': 'dish-text' },
				el( 'h2', { id: 'dish-title' }, item.name ),
				el( 'p', { 'class': 'price num' }, N.money( item.price ) ),
				item.desc ? el( 'p', { 'class': 'desc' }, item.desc ) : null,
				can ? el( 'label', { 'class': 'field' }, el( 'span', {}, 'Une précision pour la cuisine ? (facultatif)' ), note ) : null ),
			can ? el( 'div', { 'class': 'dish-add' }, count, add ) : el( 'p', { 'class': 'dish-off' }, item.ok ? 'Le restaurant ne prend pas de commande pour le moment.' : 'Ce plat est épuisé aujourd’hui.' ) );
		if ( can ) { show(); }
		$( 'dish-sheet' ).showModal();
		$( 'dish-sheet' ).scrollTop = 0;
	}
	document.querySelectorAll( '[data-open]' ).forEach( function ( b ) { b.addEventListener( 'click', function () { openDish( b.dataset.open ); } ); } );
	$( 'dish-close' ).addEventListener( 'click', function () { $( 'dish-sheet' ).close(); } );
	$( 'dish-sheet' ).addEventListener( 'click', function ( e ) { if ( e.target === $( 'dish-sheet' ) ) { $( 'dish-sheet' ).close(); } } );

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
					var s = document.querySelector( '.star[data-open="' + id + '"] .star-price' );
					if ( s ) { s.textContent = N.money( items[ id ].price ); }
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
