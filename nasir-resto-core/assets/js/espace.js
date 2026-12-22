/* Espace du gérant : commandes, cuisine, menu, tables, caisse, réglages. */
( function () {
	'use strict';
	var N = window.NResto, C = window.NRESTO, el = N.el, $ = N.$;
	var view = $( 'view' ), board = { orders: [], payments: [], open: true }, shift = 0, page = '', known = null;

	/* ---------- API ---------- */
	function call( path, body, again ) {
		return N.call( C.api, 'resto/' + path, body, { 'X-WP-Nonce': C.nonce, 'X-NResto-Restaurant': String( C.rid ) } ).catch( function ( e ) {
			// La tablette reste ouverte des jours : on renouvelle le jeton de sécurité sans déranger.
			if ( ! again && ( e.code === 'rest_cookie_invalid_nonce' || e.status === 401 ) ) {
				return fetch( C.ajax + '?action=rest-nonce', { credentials: 'same-origin', cache: 'no-store' } ).then( function ( r ) { return r.text(); } ).then( function ( n ) {
					if ( ! /^[a-f0-9]{10}$/.test( n ) ) { location.reload(); throw e; }
					C.nonce = n;
					return call( path, body, true );
				} );
			}
			throw e;
		} );
	}

	/* ---------- Messages ---------- */
	var toastTimer;
	function toast( text, undo ) {
		clearTimeout( toastTimer );
		N.fill( $( 'toast' ), el( 'span', {}, text ), undo ? el( 'button', { type: 'button', onclick: function () { $( 'toast' ).classList.remove( 'on' ); undo(); } }, 'Annuler' ) : null );
		$( 'toast' ).classList.add( 'on' );
		toastTimer = setTimeout( function () { $( 'toast' ).classList.remove( 'on' ); }, undo ? 7000 : 4000 );
	}
	function oops( e ) { toast( e.message ); }

	/** Ouvre une boîte de dialogue ; content reçoit la fonction de fermeture. */
	function dialog( title, content ) {
		var box = $( 'box' );
		function close() { box.close(); }
		N.fill( box, el( 'h2', {}, title ), content( close ) );
		box.showModal();
	}
	$( 'box' ).addEventListener( 'click', function ( e ) { if ( e.target === $( 'box' ) ) { $( 'box' ).close(); } } );
	function confirmBox( title, text, button, run ) {
		dialog( title, function ( close ) {
			return el( 'div', { 'class': 'form' }, el( 'p', {}, text ), el( 'div', { 'class': 'actions' },
				el( 'button', { type: 'button', 'class': 'btn btn-plain', onclick: close }, 'Garder' ),
				el( 'button', { type: 'button', 'class': 'btn btn-line danger', onclick: function () { close(); run(); } }, button ) ) );
		} );
	}

	/** Formulaire : désactive le bouton pendant l'envoi et affiche l'erreur au bon endroit. */
	function form( fields, button, submit, cancel ) {
		var error = el( 'p', { 'class': 'alert', role: 'alert' } );
		var send = el( 'button', { 'class': 'btn' }, button );
		error.hidden = true;
		return el( 'form', { 'class': 'form', onsubmit: function ( e ) {
			e.preventDefault();
			send.disabled = true;
			error.hidden = true;
			submit().catch( function ( err ) { error.textContent = err.message; error.hidden = false; } ).then( function () { send.disabled = false; } );
		} }, fields, error, cancel ? el( 'div', { 'class': 'actions' }, el( 'button', { type: 'button', 'class': 'btn btn-plain', onclick: cancel }, 'Fermer' ), send ) : el( 'div', {}, send ) );
	}
	function field( label, input, hint ) { return el( 'label', { 'class': 'field' }, el( 'span', {}, label ), input, hint ? el( 'small', {}, hint ) : null ); }
	function input( value, props ) {
		var i = el( props && props.rows ? 'textarea' : 'input', Object.assign( { 'class': 'input' }, props ) );
		i.value = value === undefined || value === null ? '' : value;
		return i;
	}
	function check( label, on ) {
		var i = el( 'input', { type: 'checkbox' } );
		i.checked = !! on;
		return { node: el( 'label', { 'class': 'check' }, i, label ), input: i };
	}
	function toggle( on, labels, change ) {
		var b = el( 'button', { type: 'button', 'class': 'switch', role: 'switch', 'aria-checked': String( on ), onclick: change }, el( 'i' ), el( 'span', {}, labels[ on ? 0 : 1 ] ) );
		return b;
	}

	/* ---------- Commandes ---------- */
	function now() { return Date.now() / 1000 + shift; }
	function minutes( o ) { return Math.max( 0, Math.floor( ( now() - ( o.at[ o.status ] || o.at[ 'new' ] ) ) / 60 ) ); }
	function by( status ) { return board.orders.filter( function ( o ) { return o.status === status; } ); }
	function opLabel( op ) { return C.operators[ op ] || ''; }

	var next = { 'new': [ 'kitchen', 'Envoyer en cuisine' ], kitchen: [ 'ready', 'Commande prête' ], ready: [ 'served', 'Servie à table' ] };
	var done = { kitchen: 'envoyée en cuisine', ready: 'prête', served: 'servie' };

	function move( o, to, reason, silent ) {
		var from = o.status;
		return call( 'orders/' + o.id + '/status', { from: from, to: to, reason: reason || '' } ).then( function () {
			if ( ! silent ) {
				toast( 'Commande ' + o.number + ' ' + ( done[ to ] || 'annulée' ) + '. Le client est prévenu.', to === 'cancelled' ? null : function () {
					move( Object.assign( {}, o, { status: to } ), from, '', true ).then( function () { toast( 'Commande ' + o.number + ' remise à l’étape précédente.' ); }, oops );
				} );
			}
			return load();
		} );
	}
	function act( button, run ) {
		button.disabled = true;
		run().catch( function ( e ) { oops( e ); refresh(); } ).then( function () { button.disabled = false; } );
	}

	function cancelOrder( o ) {
		dialog( 'Annuler la commande ' + o.number, function ( close ) {
			var reason = input( '', { maxlength: '190', list: 'reasons', placeholder: 'Plat épuisé' } );
			return form( [
				el( 'p', {}, o.table + ', ' + N.money( o.total ) + '.' + ( o.payment === 'paid' ? ' Elle est déjà payée : pensez à rembourser le client.' : '' ) ),
				field( 'Motif affiché au client', reason ),
				el( 'datalist', { id: 'reasons' }, [ 'Plat épuisé', 'La cuisine est fermée', 'Commande en double', 'Commande passée par erreur' ].map( function ( r ) { return el( 'option', { value: r } ); } ) )
			], 'Annuler la commande', function () { return move( o, 'cancelled', reason.value ).then( close ); }, close );
		} );
	}

	function collect( o ) {
		var same = board.orders.filter( function ( x ) { return x.table === o.table && x.payment !== 'paid'; } );
		dialog( 'Encaisser, ' + o.table, function ( close ) {
			var checks = same.map( function ( x ) { var c = check( 'Commande ' + x.number + ', ' + N.money( x.total ), true ); c.order = x; c.input.addEventListener( 'change', total ); return c; } );
			var sum = el( 'p', { 'class': 'num', style: { 'font-size': '1.75rem', 'font-weight': '800' } } );
			function chosen() { return checks.filter( function ( c ) { return c.input.checked; } ).map( function ( c ) { return c.order; } ); }
			function total() { sum.textContent = N.money( chosen().reduce( function ( n, x ) { return n + x.total; }, 0 ) ); }
			total();
			return el( 'div', { 'class': 'form' },
				same.length > 1 ? el( 'div', {}, checks.map( function ( c ) { return c.node; } ) ) : null,
				sum,
				el( 'p', { 'class': 'hint' }, 'Choisissez le moyen utilisé une fois l’argent reçu.' ),
				el( 'div', { 'class': 'picks' }, [ 'cash', 'wave', 'orange', 'free', 'card' ].map( function ( op ) {
					var b = el( 'button', { type: 'button', 'class': 'btn btn-line', onclick: function () {
						var ids = chosen().map( function ( x ) { return x.id; } );
						if ( ! ids.length ) { return; }
						act( b, function () { return call( 'orders/collect', { ids: ids, operator: op } ).then( function () { close(); toast( 'Paiement enregistré.' ); return load(); } ); } );
					} }, opLabel( op ) );
					return b;
				} ) ),
				el( 'button', { type: 'button', 'class': 'btn btn-plain', onclick: close }, 'Fermer' ) );
		} );
	}

	function ticket( o, kitchen ) {
		var min = minutes( o ), step = next[ o.status ];
		var late = min >= ( { 'new': 5, kitchen: 25, ready: 5, served: 60 } )[ o.status ];
		var node = el( 'li', { 'class': 'ticket' + ( known && ! known[ o.id + o.status ] ? ' fresh' : '' ) },
			el( 'header', {},
				el( 'div', {}, el( 'h3', {}, o.table ), el( 'small', {}, 'Commande ' + o.number + ( o.customer ? ', ' + o.customer : '' ) ) ),
				el( 'span', { 'class': 'age num' + ( late ? ' late' : '' ) }, min + ' min' ) ),
			el( 'ul', { 'class': 'food' }, o.lines.map( function ( l ) {
				return el( 'li', {}, el( 'b', { 'class': 'num' }, l.qty + ' ×' ), el( 'span', {}, l.name, l.note ? [ el( 'br' ), el( 'mark', {}, l.note ) ] : null ) );
			} ) ),
			o.note ? el( 'p', {}, el( 'mark', {}, o.note ) ) : null );
		if ( ! kitchen ) {
			node.append( el( 'p', { 'class': 'money' }, el( 'span', { 'class': 'num' }, N.money( o.total ) ),
				o.payment === 'paid' ? el( 'span', { 'class': 'ok' }, 'Payé, ' + opLabel( o.operator ) ) : el( 'span', { 'class': 'no' }, 'À payer' ) ) );
		}
		if ( step ) {
			var go = el( 'button', { type: 'button', 'class': 'btn btn-wide go', style: { '--to': 'var(--' + step[ 0 ] + ')', '--on-to': 'var(--on-' + step[ 0 ] + ')' }, onclick: function () { act( go, function () { return move( o, step[ 0 ] ); } ); } }, step[ 1 ] );
			node.append( go );
		}
		if ( ! kitchen ) {
			if ( o.status === 'served' ) {
				node.append( el( 'button', { type: 'button', 'class': 'btn btn-wide', onclick: function () { collect( o ); } }, 'Encaisser' ) );
			} else {
				node.append( el( 'footer', {},
					el( 'button', { type: 'button', 'class': 'text danger', onclick: function () { cancelOrder( o ); } }, o.status === 'new' ? 'Refuser' : 'Annuler' ),
					o.payment !== 'paid' ? el( 'button', { type: 'button', 'class': 'text', onclick: function () { collect( o ); } }, 'Encaisser' ) : null ) );
			}
		}
		return node;
	}

	function claims() {
		var list = board.payments.filter( function ( p ) { return p.route === 'cash' || p.route === 'manual'; } );
		return list.length ? el( 'ul', { 'class': 'claims' }, list.map( function ( p ) {
			function answer( action, text ) {
				return function ( e ) { act( e.currentTarget, function () { return call( 'payments/' + p.id, { action: action } ).then( function () { toast( text ); return load(); } ); } ); };
			}
			var cash = p.route === 'cash';
			return el( 'li', {},
				el( 'p', {}, el( 'strong', {}, p.table ), cash ? ' veut payer ' : ' dit avoir payé ', el( 'strong', { 'class': 'num' }, N.money( p.amount ) ), cash ? ' en espèces.' : ' par ' + p.label + '.',
					el( 'br' ), el( 'small', {}, 'À ' + N.time( p.at ) + ( p.ref ? ', référence : ' + p.ref : '' ) + ( cash ? '' : '. Vérifiez votre application avant de confirmer.' ) ) ),
				el( 'div', { 'class': 'row' },
					el( 'button', { type: 'button', 'class': 'btn btn-line small', onclick: answer( 'reject', cash ? 'Demande retirée.' : 'Le client est prévenu que le paiement n’est pas trouvé.' ) }, cash ? 'Pas maintenant' : 'Pas reçu' ),
					el( 'button', { type: 'button', 'class': 'btn small', onclick: answer( 'confirm', 'Paiement enregistré. Le client est prévenu.' ) }, cash ? 'Argent encaissé' : 'Paiement reçu' ) ) );
		} ) ) : null;
	}

	function drawBoard() {
		var cols = [ [ 'new', 'Nouvelles', 'Aucune nouvelle commande' ], [ 'kitchen', 'En cuisine', 'Rien en cuisine' ], [ 'ready', 'Prêtes à servir', 'Rien à servir' ], [ 'served', 'Servies, à encaisser', 'Tout est encaissé' ] ];
		N.fill( view, el( 'h1', { 'class': 'sr' }, 'Commandes' ), claims(), el( 'div', { 'class': 'board' }, cols.map( function ( c ) {
			var list = by( c[ 0 ] );
			var col = el( 'section', { 'class': 'col' }, el( 'h2', {}, c[ 1 ], el( 'span', { 'class': 'num' }, String( list.length ) ) ),
				list.length ? el( 'ul', { 'class': 'tickets' }, list.map( function ( o ) { return ticket( o ); } ) ) : el( 'p', {}, c[ 2 ] ) );
			N.paint( col, c[ 0 ] );
			return col;
		} ) ) );
	}
	function drawKitchen() {
		var list = by( 'kitchen' ).sort( function ( a, b ) { return a.at.kitchen - b.at.kitchen; } );
		N.fill( view, el( 'h1', { 'class': 'sr' }, 'Cuisine' ), list.length
			? el( 'ul', { 'class': 'kitchen' }, list.map( function ( o ) { return ticket( o, true ); } ) )
			: el( 'div', { 'class': 'blank' }, el( 'strong', {}, 'Rien à préparer' ), 'Les commandes envoyées en cuisine s’affichent ici, la plus ancienne en premier.' ) );
	}

	function load() {
		return call( 'board' ).then( function ( d ) {
			shift = d.now - Date.now() / 1000;
			board = d;
			var fresh = {}, ring = false, claimed = false;
			d.orders.forEach( function ( o ) {
				fresh[ o.id + o.status ] = 1;
				if ( known && ! known[ o.id + o.status ] && o.status === ( page === 'cuisine' ? 'kitchen' : 'new' ) ) { ring = true; }
			} );
			d.payments.forEach( function ( p ) {
				fresh[ 'p' + p.id ] = 1;
				if ( known && ! known[ 'p' + p.id ] && ( p.route === 'cash' || p.route === 'manual' ) ) { claimed = true; }
			} );
			if ( ring ) { newOrderSound(); } else if ( claimed && page !== 'cuisine' ) { N.chime( [ 880, 660 ] ); }
			badge( 'nav-new', by( 'new' ).length );
			badge( 'nav-kitchen', by( 'kitchen' ).length );
			drawOpen();
			if ( page === 'commandes' ) { drawBoard(); } else if ( page === 'cuisine' ) { drawKitchen(); }
			known = fresh;
			document.title = ( by( 'new' ).length ? '(' + by( 'new' ).length + ') ' : '' ) + $( 'who' ).textContent;
		} );
	}
	function badge( id, n ) { $( id ).textContent = n; $( id ).hidden = ! n; }

	function drawOpen() {
		$( 'open' ).setAttribute( 'aria-checked', String( board.open ) );
		$( 'open' ).lastChild.textContent = board.open ? 'Commandes ouvertes' : 'Commandes fermées';
	}
	$( 'open' ).addEventListener( 'click', function () {
		act( $( 'open' ), function () {
			return call( 'open', { open: ! board.open } ).then( load ).then( function () { toast( board.open ? 'Les clients peuvent commander.' : 'Les clients voient le menu mais ne peuvent plus commander.' ); } );
		} );
	} );

	/* Son : sonne à l'arrivée, puis toutes les 12 secondes tant qu'une commande attend. */
	function newOrderSound() { N.chime( [ 784, 988, 1175, 988, 1175 ] ); }
	setInterval( function () { if ( page === 'commandes' && by( 'new' ).length ) { newOrderSound(); } }, 12000 );
	setInterval( function () { $( 'sound' ).hidden = N.soundReady() || ( page !== 'commandes' && page !== 'cuisine' ); }, 1000 );
	$( 'sound' ).addEventListener( 'click', function () { N.unlockSound(); setTimeout( newOrderSound, 80 ); } );
	/* Paiements en ligne en cours : on interroge Wave si le client n'est pas revenu sur la page. */
	setInterval( function () {
		board.payments.filter( function ( p ) { return p.route === 'wave_api'; } ).slice( 0, 3 ).forEach( function ( p ) { call( 'payments/' + p.id, { action: 'check' } ).catch( function () {} ); } );
	}, 20000 );
	/* Les minutes avancent même sans nouvelle commande. */
	setInterval( function () { if ( $( 'box' ).open ) { return; } if ( page === 'commandes' ) { drawBoard(); } else if ( page === 'cuisine' ) { drawKitchen(); } }, 30000 );

	/* Garde l'écran de la tablette allumé. */
	var lock = null;
	function stayAwake() {
		if ( ! ( 'wakeLock' in navigator ) || document.hidden || lock || ( page !== 'commandes' && page !== 'cuisine' ) ) { return; }
		navigator.wakeLock.request( 'screen' ).then( function ( l ) { lock = l; l.addEventListener( 'release', function () { lock = null; } ); }, function () {} );
	}
	document.addEventListener( 'visibilitychange', stayAwake );
	document.addEventListener( 'pointerdown', stayAwake );

	/* ---------- Images ---------- */
	/** Réduit la photo dans le téléphone avant l'envoi : une photo de 6 Mo passe à environ 200 Ko. */
	function upload( file, max ) {
		var png = file.type === 'image/png';
		return createImageBitmap( file ).then( function ( bmp ) {
			var k = Math.min( 1, max / Math.max( bmp.width, bmp.height ) ), c = document.createElement( 'canvas' );
			c.width = Math.round( bmp.width * k );
			c.height = Math.round( bmp.height * k );
			c.getContext( '2d' ).drawImage( bmp, 0, 0, c.width, c.height );
			return new Promise( function ( ok ) { c.toBlob( ok, png ? 'image/png' : 'image/jpeg', .85 ); } );
		}, function () { throw new Error( 'Cette image ne s’ouvre pas. Utilisez une photo JPG, PNG ou WebP.' ); } ).then( function ( blob ) {
			var data = new FormData();
			data.append( 'file', blob, png ? 'image.png' : 'image.jpg' );
			return call( 'images', data );
		} );
	}
	function photo( id, url, max, label ) {
		var state = { id: id || 0 }, frame = el( 'div' ), note = el( 'small', { 'class': 'hint' } );
		var pick = el( 'input', { type: 'file', accept: 'image/*', 'class': 'sr', onchange: function () {
			var file = pick.files[ 0 ];
			if ( ! file ) { return; }
			note.textContent = 'Envoi de l’image…';
			state.busy = upload( file, max ).then( function ( d ) { state.id = d.id; show( d.url ); note.textContent = ''; }, function ( e ) { note.textContent = e.message; } );
		} } );
		var remove = el( 'button', { type: 'button', 'class': 'text', onclick: function () { state.id = 0; show( '' ); } }, 'Retirer' );
		function show( src ) { N.fill( frame, src ? el( 'img', { src: src, alt: '' } ) : el( 'div', { 'class': 'none' } ) ); remove.hidden = ! src; }
		show( url );
		state.node = el( 'div', { 'class': 'photo' }, frame, el( 'div', {}, el( 'label', { 'class': 'btn btn-line small' }, pick, label || 'Choisir une photo' ), remove, el( 'div', {}, note ) ) );
		return state;
	}

	/* ---------- Menu ---------- */
	function moved( list, i, by ) {
		var ids = list.map( function ( x ) { return x.id; } );
		ids.splice( i + by, 0, ids.splice( i, 1 )[ 0 ] );
		return ids;
	}
	function arrows( list, i, type, name, reload ) {
		return [ [ -1, '↑', 'Monter ' ], [ 1, '↓', 'Descendre ' ] ].map( function ( a ) {
			return el( 'button', { type: 'button', 'class': 'move', 'aria-label': a[ 2 ] + name, disabled: i + a[ 0 ] < 0 || i + a[ 0 ] >= list.length, onclick: function () { call( 'reorder', { type: type, ids: moved( list, i, a[ 0 ] ) } ).then( reload, oops ); } }, a[ 1 ] );
		} );
	}

	function editCategory( cat ) {
		dialog( cat ? 'Modifier la catégorie' : 'Nouvelle catégorie', function ( close ) {
			var name = input( cat && cat.name, { maxlength: '80', required: true, placeholder: 'Plats, boissons, desserts…' } );
			return el( 'div', { 'class': 'form' },
				form( [ field( 'Nom', name ) ], 'Enregistrer', function () { return call( 'categories', { id: cat ? cat.id : 0, name: name.value } ).then( function () { close(); return drawMenu(); } ); }, close ),
				cat ? el( 'button', { type: 'button', 'class': 'text danger', onclick: function () {
					call( 'categories', { id: cat.id, action: 'delete' } ).then( function () { close(); return drawMenu(); } ).catch( function ( e ) { close(); oops( e ); } );
				} }, 'Supprimer la catégorie' ) : null );
		} );
	}
	function editItem( item, cats, catId ) {
		dialog( item ? 'Modifier le plat' : 'Nouveau plat', function ( close ) {
			var name = input( item && item.name, { maxlength: '120', required: true } );
			var price = input( item && item.price, { type: 'number', inputmode: 'numeric', min: '0', step: '1', required: true } );
			var desc = input( item && item.description, { maxlength: '400', rows: '3', placeholder: 'Ingrédients, accompagnement, contenance…' } );
			var cat = el( 'select', { 'class': 'input' }, cats.map( function ( c ) { return el( 'option', { value: String( c.id ) }, c.name ); } ) );
			cat.value = String( item ? item.category_id : catId );
			var pic = photo( item && item.image_id, item && item.image, 1200 );
			return el( 'div', { 'class': 'form' },
				form( [ field( 'Nom du plat', name ), el( 'div', { 'class': 'two' }, field( 'Prix en FCFA', price ), field( 'Catégorie', cat ) ), field( 'Description', desc ), pic.node ], 'Enregistrer le plat', function () {
					return Promise.resolve( pic.busy ).then( function () {
						return call( 'items', { id: item ? item.id : 0, name: name.value, price: price.value, description: desc.value, category_id: Number( cat.value ), image_id: pic.id } );
					} ).then( function () { close(); toast( 'Plat enregistré. Le menu des clients est à jour.' ); return drawMenu(); } );
				}, close ),
				item ? el( 'button', { type: 'button', 'class': 'text danger', onclick: function () {
					close();
					confirmBox( 'Supprimer ' + item.name + ' ?', 'Pour une rupture de quelques heures, mettez-le plutôt en « Épuisé ».', 'Supprimer', function () { call( 'items', { id: item.id, action: 'delete' } ).then( drawMenu, oops ); } );
				} }, 'Supprimer le plat' ) : null );
		} );
	}
	function drawMenu() {
		return call( 'menu' ).then( function ( cats ) {
			if ( page !== 'menu' ) { return; }
			N.fill( view, el( 'div', { 'class': 'page' },
				el( 'div', { 'class': 'page-head' }, el( 'h1', {}, 'Menu' ), el( 'button', { type: 'button', 'class': 'btn', onclick: function () { editCategory(); } }, 'Ajouter une catégorie' ) ),
				cats.length ? null : el( 'div', { 'class': 'blank' }, el( 'strong', {}, 'Votre menu est vide' ), 'Commencez par une catégorie, par exemple « Plats », puis ajoutez vos plats dedans.' ),
				cats.map( function ( c, i ) {
					return el( 'section', { 'class': 'panel' },
						el( 'div', { 'class': 'panel-head' }, el( 'h2', {}, c.name ), el( 'div', { 'class': 'row' }, arrows( cats, i, 'categories', c.name, drawMenu ),
							el( 'button', { type: 'button', 'class': 'text', onclick: function () { editCategory( c ); } }, 'Renommer' ),
							el( 'button', { type: 'button', 'class': 'btn small', onclick: function () { editItem( null, cats, c.id ); } }, 'Ajouter un plat' ) ) ),
						el( 'ul', {}, c.items.map( function ( it, k ) {
							return el( 'li', { 'class': 'dish-row' + ( it.available ? '' : ' off' ) },
								it.image ? el( 'img', { 'class': 'pic', src: it.image, alt: '', loading: 'lazy' } ) : el( 'span', { 'class': 'pic' } ),
								el( 'div', {}, el( 'strong', {}, it.name ), el( 'span', { 'class': 'num' }, N.money( it.price ) ) ),
								el( 'div', { 'class': 'row' },
									toggle( it.available, [ 'Disponible', 'Épuisé' ], function () { call( 'items', { id: it.id, available: ! it.available } ).then( drawMenu, oops ); } ),
									arrows( c.items, k, 'items', it.name, drawMenu ),
									el( 'button', { type: 'button', 'class': 'btn btn-line small', onclick: function () { editItem( it, cats ); } }, 'Modifier' ) ) );
						} ) ) );
				} ) ) );
		} ).catch( oops );
	}

	/* ---------- Tables ---------- */
	function savePng( table ) {
		var qr = window.qrcode( 0, 'Q' ), cell = 20, margin = 4;
		qr.addData( table.url );
		qr.make();
		var n = qr.getModuleCount(), c = document.createElement( 'canvas' ), g = c.getContext( '2d' );
		c.width = ( n + 2 * margin ) * cell;
		c.height = c.width + 110;
		g.fillStyle = '#fff';
		g.fillRect( 0, 0, c.width, c.height );
		g.fillStyle = '#000';
		for ( var y = 0; y < n; y++ ) { for ( var x = 0; x < n; x++ ) { if ( qr.isDark( y, x ) ) { g.fillRect( ( x + margin ) * cell, ( y + margin ) * cell, cell, cell ); } } }
		g.font = '800 72px Archivo, sans-serif';
		g.textAlign = 'center';
		g.fillText( table.name, c.width / 2, c.width + 40, c.width - 80 );
		el( 'a', { href: c.toDataURL( 'image/png' ), download: 'QR ' + table.name + '.png' } ).click();
	}
	function drawTables() {
		return call( 'tables' ).then( function ( list ) {
			if ( page !== 'tables' ) { return; }
			var count = input( 1, { type: 'number', min: '1', max: '100', 'class': 'input count', 'aria-label': 'Nombre de tables à ajouter' } );
			function send( body ) { return call( 'tables', body ).then( drawTables, oops ); }
			N.fill( view, el( 'div', { 'class': 'page' },
				el( 'div', { 'class': 'page-head' }, el( 'h1', {}, 'Tables et QR codes' ), list.length ? el( 'a', { 'class': 'btn', href: C.print, target: '_blank' }, 'Imprimer tous les QR codes' ) : null ),
				el( 'form', { 'class': 'panel row', onsubmit: function ( e ) { e.preventDefault(); send( { action: 'add', count: Number( count.value ) } ); } }, el( 'strong', {}, 'Nombre de tables à ajouter' ), count, el( 'button', { 'class': 'btn btn-line small' }, 'Ajouter' ) ),
				list.length ? el( 'ul', { 'class': 'panel' }, list.map( function ( t ) {
					return el( 'li', { 'class': 'table-row' }, el( 'strong', {}, t.name ),
						el( 'a', { 'class': 'btn btn-line small', href: C.print + ( C.print.indexOf( '?' ) > -1 ? '&' : '?' ) + 'table=' + t.id, target: '_blank' }, 'Imprimer' ),
						el( 'button', { type: 'button', 'class': 'btn btn-line small', onclick: function () { savePng( t ); } }, 'Image du QR' ),
						el( 'a', { 'class': 'text', href: t.url, target: '_blank', style: { display: 'inline-flex', 'align-items': 'center' } }, 'Voir' ),
						el( 'button', { type: 'button', 'class': 'text', onclick: function () {
							dialog( 'Renommer', function ( close ) {
								var name = input( t.name, { maxlength: '60', required: true } );
								return form( [ field( 'Nom de la table', name, 'Exemple : Terrasse 3. Le QR code reste le même, réimprimez la carte pour afficher le nouveau nom.' ) ], 'Enregistrer', function () { return call( 'tables', { action: 'rename', id: t.id, name: name.value } ).then( function () { close(); return drawTables(); } ); }, close );
							} );
						} }, 'Renommer' ),
						el( 'button', { type: 'button', 'class': 'text', onclick: function () { confirmBox( 'Changer le QR code de ' + t.name + ' ?', 'Utile si des commandes arrivent sans client à la table. L’ancienne carte ne fonctionnera plus : il faudra imprimer la nouvelle.', 'Changer le QR code', function () { send( { action: 'renew', id: t.id } ); } ); } }, 'Changer le code' ),
						el( 'button', { type: 'button', 'class': 'text danger', onclick: function () { confirmBox( 'Supprimer ' + t.name + ' ?', 'Son QR code imprimé ne fonctionnera plus. Les commandes passées restent dans la caisse.', 'Supprimer', function () { send( { action: 'delete', id: t.id } ); } ); } }, 'Supprimer' ) );
				} ) ) : el( 'div', { 'class': 'blank' }, el( 'strong', {}, 'Aucune table' ), 'Indiquez combien de tables vous avez. Chacune reçoit son QR code.' ) ) );
		} ).catch( oops );
	}

	/* ---------- Caisse ---------- */
	function drawDay( date ) {
		return call( 'day' + ( date ? '?date=' + date : '' ) ).then( function ( d ) {
			if ( page !== 'caisse' ) { return; }
			var total = d.received.reduce( function ( n, r ) { return n + r.amount; }, 0 );
			var due = d.orders.filter( function ( o ) { return o.status !== 'cancelled' && o.payment !== 'paid'; } ).reduce( function ( n, o ) { return n + o.total; }, 0 );
			var pick = input( d.date, { type: 'date', max: d.today, 'aria-label': 'Jour', onchange: function () { drawDay( pick.value ); } } );
			N.fill( view, el( 'div', { 'class': 'page' },
				el( 'div', { 'class': 'page-head' }, el( 'h1', {}, 'Caisse' ), el( 'div', {}, pick ) ),
				el( 'section', { 'class': 'panel till' },
					el( 'div', {}, el( 'p', {}, 'Encaissé' ), el( 'p', { 'class': 'big num' }, N.money( total ) ), due ? el( 'p', { 'class': 'hint', style: { 'margin-top': '.6rem' } }, 'Reste à encaisser : ' + N.money( due ) ) : null ),
					d.received.length ? el( 'dl', {}, d.received.map( function ( r ) { return el( 'div', {}, el( 'dt', {}, r.label ), el( 'dd', { 'class': 'num' }, N.money( r.amount ) ) ); } ) ) : el( 'p', { 'class': 'hint' }, 'Aucun paiement ce jour.' ) ),
				d.duplicates.length ? el( 'section', { 'class': 'alert' }, d.duplicates.map( function ( x ) { return el( 'p', {}, x.table + ' a payé deux fois : ' + N.money( x.amount ) + ' à rembourser (' + x.label + ( x.ref ? ', ' + x.ref : '' ) + ').' ); } ) ) : null,
				d.orders.length ? el( 'section', { 'class': 'panel table-wrap' }, el( 'table', { 'class': 'day' },
					el( 'thead', {}, el( 'tr', {}, el( 'th', {}, 'N°' ), el( 'th', {}, 'Heure' ), el( 'th', {}, 'Table' ), el( 'th', {}, 'Commande' ), el( 'th', {}, 'Étape' ), el( 'th', { 'class': 'right' }, 'Total' ) ) ),
					el( 'tbody', {}, d.orders.map( function ( o ) {
						var dot = el( 'span', { 'class': 'dot' }, N.words[ o.status ] );
						N.paint( dot, o.status );
						return el( 'tr', {}, el( 'td', { 'class': 'num' }, String( o.number ) ), el( 'td', { 'class': 'num' }, N.time( o.at[ 'new' ] ) ), el( 'td', {}, o.table ),
							el( 'td', {}, o.lines.map( function ( l ) { return l.qty + ' × ' + l.name; } ).join( ', ' ) ),
							el( 'td', {}, dot ),
							el( 'td', { 'class': 'right' }, el( 'span', { 'class': 'num' }, N.money( o.total ) ), el( 'br' ), el( 'small', { 'class': 'hint' }, o.payment === 'paid' ? ( o.status === 'cancelled' ? 'À rembourser' : opLabel( o.operator ) ) : ( o.status === 'cancelled' ? '' : 'À payer' ) ) ) );
					} ) ) ) ) : el( 'div', { 'class': 'blank' }, el( 'strong', {}, 'Aucune commande ce jour' ) ) ) );
		} ).catch( oops );
	}

	/* ---------- Réglages ---------- */
	function drawSettings() {
		return call( 'settings' ).then( function ( s ) {
			if ( page !== 'reglages' ) { return; }
			function save( data, text ) { return call( 'settings', data ).then( function ( n ) { s = n; $( 'who' ).textContent = n.name; toast( text ); return drawSettings(); } ); }

			var name = input( s.name, { maxlength: '120', required: true } ), phone = input( s.phone, { maxlength: '40', type: 'tel' } ), address = input( s.address, { maxlength: '190' } );
			var welcome = input( s.welcome, { maxlength: '160', placeholder: 'Plat du jour : thiof grillé' } );
			var color = el( 'input', { type: 'color', 'class': 'swatch' } );
			color.value = s.color.toLowerCase();
			var logo = photo( s.logo_id, s.logo, 600, 'Choisir un logo' );

			var cash = check( 'Espèces, encaissées à table', s.cash );
			var ops = [ 'wave', 'orange', 'free' ].map( function ( op ) {
				var m = s.manual[ op ], on = check( opLabel( op ), m.on );
				var number = input( m.number, { maxlength: '40', inputmode: 'tel' } ), holder = input( m.holder, { maxlength: '60' } ), link = input( m.link, { type: 'url', placeholder: 'https://' } );
				var more = el( 'div', { 'class': 'two' }, field( op === 'orange' ? 'Numéro ou code marchand' : 'Numéro', number ), field( 'Nom affiché du compte', holder ), field( 'Lien de paiement (facultatif)', link ) );
				more.hidden = ! m.on;
				on.input.addEventListener( 'change', function () { more.hidden = ! on.input.checked; } );
				return { op: op, node: el( 'div', {}, on.node, more ), value: function () { return { on: on.input.checked, number: number.value, holder: holder.value, link: link.value }; } };
			} );
			function secret( hint, label ) { return input( '', { type: 'password', autocomplete: 'off', placeholder: hint ? 'Enregistrée ' + hint : '', 'aria-label': label } ); }
			var wOn = check( 'Activer Wave automatique', s.wave.on ), wKey = secret( s.wave.key, 'Clé API Wave' );
			var pOn = check( 'Activer PayTech', s.paytech.on ), pKey = secret( s.paytech.key, 'Clé API PayTech' ), pSecret = secret( s.paytech.secret, 'Clé secrète PayTech' ), pTest = check( 'Mode test (aucune vraie vente)', s.paytech.test );

			var cur = input( '', { type: 'password', autocomplete: 'current-password', required: true } ), fresh = input( '', { type: 'password', autocomplete: 'new-password', minlength: '8', required: true } );

			N.fill( view, el( 'div', { 'class': 'page' }, el( 'h1', { 'class': 'sr' }, 'Réglages' ),
				el( 'section', { 'class': 'panel' }, el( 'h2', {}, 'Votre restaurant' ), form( [
					el( 'div', { 'class': 'two' }, field( 'Nom', name ), field( 'Téléphone', phone ) ), field( 'Adresse', address ),
					field( 'Message en haut du menu (facultatif)', welcome ),
					el( 'div', { 'class': 'two' }, el( 'div', { 'class': 'field' }, el( 'span', {}, 'Logo' ), logo.node ), field( 'Couleur du menu et des QR codes', color ) )
				], 'Enregistrer', function () {
					return Promise.resolve( logo.busy ).then( function () { return save( { name: name.value, phone: phone.value, address: address.value, welcome: welcome.value, color: color.value, logo_id: logo.id }, 'Réglages enregistrés.' ); } );
				} ) ),

				el( 'section', { 'class': 'panel' }, el( 'h2', {}, 'Moyens de paiement' ), form( [
					cash.node,
					el( 'div', { 'class': 'group' }, el( 'p', {}, el( 'strong', {}, 'Sur votre compte, avec votre confirmation. ' ), 'Le client paie sur votre numéro, puis vous confirmez la réception dans « Commandes ». Rien d’autre à installer.' ), ops.map( function ( o ) { return o.node; } ) ),
					el( 'div', { 'class': 'group' }, el( 'p', {}, el( 'strong', {}, 'Wave automatique. ' ), 'Le montant est prérempli et le paiement se confirme tout seul. Il faut un compte Wave Business avec accès API.' ), wOn.node,
						field( 'Clé API Wave', wKey ), el( 'div', { 'class': 'field' }, el( 'span', {}, 'Adresse de notification à donner à Wave' ), el( 'code', { 'class': 'code' }, s.wave.hook ) ) ),
					el( 'div', { 'class': 'group' }, el( 'p', {}, el( 'strong', {}, 'PayTech. ' ), 'Orange Money, Mixx by Yas, Wave et carte bancaire, confirmés tout seuls. Il faut un compte marchand PayTech.' ), pOn.node,
						el( 'div', { 'class': 'two' }, field( 'Clé API', pKey ), field( 'Clé secrète', pSecret ) ), pTest.node )
				], 'Enregistrer les paiements', function () {
					var manual = {};
					ops.forEach( function ( o ) { manual[ o.op ] = o.value(); } );
					return save( { cash: cash.input.checked, manual: manual, wave: { on: wOn.input.checked, key: wKey.value }, paytech: { on: pOn.input.checked, key: pKey.value, secret: pSecret.value, test: pTest.input.checked } }, 'Moyens de paiement enregistrés.' );
				} ) ),

				C.admin ? null : el( 'section', { 'class': 'panel' }, el( 'h2', {}, 'Mot de passe' ), form( [
					el( 'div', { 'class': 'two' }, field( 'Mot de passe actuel', cur ), field( 'Nouveau mot de passe', fresh, 'Au moins 8 caractères.' ) )
				], 'Changer le mot de passe', function () { return call( 'password', { current: cur.value, 'new': fresh.value } ).then( function () { location.reload(); } ); } ) ),
				el( 'a', { 'class': 'btn btn-line leave', href: C.leave[ 0 ] }, C.leave[ 1 ] ) ) );
		} ).catch( oops );
	}

	/* ---------- Navigation ---------- */
	var pages = { commandes: function () { drawBoard(); refresh(); }, cuisine: function () { drawKitchen(); refresh(); }, menu: drawMenu, tables: drawTables, caisse: function () { drawDay(); }, reglages: drawSettings };
	function go() {
		var to = location.hash.slice( 1 );
		page = pages[ to ] ? to : 'commandes';
		document.querySelectorAll( '#nav a' ).forEach( function ( a ) {
			if ( a.hash === '#' + page ) { a.setAttribute( 'aria-current', 'page' ); a.scrollIntoView( { inline: 'center', block: 'nearest' } ); } else { a.removeAttribute( 'aria-current' ); }
		} );
		if ( $( 'box' ).open ) { $( 'box' ).close(); }
		$( 'toast' ).classList.remove( 'on' );
		N.fill( view );
		pages[ page ]();
		window.scrollTo( 0, 0 );
	}
	var refresh = N.watch( function () { return [ C.live ]; }, load, function ( online ) { $( 'offline' ).hidden = online; } );
	window.addEventListener( 'hashchange', go );
	go();
}() );
