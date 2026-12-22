/* Reçoit les notifications, même page fermée ou écran éteint. */
var api = new URL( self.location.href ).searchParams.get( 'api' );

self.addEventListener( 'install', function () { self.skipWaiting(); } );
self.addEventListener( 'activate', function ( e ) { e.waitUntil( self.clients.claim() ); } );

self.addEventListener( 'push', function ( e ) {
	e.waitUntil(
		self.registration.pushManager.getSubscription().then( function ( sub ) {
			if ( ! sub ) { throw new Error(); }
			return fetch( api + 'client/push-message', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { endpoint: sub.endpoint } ), cache: 'no-store', credentials: 'omit' } );
		} ).then( function ( r ) {
			if ( ! r.ok ) { throw new Error(); }
			return r.json();
		} ).catch( function () {
			// Le navigateur exige une notification à chaque réveil.
			return { title: 'Votre commande', body: 'Votre commande a avancé. Ouvrez la page de suivi.', tag: 'nresto' };
		} ).then( function ( m ) {
			return self.registration.showNotification( m.title, { body: m.body, tag: m.tag, renotify: true, icon: m.icon || undefined, vibrate: [ 200, 100, 200 ], data: { url: m.url } } );
		} )
	);
} );

self.addEventListener( 'notificationclick', function ( e ) {
	e.notification.close();
	var url = e.notification.data && e.notification.data.url;
	if ( ! url ) { return; }
	e.waitUntil(
		self.clients.matchAll( { type: 'window', includeUncontrolled: true } ).then( function ( pages ) {
			var open = pages.filter( function ( p ) { return p.url.split( '?' )[ 0 ] === url.split( '?' )[ 0 ]; } )[ 0 ];
			return open ? open.focus() : self.clients.openWindow( url );
		} )
	);
} );
