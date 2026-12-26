/**
 * Page Tarifs : le ruban de l'en-tête, la sélection et l'estimation.
 * Sans ce script, la grille reste lisible et ses cases partent avec le formulaire.
 */
( function () {
	'use strict';
	var doc = document;
	var panier = window.n360Panier;
	var calme = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	if ( ! panier ) {
		return;
	}
	function tous( s, dans ) {
		return Array.prototype.slice.call( ( dans || doc ).querySelectorAll( s ) );
	}
	function neuf( el, cle ) {
		if ( el[ '_n360' + cle ] ) {
			return false;
		}
		el[ '_n360' + cle ] = true;
		return true;
	}

	/* ---------- Le ruban : des lignes qui se croisent quand il se tord ---------- */
	function ruban( tete ) {
		var toile = tete.querySelector( 'canvas' );
		var c = toile && toile.getContext( '2d' );
		if ( ! c || ! neuf( tete, 'ruban' ) ) {
			return;
		}
		// Moins de lignes et de points sur un téléphone, dessinés une seule fois.
		var petit = window.innerWidth < 1025;
		var LIGNES = petit ? 30 : 44;
		var PAS = petit ? 72 : 120;
		// Le n puis le c du logo, étirés sur la largeur : proportions de l'en-tête.
		var P = [ [ 0.5, 1.9 ], [ 0.575, 1.14 ], [ 0.575, 0.2 ], [ 0.67, -0.05 ], [ 0.75, 0.48 ], [ 0.82, 1.02 ], [ 0.94, 0.82 ], [ 1.06, 0.12 ], [ 1.2, -0.6 ] ];
		var l = 0;
		var h = 0;
		var axe = [];
		var teinte = null;
		var prevu = false;

		function point( s ) {
			var n = P.length - 3;
			var i = Math.min( n - 1, Math.floor( s * n ) );
			var t = s * n - i;
			var o = [];
			for ( var k = 0; k < 2; k++ ) {
				var a = P[ i ][ k ];
				var b = P[ i + 1 ][ k ];
				var d = P[ i + 2 ][ k ];
				var e = P[ i + 3 ][ k ];
				o.push( 0.5 * ( 2 * b + ( d - a ) * t + ( 2 * a - 5 * b + 4 * d - e ) * t * t + ( 3 * b - a - 3 * d + e ) * t * t * t ) );
			}
			return [ o[ 0 ] * l, o[ 1 ] * h ];
		}
		function mesurer() {
			var r = toile.getBoundingClientRect();
			var d = Math.min( 2, window.devicePixelRatio || 1 );
			if ( ! r.width || ( Math.abs( r.width - l ) < 1 && Math.abs( r.height - h ) < 1 ) ) {
				return false;
			}
			l = r.width;
			h = r.height;
			toile.width = Math.round( l * d );
			toile.height = Math.round( h * d );
			c.setTransform( d, 0, 0, d, 0, 0 );
			axe = [];
			for ( var i = 0; i <= PAS; i++ ) {
				var a = point( Math.max( 0, i / PAS - 0.004 ) );
				var b = point( Math.min( 1, i / PAS + 0.004 ) );
				var m = point( i / PAS );
				var g = Math.hypot( b[ 0 ] - a[ 0 ], b[ 1 ] - a[ 1 ] ) || 1;
				axe.push( [ m[ 0 ], m[ 1 ], -( b[ 1 ] - a[ 1 ] ) / g, ( b[ 0 ] - a[ 0 ] ) / g ] );
			}
			teinte = c.createLinearGradient( l * 0.5, 0, l, 0 );
			teinte.addColorStop( 0, '#5b6cf0' );
			teinte.addColorStop( 0.34, '#b8b2f4' );
			teinte.addColorStop( 0.62, '#ffb9a6' );
			teinte.addColorStop( 1, '#e8453c' );
			return true;
		}
		function dessiner() {
			prevu = false;
			c.clearRect( 0, 0, l, h );
			c.strokeStyle = teinte;
			c.lineWidth = l < 700 ? 0.8 : 1;
			var tour = Math.min( 1.2, Math.max( 0, -tete.getBoundingClientRect().top / h ) );
			var large = Math.min( h * 0.42, l * 0.17 );
			for ( var j = 0; j < LIGNES; j++ ) {
				var u = 2 * j / ( LIGNES - 1 ) - 1;
				c.beginPath();
				for ( var i = 0; i <= PAS; i++ ) {
					var s = i / PAS;
					var a = axe[ i ];
					var e = u * large * ( 0.35 + 0.65 * Math.sin( Math.PI * Math.min( 1, s * 1.15 ) ) ) * Math.cos( 0.35 + s * 4.4 + u * 0.5 + tour * 1.7 );
					c[ i ? 'lineTo' : 'moveTo' ]( a[ 0 ] + a[ 2 ] * e, a[ 1 ] + a[ 3 ] * e );
				}
				c.stroke();
			}
		}
		function demander() {
			if ( ! prevu ) {
				prevu = true;
				requestAnimationFrame( dessiner );
			}
		}
		mesurer();
		dessiner();
		if ( ! calme.matches ) {
			// Une seule entrée : le ruban se déroule de gauche à droite. La feuille de style s'en charge.
			toile.classList.add( 'est-roule' );
			requestAnimationFrame( function () {
				requestAnimationFrame( function () {
					toile.classList.remove( 'est-roule' );
				} );
			} );
			if ( ! petit ) {
				addEventListener( 'scroll', demander, { passive: true } );
			}
		}
		addEventListener( 'resize', function () {
			if ( mesurer() ) {
				demander();
			}
		} );
		if ( doc.fonts && doc.fonts.ready ) {
			doc.fonts.ready.then( function () {
				if ( mesurer() ) {
					demander();
				}
			} );
		}
	}

	/* ---------- La grille ---------- */
	function grille( form ) {
		if ( ! neuf( form, 'tarifs' ) ) {
			return;
		}
		var cases = tous( '[data-tarif]', form );
		var ticket = form.querySelector( '[data-ticket]' );
		var detail = ticket.querySelector( '[data-ticket-detail]' );
		var liste = ticket.querySelector( '[data-ticket-lignes]' );
		var ouvrir = ticket.querySelector( '[data-ticket-ouvrir]' );
		var total = ticket.querySelector( '[data-ticket-total]' );
		var whatsapp = ticket.querySelector( '[data-ticket-whatsapp]' );
		var enVue = false;

		panier.actualiser( form );

		function deplier( oui ) {
			detail.hidden = ! oui;
			ouvrir.setAttribute( 'aria-expanded', oui ? 'true' : 'false' );
		}
		function placer() {
			doc.documentElement.classList.toggle( 'est-estimation', enVue && ! ticket.hidden );
		}
		function montrer() {
			var p = panier.prises();
			var cles = Object.keys( p );
			var t = panier.totaux();
			cases.forEach( function ( c ) {
				c.checked = !! p[ c.value ];
			} );
			ticket.hidden = ! cles.length;
			ticket.setAttribute( 'data-pret', '' );
			if ( ! cles.length ) {
				deplier( false );
				placer();
				return;
			}
			ouvrir.hidden = false;
			ouvrir.firstElementChild.textContent = cles.length + ( cles.length > 1 ? ' prestations' : ' prestation' );
			liste.textContent = '';
			cles.forEach( function ( cle ) {
				var li = doc.createElement( 'li' );
				var nom = doc.createElement( 'span' );
				var montant = doc.createElement( 'span' );
				var b = doc.createElement( 'button' );
				nom.textContent = p[ cle ].n;
				montant.textContent = panier.prix( p[ cle ].x ) + ( p[ cle ].x && p[ cle ].u === 'mois' ? ' par\u00a0mois' : '' );
				b.type = 'button';
				b.setAttribute( 'aria-label', 'Retirer ' + p[ cle ].n );
				b.addEventListener( 'click', function () {
					panier.laisser( cle );
					var suivant = liste.querySelector( 'button' );
					if ( suivant ) {
						suivant.focus();
					}
				} );
				li.appendChild( nom );
				li.appendChild( montant );
				li.appendChild( b );
				liste.appendChild( li );
			} );
			// Le montant en grand, le rythme en petit.
			total.textContent = '';
			var ecrire = function ( texte, fort ) {
				var e = doc.createElement( fort ? 'strong' : 'span' );
				e.textContent = texte;
				total.appendChild( e );
			};
			if ( t.une ) {
				ecrire( panier.prix( t.une ), true );
			}
			if ( t.mois ) {
				if ( t.une ) {
					ecrire( ', puis ' );
				}
				ecrire( panier.prix( t.mois ), true );
				ecrire( ' par\u00a0mois' );
			}
			if ( t.devis ) {
				ecrire( ( t.une || t.mois ? ', et ' : '' ) + ( t.devis > 1 ? t.devis + ' prestations' : 'une prestation' ) + ' sur devis' );
			}
			if ( whatsapp ) {
				var noms = cles.map( function ( cle ) {
					return p[ cle ].n;
				} );
				whatsapp.href = whatsapp.dataset.ticketWhatsapp + '?text=' + encodeURIComponent( 'Bonjour, je souhaite un devis pour : ' + noms.join( ', ' ) + '. Estimation de départ : ' + panier.phraseTotal().replace( /\u00a0/g, ' ' ) + '.' );
			}
			placer();
		}
		cases.forEach( function ( c ) {
			c.addEventListener( 'change', function () {
				if ( ! c.checked ) {
					panier.laisser( c.value );
					return;
				}
				var groupe = c.closest( '[data-exclusif]' );
				if ( groupe ) {
					// Une seule formule par abonnement.
					tous( '[data-tarif]', groupe ).forEach( function ( autre ) {
						if ( autre !== c && panier.prises()[ autre.value ] ) {
							panier.laisser( autre.value );
						}
					} );
				}
				panier.prendre( c.value, panier.lireLigne( c ) );
			} );
		} );
		ouvrir.addEventListener( 'click', function () {
			deplier( detail.hidden );
		} );
		ticket.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' && ! detail.hidden ) {
				deplier( false );
				ouvrir.focus();
			}
		} );
		ticket.querySelector( '[data-ticket-vider]' ).addEventListener( 'click', function () {
			panier.laisserTout();
			cases[ 0 ].focus( { preventScroll: true } );
		} );
		form.addEventListener( 'submit', function ( e ) {
			var cles = Object.keys( panier.prises() );
			if ( cles.length ) {
				e.preventDefault();
				var a = form.getAttribute( 'action' ).split( '#' );
				location.href = a[ 0 ] + ( a[ 0 ].indexOf( '?' ) < 0 ? '?' : '&' ) + 'tarifs=' + cles.join( ',' ) + '#estimation';
			}
		} );
		panier.suivre( montrer );
		if ( 'IntersectionObserver' in window ) {
			new IntersectionObserver( function ( e ) {
				enVue = e[ 0 ].isIntersecting;
				placer();
			} ).observe( ticket );
		}

		/* Une grille imprimée, ou enregistrée en PDF, porte sa date. */
		var imprimer = form.querySelector( '[data-imprimer]' );
		if ( imprimer && window.print ) {
			imprimer.hidden = false;
			imprimer.addEventListener( 'click', function () {
				window.print();
			} );
			addEventListener( 'beforeprint', function () {
				form.querySelector( '[data-date]' ).textContent = location.hostname + ', le ' + new Date().toLocaleDateString( 'fr-FR', { day: 'numeric', month: 'long', year: 'numeric' } );
			} );
		}

		/* La barre des rubriques suit la lecture. */
		var barre = form.querySelector( '[data-tarifs-nav] ul' );
		if ( barre && 'IntersectionObserver' in window ) {
			var guetteur = new IntersectionObserver( function ( entrees ) {
				entrees.forEach( function ( e ) {
					var a = barre.querySelector( 'a[href="#' + e.target.id + '"]' );
					if ( ! a ) {
						return;
					}
					if ( e.isIntersecting ) {
						a.setAttribute( 'aria-current', 'true' );
						barre.scrollTo( { left: a.offsetLeft - ( barre.clientWidth - a.offsetWidth ) / 2, behavior: calme.matches ? 'auto' : 'smooth' } );
					} else {
						a.removeAttribute( 'aria-current' );
					}
				} );
			}, { rootMargin: '-30% 0px -69% 0px' } );
			tous( '[data-rubrique]', form ).forEach( function ( r ) {
				guetteur.observe( r );
			} );
		}
	}

	/* ---------- Départ ---------- */
	function lancer( racine ) {
		tous( '[data-ruban]', racine ).forEach( ruban );
		tous( '[data-tarifs]', racine ).forEach( grille );
	}
	lancer( doc );
	function brancher() {
		window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $bloc ) {
			lancer( $bloc[ 0 ] );
		} );
	}
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		brancher();
	} else {
		addEventListener( 'elementor/frontend/init', brancher );
	}
} )();
