/* Outils partagés : éléments, montants, API, temps réel, son. */
( function () {
	'use strict';
	var N = window.NResto = {};

	/** Crée un élément. Les textes passent toujours par textContent : aucune injection possible. */
	N.el = function ( tag, props ) {
		var node = document.createElement( tag );
		Object.keys( props || {} ).forEach( function ( k ) {
			var v = props[ k ];
			if ( v === null || v === undefined || v === false ) { return; }
			if ( k === 'class' ) { node.className = v; }
			else if ( k === 'style' ) { Object.keys( v ).forEach( function ( p ) { node.style.setProperty( p, v[ p ] ); } ); }
			else if ( k.slice( 0, 2 ) === 'on' ) { node.addEventListener( k.slice( 2 ), v ); }
			else if ( k in node && typeof v !== 'string' ) { node[ k ] = v; }
			else { node.setAttribute( k, v === true ? '' : v ); }
		} );
		N.add( node, Array.prototype.slice.call( arguments, 2 ) );
		return node;
	};
	N.add = function ( node, children ) {
		children.forEach( function ( c ) {
			if ( Array.isArray( c ) ) { N.add( node, c ); }
			else if ( c !== null && c !== undefined && c !== false ) { node.append( c ); }
		} );
	};
	N.fill = function ( node ) {
		node.replaceChildren();
		N.add( node, Array.prototype.slice.call( arguments, 1 ) );
		return node;
	};
	N.$ = function ( id ) { return document.getElementById( id ); };

	/** Icône du jeu templates/icones.php. */
	N.icon = function ( name ) {
		var ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS( ns, 'svg' ), use = document.createElementNS( ns, 'use' );
		svg.setAttribute( 'class', 'i' );
		svg.setAttribute( 'aria-hidden', 'true' );
		use.setAttribute( 'href', '#i-' + name );
		svg.append( use );
		return svg;
	};
	N.icons = { 'new': 'orders', kitchen: 'flame', ready: 'bell', served: 'plate', cancelled: 'close' };

	N.opMark = function ( op ) { return N.el( 'span', { 'class': 'op' }, N.icon( op === 'cash' ? 'cash' : op === 'card' ? 'card' : 'phone' ) ); };

	N.money = function ( n ) {
		return String( n ).replace( /\B(?=(\d{3})+(?!\d))/g, '\u00a0' ) + '\u00a0FCFA';
	};
	N.time = function ( s ) {
		return new Date( s * 1000 ).toLocaleTimeString( 'fr-FR', { hour: '2-digit', minute: '2-digit' } );
	};

	/** Étapes : mot affiché, et couleurs prises dans la feuille de style. */
	N.steps = [ 'new', 'kitchen', 'ready', 'served' ];
	N.words = { 'new': 'Reçue', kitchen: 'En cuisine', ready: 'Prête', served: 'Servie', cancelled: 'Annulée' };
	N.paint = function ( node, state ) {
		node.style.setProperty( '--state', 'var(--' + state + ')' );
		node.style.setProperty( '--on-state', 'var(--on-' + state + ')' );
	};

	/** Appel API. Rejette avec un message lisible ; err.data contient le détail renvoyé par le serveur. */
	N.call = function ( base, path, body, headers ) {
		var parts = path.split( '?' );
		var url = base + parts[ 0 ];
		var query = ( parts[ 1 ] ? parts[ 1 ] + '&' : '' ) + '_=' + Date.now();
		url += ( url.indexOf( '?' ) > -1 ? '&' : '?' ) + query;
		var opts = { method: body ? 'POST' : 'GET', headers: Object.assign( {}, headers ), cache: 'no-store', credentials: headers ? 'same-origin' : 'omit' };
		if ( body instanceof FormData ) { opts.body = body; }
		else if ( body ) { opts.body = JSON.stringify( body ); opts.headers[ 'Content-Type' ] = 'application/json'; }
		return fetch( url, opts ).catch( function () {
			var e = new Error( 'Pas de connexion internet. Vérifiez votre réseau et réessayez.' );
			e.offline = true;
			throw e;
		} ).then( function ( res ) {
			return res.json().catch( function () { return {}; } ).then( function ( data ) {
				if ( res.ok ) { return data; }
				var e = new Error( data.message || 'Le site ne répond pas. Réessayez.' );
				e.status = res.status;
				e.code = data.code;
				e.data = data.data || {};
				throw e;
			} );
		} );
	};

	/**
	 * Surveille de petits fichiers et appelle load() quand l'un d'eux change.
	 *
	 * urls()   liste des fichiers à surveiller en ce moment
	 * load()   promesse qui recharge les données
	 * state()  reçoit true (en ligne) ou false (hors ligne)
	 */
	N.watch = function ( urls, load, state ) {
		var seen = {}, misses = 0, dirty = true, last = 0, timer, running = false;

		function read( url ) {
			return fetch( url + '?' + Date.now(), { cache: 'no-store', credentials: 'omit' } )
				.then( function ( r ) { return r.ok ? r.json() : null; } )
				.catch( function () { return null; } );
		}
		function tick() {
			clearTimeout( timer );
			if ( running ) { return; }
			running = true;
			var list = urls();
			// Fichiers illisibles chez cet hébergeur : on passe par l'API, et on retente un fichier de temps en temps.
			var direct = misses >= 3 && misses % 12 !== 0;
			( direct ? Promise.resolve( [] ) : Promise.all( list.map( read ) ) ).then( function ( found ) {
				var hit = false;
				found.forEach( function ( f, i ) {
					if ( ! f ) { return; }
					hit = true;
					if ( seen[ list[ i ] ] !== f.v ) { seen[ list[ i ] ] = f.v; dirty = true; }
				} );
				misses = hit || ! list.length ? 0 : misses + 1;
				var wait = misses >= 3 ? 4500 : 30000;
				if ( ! dirty && ( ! list.length || Date.now() - last < wait ) ) { return; }
				return load().then( function () {
					dirty = false;
					last = Date.now();
					state( true );
				}, function ( e ) {
					dirty = true;
					state( ! e.offline );
				} );
			} ).then( function () {
				running = false;
				timer = setTimeout( tick, dirty ? 4000 : 2000 );
			} );
		}
		function now() { dirty = true; tick(); }
		document.addEventListener( 'visibilitychange', function () { if ( ! document.hidden ) { now(); } } );
		window.addEventListener( 'online', now );
		window.addEventListener( 'pageshow', function ( e ) { if ( e.persisted ) { now(); } } );
		tick();
		return now;
	};

	/* Son : le navigateur ne l'autorise qu'après un premier appui sur la page. */
	var ctx;
	N.unlockSound = function () {
		var A = window.AudioContext || window.webkitAudioContext;
		if ( ! A ) { return; }
		ctx = ctx || new A();
		if ( ctx.state === 'suspended' ) { ctx.resume(); }
	};
	N.soundReady = function () { return !! ctx && ctx.state === 'running'; };
	N.chime = function ( notes ) {
		if ( ! N.soundReady() ) { return; }
		notes.forEach( function ( f, i ) {
			var o = ctx.createOscillator(), g = ctx.createGain(), t = ctx.currentTime + i * .17;
			o.type = 'triangle';
			o.frequency.value = f;
			g.gain.setValueAtTime( 0, t );
			g.gain.linearRampToValueAtTime( .5, t + .015 );
			g.gain.exponentialRampToValueAtTime( .001, t + .45 );
			o.connect( g ).connect( ctx.destination );
			o.start( t );
			o.stop( t + .5 );
		} );
	};
	document.addEventListener( 'pointerdown', N.unlockSound );

	/* Mémoire du téléphone. Sans stockage (navigation privée), la page continue de fonctionner. */
	N.store = {
		get: function ( k ) { try { return JSON.parse( localStorage.getItem( k ) ); } catch ( e ) { return null; } },
		set: function ( k, v ) { try { localStorage.setItem( k, JSON.stringify( v ) ); } catch ( e ) {} }
	};
	/** Commandes passées depuis ce téléphone ces 12 dernières heures. */
	N.myOrders = function ( rid, add ) {
		var key = 'nresto-commandes-' + rid, limit = Date.now() - 432e5;
		var list = ( N.store.get( key ) || [] ).filter( function ( o ) { return o.at > limit; } );
		if ( add && ! list.some( function ( o ) { return o.t === add; } ) ) { list.push( { t: add, at: Date.now() } ); N.store.set( key, list ); }
		return list.map( function ( o ) { return o.t; } );
	};
}() );
