/* Suivi en temps réel et paiement. */
( function () {
	'use strict';
	var N = window.NResto, C = window.NRESTO, el = N.el, $ = N.$;
	var tokens = N.myOrders( C.rid, C.token ).slice( -12 );
	if ( tokens.indexOf( C.token ) < 0 ) { tokens.push( C.token ); }
	var orders = C.orders, options = C.options, current = C.token, shift = C.now - Date.now() / 1000;
	var choice = null, busy = false, problem = '', ref = '';
	var back = new URLSearchParams( location.search ).get( 'paiement' ), backAt = Date.now();

	function now() { return Date.now() / 1000 + shift; }
	function order( token ) { return orders.filter( function ( o ) { return o.token === token; } )[ 0 ]; }
	function finished( o ) { return o.status === 'cancelled' || ( o.status === 'served' && o.payment === 'paid' ); }

	/* ---------- Étape en grand ---------- */
	function sentence( o ) {
		var min = Math.floor( ( now() - ( o.at[ o.status ] || now() ) ) / 60 );
		var since = min >= 1 ? ' depuis ' + min + ' min' : '';
		return {
			'new': 'Votre commande n° ' + o.number + ' est bien arrivée. Le restaurant va la lancer.',
			kitchen: 'Votre commande n° ' + o.number + ' se prépare' + since + '.',
			ready: 'Votre commande n° ' + o.number + ' arrive à votre table.',
			served: 'Bon appétit' + ( o.customer ? ' ' + o.customer : '' ) + ' !',
			cancelled: 'Le restaurant a annulé la commande n° ' + o.number + '.' + ( o.reason ? ' Motif : ' + o.reason.replace( /[.\s]+$/, '' ) + '.' : '' ) + ( o.payment === 'paid' ? ' Demandez votre remboursement au restaurant.' : '' )
		}[ o.status ];
	}
	/* Quatre quarts de cercle, remplis au fil des étapes, et l'icône de l'étape au centre. */
	var dialed = '';
	function drawDial( state, i ) {
		if ( dialed === state ) { return; }
		dialed = state;
		var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS( ns, 'svg' ), len = 2 * Math.PI * 54, part = len / 4;
		svg.setAttribute( 'viewBox', '0 0 120 120' );
		N.steps.forEach( function ( s, k ) {
			var c = document.createElementNS( ns, 'circle' );
			c.setAttribute( 'cx', '60' );
			c.setAttribute( 'cy', '60' );
			c.setAttribute( 'r', '54' );
			c.setAttribute( 'stroke-dasharray', ( part - 14 ) + ' ' + ( len - part + 14 ) );
			c.setAttribute( 'stroke-dashoffset', String( -k * part - 7 ) );
			c.setAttribute( 'class', k < i || ( k === i && k === 3 ) ? 'full' : k === i ? 'now' : '' );
			svg.append( c );
		} );
		N.fill( $( 'dial' ), svg, N.icon( N.icons[ state ] ) );
	}
	var shown = {};
	function drawBeacon( animate ) {
		var o = order( current ), box = $( 'beacon' );
		if ( animate ) {
			box.style.setProperty( '--before', 'var(--' + animate + ')' );
			box.classList.remove( 'moving' );
			void box.offsetWidth;
			box.classList.add( 'moving' );
			setTimeout( function () { box.classList.remove( 'moving' ); }, 750 );
		}
		N.paint( box, o.status );
		document.querySelector( 'meta[name=theme-color]' ).content = getComputedStyle( document.documentElement ).getPropertyValue( '--' + o.status ).trim();
		document.title = N.words[ o.status ] + ' : commande ' + o.number + ', ' + C.name;
		var word = N.words[ o.status ], text = sentence( o );
		if ( $( 'state-word' ).textContent !== word ) { $( 'state-word' ).textContent = word; }
		if ( $( 'state-text' ).textContent !== text ) { $( 'state-text' ).textContent = text; }
		var i = N.steps.indexOf( o.status );
		drawDial( o.status, i );
		$( 'steps' ).hidden = i < 0;
		N.fill( $( 'steps' ), N.steps.map( function ( s, k ) {
			return el( 'li', { 'class': k < i || ( k === i && k === 3 ) ? 'done' : k === i ? 'now' : '', 'aria-current': k === i ? 'step' : null },
				N.words[ s ], o.at[ s ] ? el( 'small', {}, N.time( o.at[ s ] ) ) : null );
		} ) );
	}

	function drawTabs() {
		$( 'tabs' ).hidden = orders.length < 2;
		N.fill( $( 'tabs' ), orders.map( function ( o ) {
			var b = el( 'button', { type: 'button', 'aria-pressed': String( o.token === current ), onclick: function () { current = o.token; draw(); } }, 'Commande ' + o.number );
			N.paint( b, o.status );
			return b;
		} ) );
	}

	function drawDetail() {
		var o = order( current );
		N.fill( $( 'detail' ), el( 'h2', {}, 'Commande n° ' + o.number ),
			el( 'ul', { 'class': 'bill' }, o.lines.map( function ( l ) {
				return el( 'li', {}, el( 'span', { 'class': 'num' }, l.qty + ' ×' ), el( 'span', {}, l.name, l.note ? el( 'small', {}, l.note ) : null ), el( 'span', { 'class': 'num' }, N.money( l.qty * l.price ) ) );
			} ) ),
			el( 'p', { 'class': 'sum' }, el( 'span', {}, 'Total' ), el( 'span', { 'class': 'num' }, N.money( o.total ) ) ),
			o.note ? el( 'p', { 'class': 'hint' }, 'Votre message : ' + o.note ) : null );
	}

	/* ---------- Paiement ---------- */
	function due() { return orders.filter( function ( o ) { return o.status !== 'cancelled' && o.payment !== 'paid'; } ); }
	function sum( list ) { return list.reduce( function ( n, o ) { return n + o.total; }, 0 ); }
	function label( id ) { return ( { cash: 'espèces', card: 'carte bancaire', wave: 'Wave', orange: 'Orange Money', free: 'Mixx by Yas' } )[ id ] || id; }

	function pay( operator ) {
		busy = true;
		problem = '';
		drawPay();
		return N.call( C.api, 'client/pay', { orders: due().map( function ( o ) { return o.token; } ), operator: operator, ref: ref } ).then( function ( d ) {
			if ( d.redirect ) { location.href = d.redirect; return; }
			choice = null;
			return load();
		} ).catch( function ( e ) {
			problem = e.message;
			if ( e.code === 'nresto_paid' ) { choice = null; refresh(); }
		} ).then( function () { busy = false; drawPay(); } );
	}

	function copyable( text ) {
		var b = el( 'button', { type: 'button', onclick: function () {
			( navigator.clipboard ? navigator.clipboard.writeText( text.replace( /\s/g, '' ) ) : Promise.reject() ).then( function () { b.textContent = 'Copié'; }, function () { b.textContent = 'Notez-le'; } );
		} }, 'Copier' );
		return el( 'div', { 'class': 'copy' }, el( 'span', { 'class': 'num' }, text ), b );
	}

	function howTo( o, amount ) {
		var input = el( 'input', { 'class': 'input', maxlength: '80', autocomplete: 'off', oninput: function () { ref = input.value; } } );
		input.value = ref;
		return el( 'div', { 'class': 'how' },
			el( 'ol', {},
				o.link
					? el( 'li', {}, el( 'div', {}, 'Ouvrez ' + o.label + ' et payez ', el( 'strong', { 'class': 'num' }, N.money( amount ) ), '.', el( 'a', { 'class': 'btn btn-wide', href: o.link, target: '_blank', rel: 'noopener', style: { 'margin-top': '.6rem' } }, 'Ouvrir ' + o.label ) ) )
					: el( 'li', {}, el( 'div', {}, 'Dans ' + o.label + ', envoyez ', el( 'strong', { 'class': 'num' }, N.money( amount ) ), ' au numéro' + ( o.holder ? ' de ' + o.holder : '' ) + ' :', copyable( o.number ) ) ),
				el( 'li', {}, el( 'div', {}, el( 'label', { 'class': 'field' }, el( 'span', {}, 'Numéro de la transaction, ou votre numéro de téléphone' ), input ) ) ),
				el( 'li', {}, 'Appuyez sur « J’ai payé ». Le restaurant vérifie et confirme ici.' ) ),
			el( 'button', { type: 'button', 'class': 'btn btn-wide', disabled: busy, onclick: function () { pay( o.id ); } }, busy ? 'Envoi…' : 'J’ai payé' ),
			el( 'button', { type: 'button', 'class': 'btn btn-wide btn-plain', onclick: function () { choice = null; problem = ''; drawPay(); } }, 'Choisir un autre moyen' ) );
	}

	function drawPay() {
		var box = $( 'pay' ), list = due(), amount = sum( list );
		// Ne pas effacer ce que le client est en train de saisir.
		if ( choice && box.contains( document.activeElement ) && document.activeElement.tagName === 'INPUT' && list.length ) { return; }
		box.hidden = false;
		if ( ! list.length ) {
			var paid = orders.filter( function ( o ) { return o.payment === 'paid' && o.status !== 'cancelled'; } );
			box.hidden = ! paid.length;
			if ( paid.length ) {
				N.fill( box, el( 'div', { 'class': 'paid' }, el( 'span', { 'class': 'mark' }, N.icon( 'check' ) ), el( 'p', {}, 'Payé, ' + N.money( sum( paid ) ) + '. Merci !' ) ) );
			}
			return;
		}
		var alertBox = problem ? el( 'p', { 'class': 'alert', role: 'alert' }, problem ) : null;
		var waiting = list.every( function ( o ) { return o.payment === 'pending'; } ) ? list[ 0 ] : null;
		var title = el( 'h2', { 'class': 'due' }, 'À payer ', el( 'span', { 'class': 'num' }, N.money( amount ) ) );

		if ( waiting && ! choice ) {
			N.fill( box, title, alertBox,
				el( 'p', {}, waiting.operator === 'cash' ? 'Un serveur vient encaisser ' + N.money( amount ) + ' en espèces à votre table.' : 'Le restaurant vérifie votre paiement ' + label( waiting.operator ) + '. La confirmation s’affichera ici.' ),
				options.length > 1 ? el( 'button', { type: 'button', 'class': 'btn btn-wide btn-plain', style: { 'margin-top': '.85rem' }, onclick: function () { choice = 'list'; drawPay(); } }, 'Changer de moyen de paiement' ) : null );
			return;
		}
		var online = list.filter( function ( o ) { return o.pay_state === 'pending' && o.payment === 'unpaid'; } )[ 0 ];
		if ( back === 'retour' && online && Date.now() - backAt < 9e4 ) {
			N.fill( box, title, el( 'p', { role: 'status' }, 'Vérification de votre paiement ' + label( online.operator ) + '…' ) );
			return;
		}
		var picked = options.filter( function ( o ) { return o.id === choice; } )[ 0 ];
		if ( picked ) { N.fill( box, title, alertBox, howTo( picked, amount ) ); return; }

		if ( ! options.length ) { N.fill( box, title, el( 'p', {}, 'Réglez directement auprès d’un serveur.' ) ); return; }
		if ( ! alertBox && list.some( function ( o ) { return o.pay_state === 'rejected'; } ) ) {
			alertBox = el( 'p', { 'class': 'alert', role: 'alert' }, 'Le restaurant n’a pas trouvé votre paiement. Vérifiez dans votre application, puis réessayez ou appelez un serveur.' );
		} else if ( ! alertBox && back === 'echec' ) {
			alertBox = el( 'p', { 'class': 'alert', role: 'alert' }, 'Le paiement n’est pas passé. Réessayez ou choisissez un autre moyen.' );
		}
		N.fill( box, title, alertBox,
			el( 'p', { 'class': 'hint' }, list.length > 1 ? 'Pour vos ' + list.length + ' commandes. Payez maintenant ou à la fin du repas.' : 'Payez maintenant ou à la fin du repas.' ),
			el( 'div', { 'class': 'pay-list' }, options.map( function ( o ) {
				return el( 'button', { type: 'button', 'data-op': o.id, disabled: busy, onclick: function () {
					back = null;
					problem = '';
					if ( o.route === 'manual' ) { choice = o.id; drawPay(); } else { pay( o.id ); }
				} },
					N.opMark( o.id ),
					el( 'span', {}, o.label, o.id === 'cash' ? el( 'small', {}, 'Un serveur vient' ) : null ) );
			} ) ) );
	}

	/* ---------- Mises à jour ---------- */
	function draw( animate ) { drawBeacon( animate ); drawTabs(); drawPay(); drawDetail(); }

	function load() {
		return N.call( C.api, 'client/track?t=' + tokens.join( ',' ) ).then( function ( d ) {
			shift = d.now - Date.now() / 1000;
			options = d.options;
			orders = d.orders;
			var moved = null;
			orders.forEach( function ( o ) {
				if ( shown[ o.token ] && shown[ o.token ].status !== o.status ) { moved = o; }
				if ( shown[ o.token ] && shown[ o.token ].payment !== 'paid' && o.payment === 'paid' ) { choice = null; problem = ''; back = null; N.chime( [ 660, 990 ] ); }
			} );
			var before = moved ? shown[ moved.token ].status : null;
			if ( moved ) {
				current = moved.token;
				if ( navigator.vibrate ) { navigator.vibrate( moved.status === 'ready' ? [ 250, 120, 250, 120, 250 ] : 250 ); }
				N.chime( moved.status === 'cancelled' ? [ 440, 330 ] : [ 523, 659, 784 ] );
			}
			remember();
			draw( before );
		} );
	}
	function remember() { orders.forEach( function ( o ) { shown[ o.token ] = { status: o.status, payment: o.payment }; } ); }

	remember();
	draw();
	var refresh = N.watch(
		function () { return orders.filter( function ( o ) { return ! finished( o ); } ).map( function ( o ) { return o.live; } ); },
		load,
		function ( online ) { $( 'offline' ).hidden = online; }
	);
	setInterval( function () { drawBeacon(); }, 30000 );

	/* Retour de Wave : on demande au serveur de vérifier jusqu'à la confirmation. */
	if ( back ) {
		history.replaceState( null, '', location.pathname + location.search.replace( /([?&])paiement=[^&]*&?/, '$1' ).replace( /[?&]$/, '' ) );
		( function check( n ) {
			if ( n > 20 || ! due().length ) { back = back === 'retour' ? null : back; drawPay(); return; }
			N.call( C.api, 'client/verify', { orders: tokens } ).then( load ).catch( function () {} ).then( function () { setTimeout( check, 4500, n + 1 ); } );
		}( back === 'retour' ? 0 : 20 ) );
	}

	/* ---------- Notifications ---------- */
	function key( b64 ) {
		var raw = atob( b64.replace( /-/g, '+' ).replace( /_/g, '/' ) );
		return Uint8Array.from( raw, function ( c ) { return c.charCodeAt( 0 ); } );
	}
	function subscribe() {
		return navigator.serviceWorker.register( C.worker + '?api=' + encodeURIComponent( C.api ) ).then( function ( reg ) {
			return reg.active ? reg : new Promise( function ( ok ) {
				var w = reg.installing || reg.waiting;
				w.addEventListener( 'statechange', function () { if ( w.state === 'activated' ) { ok( reg ); } } );
			} );
		} ).then( function ( reg ) {
			return reg.pushManager.subscribe( { userVisibleOnly: true, applicationServerKey: key( C.push ) } );
		} ).then( function ( sub ) {
			return N.call( C.api, 'client/push', { orders: tokens, endpoint: sub.endpoint } );
		} );
	}
	if ( C.push && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window ) {
		if ( Notification.permission === 'granted' ) { subscribe().catch( function () {} ); }
		else if ( Notification.permission === 'default' && orders.some( function ( o ) { return o.status !== 'served' && o.status !== 'cancelled'; } ) ) {
			$( 'notify' ).hidden = false;
			$( 'notify-on' ).addEventListener( 'click', function () {
				Notification.requestPermission().then( function ( p ) {
					if ( p !== 'granted' ) { $( 'notify' ).hidden = true; return; }
					return subscribe().then( function () { N.fill( $( 'notify' ), el( 'p', {}, 'C’est noté. Vous serez prévenu à chaque étape.' ) ); } );
				} ).catch( function () {
					N.fill( $( 'notify' ), el( 'p', {}, 'Ce navigateur n’accepte pas les notifications. Gardez cette page ouverte pour suivre votre commande.' ) );
				} );
			} );
		}
	}
}() );
