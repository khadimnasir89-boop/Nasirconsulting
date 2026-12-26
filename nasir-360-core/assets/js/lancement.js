/** Mise en ligne : vérification des anciennes adresses et retour arrière. */
( function () {
	'use strict';
	var c = window.n360Lancement;
	var doc = document;
	if ( ! c ) {
		return;
	}

	/* ---------- Anciennes adresses ---------- */
	var bouton = doc.querySelector( '[data-verifier-adresses]' );
	var plus = doc.querySelector( '[data-adresses-plus]' );
	var etat = doc.querySelector( '[data-adresses-etat]' );
	var table = doc.querySelector( '[data-adresses-table]' );

	function chemin( ligne ) {
		var t = ligne.trim();
		if ( ! t ) {
			return '';
		}
		try {
			var u = new URL( t, c.racine + '/' );
			return u.pathname + u.search;
		} catch ( e ) {
			return '';
		}
	}
	function cellule( rang, contenu ) {
		var td = doc.createElement( 'td' );
		if ( typeof contenu === 'string' ) {
			td.textContent = contenu;
		} else if ( contenu ) {
			td.appendChild( contenu );
		}
		rang.appendChild( td );
	}
	if ( bouton ) {
		bouton.addEventListener( 'click', function () {
			var liste = c.adresses.concat( plus.value.split( '\n' ) ).map( chemin ).filter( function ( v, i, t ) {
				return v && t.indexOf( v ) === i;
			} );
			var corps = table.querySelector( 'tbody' );
			var base = new URL( c.racine + '/' ).pathname.replace( /\/$/, '' );
			var compte = { ok: 0, deplacee: 0, absente: 0 };
			var i = 0;
			corps.textContent = '';
			table.hidden = false;
			bouton.disabled = true;

			function suite() {
				if ( i >= liste.length ) {
					return Promise.resolve();
				}
				var adresse = liste[ i++ ];
				var rang = doc.createElement( 'tr' );
				corps.appendChild( rang );
				var code = doc.createElement( 'code' );
				code.textContent = adresse;
				cellule( rang, code );
				etat.textContent = i + ' sur ' + liste.length;
				return fetch( new URL( c.racine ).origin + base + adresse, { credentials: 'omit', cache: 'no-store' } ).then( function ( r ) {
					if ( r.ok && ! r.redirected ) {
						compte.ok++;
						cellule( rang, 'Conservée' );
						cellule( rang, '' );
					} else if ( r.ok ) {
						compte.deplacee++;
						cellule( rang, 'Redirigée vers ' + new URL( r.url ).pathname );
						cellule( rang, '' );
					} else {
						compte.absente++;
						rang.className = 'n360-absente';
						cellule( rang, 'Répond avec le code ' + r.status );
						var a = doc.createElement( 'a' );
						a.href = c.rediriger + encodeURIComponent( adresse );
						a.textContent = 'Rediriger';
						cellule( rang, a );
					}
				}, function () {
					compte.absente++;
					rang.className = 'n360-absente';
					cellule( rang, 'Ne répond pas' );
					cellule( rang, '' );
				} ).then( suite );
			}
			Promise.all( [ suite(), suite(), suite() ] ).then( function () {
				etat.textContent = compte.ok + ' conservées, ' + compte.deplacee + ' redirigées, ' + compte.absente + ' à corriger.';
				bouton.disabled = false;
			} );
		} );
	}

	/* ---------- Pages prêtes ---------- */
	var preparer = doc.querySelector( '[data-preparer]' );
	if ( preparer && window.n360Preparer ) {
		preparer.addEventListener( 'click', function () {
			var dit = doc.querySelector( '[data-preparer-etat]' );
			preparer.disabled = true;
			window.n360Preparer( preparer.dataset.preparer, function ( n, total ) {
				dit.textContent = n + ' sur ' + total;
				if ( n === total ) {
					doc.querySelector( '[data-pretes]' ).textContent = total + ' pages prêtes sur ' + total;
				}
			} ).catch( function ( e ) {
				dit.textContent = 'Arrêt : ' + e.message;
			} ).then( function () {
				preparer.disabled = false;
			} );
		} );
	}

	/* ---------- Retour arrière ---------- */
	var retour = doc.querySelector( '[data-retour]' );
	if ( retour ) {
		retour.addEventListener( 'click', function () {
			if ( ! window.confirm( 'Les textes, les pages et les réglages reviennent à leur version d’avant l’installation. Continuer ?' ) ) {
				return;
			}
			var zone = doc.querySelector( '[data-retour-zone]' );
			var barre = zone.querySelector( '.n360-barre span' );
			var texte = zone.querySelector( '[data-retour-etat]' );
			retour.disabled = true;
			zone.hidden = false;
			function lot( total ) {
				var d = new FormData();
				d.append( 'action', 'n360_retour' );
				d.append( 'jeton', retour.dataset.retour );
				d.append( 'total', total || 0 );
				fetch( c.ajax, { method: 'POST', body: d, credentials: 'same-origin' } ).then( function ( r ) {
					return r.json();
				} ).then( function ( r ) {
					if ( ! r.success ) {
						throw new Error( r.data || 'Action refusée.' );
					}
					barre.style.width = r.data.progres + '%';
					if ( r.data.reste ) {
						texte.textContent = 'Encore ' + r.data.reste + ' contenus.';
						lot( r.data.total );
					} else {
						texte.textContent = 'Le site est revenu à sa version d’avant.';
					}
				} ).catch( function ( e ) {
					texte.textContent = 'Arrêt : ' + e.message + ' Relancez, la reprise se fait là où elle s’est arrêtée.';
					retour.disabled = false;
				} );
			}
			lot( 0 );
		} );
	}
	doc.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-confirmer]' );
		if ( b && ! window.confirm( b.dataset.confirmer ) ) {
			e.preventDefault();
		}
	} );
} )();
