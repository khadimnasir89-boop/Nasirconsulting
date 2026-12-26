/** Thème Nasir 360 : menu, en-tête qui revient, raccourcis sur téléphone. */
( function () {
	'use strict';
	var doc = document;
	var racine = doc.documentElement;
	var entete = doc.querySelector( '[data-entete]' );
	var ouvrir = doc.querySelector( '[data-ouvrir]' );
	var menu = doc.getElementById( 'n360t-menu' );
	var raccourcis = doc.querySelector( '[data-raccourcis]' );
	var large = window.matchMedia( '(min-width: 1181px)' );

	/* ---------- Menu sur téléphone et tablette ---------- */
	function basculer( ouvert ) {
		racine.classList.toggle( 'est-ouvert-menu', ouvert );
		ouvrir.setAttribute( 'aria-expanded', ouvert ? 'true' : 'false' );
		ouvrir.querySelector( '[data-ouvrir-texte]' ).textContent = ouvert ? 'Fermer' : 'Menu';
	}
	if ( ouvrir && menu ) {
		ouvrir.addEventListener( 'click', function () {
			basculer( ! racine.classList.contains( 'est-ouvert-menu' ) );
		} );
		menu.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( 'a' ) ) {
				basculer( false );
			}
		} );
		large.addEventListener( 'change', function () {
			basculer( false );
		} );
	}

	/* ---------- Sous-menus ---------- */
	var deplier = Array.prototype.slice.call( doc.querySelectorAll( '[data-deplier]' ) );
	function fermer( sauf ) {
		deplier.forEach( function ( b ) {
			if ( b !== sauf ) {
				b.setAttribute( 'aria-expanded', 'false' );
				b.parentNode.classList.remove( 'est-ouvert' );
			}
		} );
	}
	deplier.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var ouvert = 'true' !== b.getAttribute( 'aria-expanded' );
			fermer( b );
			b.setAttribute( 'aria-expanded', ouvert ? 'true' : 'false' );
			b.parentNode.classList.toggle( 'est-ouvert', ouvert );
		} );
		b.parentNode.addEventListener( 'focusout', function ( e ) {
			if ( large.matches && e.relatedTarget && ! b.parentNode.contains( e.relatedTarget ) ) {
				fermer();
			}
		} );
	} );
	doc.addEventListener( 'click', function ( e ) {
		if ( large.matches && ! e.target.closest( '.menu-item-has-children' ) ) {
			fermer();
		}
	} );
	doc.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' !== e.key ) {
			return;
		}
		if ( racine.classList.contains( 'est-ouvert-menu' ) ) {
			basculer( false );
			ouvrir.focus();
			return;
		}
		var actif = deplier.filter( function ( b ) {
			return 'true' === b.getAttribute( 'aria-expanded' );
		} )[ 0 ];
		if ( actif ) {
			fermer();
			actif.focus();
		}
	} );

	/* ---------- L'en-tête revient quand on remonte ---------- */
	var avant = 0;
	var prevu = true;
	function suivre() {
		prevu = false;
		var y = window.scrollY;
		if ( entete ) {
			var loin = y > entete.offsetHeight * 1.5;
			var monte = y < avant - 4;
			var descend = y > avant + 4;
			if ( ! loin && y <= 2 ) {
				entete.classList.remove( 'est-suivi', 'est-visible' );
			} else if ( loin && monte ) {
				entete.classList.add( 'est-suivi' );
				// Le navigateur doit placer l'en-tête hors champ avant de le faire descendre.
				void entete.offsetHeight;
				entete.classList.add( 'est-visible' );
			} else if ( descend ) {
				entete.classList.remove( 'est-visible' );
			}
		}
		if ( raccourcis ) {
			raccourcis.classList.toggle( 'est-visible', y > window.innerHeight * 0.7 );
		}
		if ( Math.abs( y - avant ) > 4 || y <= 2 ) {
			avant = y;
		}
	}
	addEventListener( 'scroll', function () {
		if ( ! prevu ) {
			prevu = true;
			requestAnimationFrame( suivre );
		}
	}, { passive: true } );
	// La position se lit une fois la page posée : plus tôt, le téléphone calculerait la mise en page deux fois.
	requestAnimationFrame( suivre );
} )();
