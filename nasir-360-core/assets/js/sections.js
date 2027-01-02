/**
 * Nasir 360 : comportements des sections.
 * Tout le contenu est déjà dans la page. Ce fichier ajoute le mouvement et le confort, sans bibliothèque.
 */
( function () {
	'use strict';

	var doc = document;
	var calme = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	// Économie de données ou réseau lent : les vidéos attendent un appui.
	var lien = navigator.connection || {};
	var economie = lien.saveData || /2g|3g/.test( lien.effectiveType || '' );
	var tous = function ( selecteur, racine ) {
		return Array.prototype.slice.call( ( racine || doc ).querySelectorAll( selecteur ) );
	};
	var borner = function ( v, a, b ) {
		return Math.min( b, Math.max( a, v ) );
	};

	/* Une seule fois par élément, même si Elementor recharge le bloc. */
	var neuf = function ( el, cle ) {
		if ( el[ '_n360' + cle ] ) {
			return false;
		}
		el[ '_n360' + cle ] = true;
		return true;
	};

	/* ---------- Défilement : un seul écouteur pour tout le monde ---------- */
	var suivis = [];
	var prevu = false;
	function passer() {
		prevu = false;
		for ( var i = 0; i < suivis.length; i++ ) {
			suivis[ i ]();
		}
	}
	function demander() {
		if ( ! prevu ) {
			prevu = true;
			requestAnimationFrame( passer );
		}
	}
	function suivre( fonction ) {
		if ( ! suivis.length ) {
			addEventListener( 'scroll', demander, { passive: true } );
			addEventListener( 'resize', demander );
		}
		suivis.push( fonction );
		demander();
	}

	/* ---------- Mesure d'audience : un seul envoi, sans donnée personnelle ---------- */
	function mesurer( nom, infos ) {
		infos = infos || {};
		if ( typeof window.gtag === 'function' ) {
			window.gtag( 'event', nom, infos );
		} else {
			// Sans la balise GA4, Google Tag Manager reçoit l'événement.
			( window.dataLayer = window.dataLayer || [] ).push( Object.assign( { event: nom }, infos ) );
		}
	}
	function endroit( el ) {
		if ( el.closest( '[data-raccourcis]' ) ) {
			return 'barre_mobile';
		}
		if ( el.closest( '[data-entete]' ) ) {
			return 'menu';
		}
		if ( el.closest( 'footer' ) ) {
			return 'pied_de_page';
		}
		return el.closest( '.n360-contact' ) ? 'page_contact' : 'page';
	}
	doc.addEventListener( 'click', function ( e ) {
		var a = e.target.closest ? e.target.closest( 'a[href]' ) : null;
		if ( ! a ) {
			return;
		}
		var href = a.getAttribute( 'href' );
		if ( href.indexOf( 'tel:' ) === 0 ) {
			mesurer( 'clic_telephone', { emplacement: endroit( a ) } );
		} else if ( /^https:\/\/(wa\.me|api\.whatsapp\.com)\//.test( href ) ) {
			mesurer( 'clic_whatsapp', { emplacement: endroit( a ) } );
		} else if ( href.indexOf( 'mailto:' ) === 0 ) {
			mesurer( 'clic_email', { emplacement: endroit( a ) } );
		}
	} );
	// Une demande ne compte qu'une fois, même si la page de confirmation est rechargée.
	function compterDemande( ref, infos ) {
		var cle = 'n360.demande';
		try {
			if ( ref && sessionStorage.getItem( cle ) === ref ) {
				return;
			}
			sessionStorage.setItem( cle, ref || '' );
		} catch ( e ) {} // Stockage refusé : l'événement part quand même.
		mesurer( 'demande_devis', infos );
	}

	/* ---------- Écriture des prix ---------- */
	function prix( n ) {
		return n > 0 ? String( n ).replace( /\B(?=(\d{3})+(?!\d))/g, '\u00a0' ) + '\u00a0FCFA' : 'Sur devis';
	}

	/* ---------- La sélection, gardée d'une page à l'autre : des services, et des prestations de la page Tarifs ---------- */
	var panier = ( function () {
		var CLE = 'n360.devis';
		var DUREE = 7 * 24 * 3600 * 1000;
		var suiveurs = [];
		var garde = true;
		// c : services choisis. p : prestations. a : services ajoutés par une prestation, qui partent avec elle.
		var etat = lire();

		function lire() {
			try {
				var d = JSON.parse( localStorage.getItem( CLE ) || 'null' );
				if ( d && d.c && Date.now() - d.t < DUREE ) {
					return { c: d.c, p: d.p || {}, a: d.a || {} };
				}
				localStorage.removeItem( CLE );
			} catch ( e ) {
				garde = false; // Navigation privée stricte : la sélection passera par l'adresse.
			}
			return { c: {}, p: {}, a: {} };
		}
		function noter() {
			try {
				if ( Object.keys( etat.c ).length || Object.keys( etat.p ).length ) {
					localStorage.setItem( CLE, JSON.stringify( { t: Date.now(), c: etat.c, p: etat.p, a: etat.a } ) );
				} else {
					localStorage.removeItem( CLE );
				}
			} catch ( e ) {
				garde = false;
			}
		}
		function diffuser() {
			suiveurs.forEach( function ( f ) {
				f();
			} );
		}
		function change() {
			noter();
			diffuser();
		}
		function relire() {
			etat = lire();
			diffuser();
		}
		// Un service amené par une prestation s'en va avec elle, sauf si une autre en a besoin.
		function delier( services ) {
			Object.keys( services || {} ).forEach( function ( s ) {
				var utile = Object.keys( etat.p ).some( function ( cle ) {
					return etat.p[ cle ].s && etat.p[ cle ].s[ s ];
				} );
				if ( etat.a[ s ] && ! utile ) {
					delete etat.a[ s ];
					delete etat.c[ s ];
				}
			} );
		}
		addEventListener( 'storage', function ( e ) {
			if ( e.key === CLE ) {
				relire();
			}
		} );
		addEventListener( 'pageshow', function ( e ) {
			if ( e.persisted ) {
				relire(); // Retour arrière du navigateur.
			}
		} );
		return {
			noms: function () {
				return etat.c;
			},
			liste: function () {
				return Object.keys( etat.c );
			},
			a: function ( cle ) {
				return !! etat.c[ cle ];
			},
			mettre: function ( cle, nom ) {
				if ( cle && ! etat.c[ cle ] ) {
					etat.c[ cle ] = nom || cle;
					change();
				}
			},
			retirer: function ( cle ) {
				if ( etat.c[ cle ] ) {
					delete etat.c[ cle ];
					delete etat.a[ cle ];
					change();
				}
			},
			vider: function () {
				etat.c = {};
				etat.a = {};
				change();
			},
			/* Prestations : { n : nom, x : prix, u : unité, s : services } */
			prises: function () {
				return etat.p;
			},
			prendre: function ( cle, infos ) {
				var neuve = ! etat.p[ cle ];
				etat.p[ cle ] = infos;
				Object.keys( neuve ? infos.s || {} : {} ).forEach( function ( s ) {
					if ( ! etat.c[ s ] ) {
						etat.c[ s ] = infos.s[ s ];
						etat.a[ s ] = 1;
					}
				} );
				change();
			},
			laisser: function ( cle ) {
				if ( etat.p[ cle ] ) {
					var s = etat.p[ cle ].s;
					delete etat.p[ cle ];
					delier( s );
					change();
				}
			},
			laisserTout: function () {
				var p = etat.p;
				etat.p = {};
				Object.keys( p ).forEach( function ( cle ) {
					delier( p[ cle ].s );
				} );
				change();
			},
			oublier: function () {
				etat = { c: {}, p: {}, a: {} };
				change();
			},
			totaux: function () {
				var t = { une: 0, mois: 0, devis: 0 };
				Object.keys( etat.p ).forEach( function ( cle ) {
					var l = etat.p[ cle ];
					if ( ! l.x ) {
						t.devis++;
					} else {
						t[ l.u === 'mois' ? 'mois' : 'une' ] += l.x;
					}
				} );
				return t;
			},
			// Même phrase que sur le serveur : N360_Tarifs::phrase().
			phraseTotal: function () {
				var t = this.totaux();
				var p = [];
				if ( t.une ) {
					p.push( prix( t.une ) );
				}
				if ( t.mois ) {
					p.push( ( p.length ? 'puis ' : '' ) + prix( t.mois ) + ' par\u00a0mois' );
				}
				var texte = p.join( ', ' );
				if ( t.devis ) {
					texte += ( texte ? ', et ' : '' ) + ( t.devis > 1 ? t.devis + ' prestations' : 'une prestation' ) + ' sur devis';
				}
				return texte;
			},
			// Mêmes lignes que sur le serveur : N360_Tarifs::bas_de_facture().
			basDeFacture: function () {
				var t = this.totaux();
				var l = [];
				if ( t.une ) {
					l.push( [ 'Total de départ', prix( t.une ) ] );
				}
				if ( t.mois ) {
					l.push( [ t.une ? 'Puis chaque mois' : 'Total par mois', prix( t.mois ) ] );
				}
				if ( t.devis ) {
					l.push( [ 'À chiffrer', t.devis + ( t.devis > 1 ? ' prestations' : ' prestation' ) ] );
				}
				return l;
			},
			suivre: function ( f ) {
				suiveurs.push( f );
				f();
			},
			garde: function () {
				return garde;
			},
			phrase: function () {
				var n = Object.keys( etat.c ).length;
				return ! n ? 'Aucun service sélectionné' : n + ( n > 1 ? ' services sélectionnés' : ' service sélectionné' );
			},
			// Pour la pastille du lien « Devis » : les prestations, et les services choisis en plus.
			nombre: function () {
				return Object.keys( etat.p ).length + Object.keys( etat.c ).filter( function ( s ) {
					return ! etat.a[ s ];
				} ).length;
			},
			annonce: function () {
				var n = Object.keys( etat.p ).length;
				return n ? n + ( n > 1 ? ' prestations dans votre estimation' : ' prestation dans votre estimation' ) : this.phrase();
			},
			adresse: function ( base ) {
				var q = [];
				if ( this.liste().length ) {
					q.push( 'poles=' + this.liste().join( ',' ) );
				}
				if ( Object.keys( etat.p ).length ) {
					q.push( 'tarifs=' + Object.keys( etat.p ).join( ',' ) );
				}
				return q.length ? base + ( base.indexOf( '?' ) < 0 ? '?' : '&' ) + q.join( '&' ) : base;
			}
		};
	} )();
	panier.prix = prix;
	// Une prestation retirée de la grille disparaît, un prix changé se met à jour.
	panier.actualiser = function ( el ) {
		var grille;
		try {
			grille = JSON.parse( el.dataset.prix );
		} catch ( e ) {
			return;
		}
		var p = panier.prises();
		Object.keys( p ).forEach( function ( cle ) {
			if ( ! ( cle in grille ) ) {
				panier.laisser( cle );
			} else if ( p[ cle ].x !== grille[ cle ] ) {
				p[ cle ].x = grille[ cle ];
				panier.prendre( cle, p[ cle ] );
			}
		} );
	};
	panier.lireLigne = function ( el ) {
		var s = {};
		try {
			s = JSON.parse( el.dataset.services || '{}' );
		} catch ( e ) {} // Attribut modifié par une extension : la prestation reste, sans service lié.
		return { n: el.dataset.nom, x: parseInt( el.dataset.prix, 10 ) || 0, u: el.dataset.unite, s: s };
	};
	window.n360Panier = panier;

	// Menu, barre du téléphone, pied de page : le lien « Devis » annonce la sélection et la transmet.
	function liensDevis() {
		tous( '[data-devis-suivi]' ).forEach( function ( a ) {
			if ( ! neuf( a, 'devis' ) ) {
				return;
			}
			var texte = a.textContent.trim();
			var base = a.getAttribute( 'href' );
			panier.suivre( function () {
				var n = panier.nombre();
				a.textContent = texte;
				if ( n ) {
					var b = doc.createElement( 'span' );
					b.className = 'n360-pastille';
					b.setAttribute( 'aria-hidden', 'true' );
					b.textContent = n;
					a.appendChild( b );
					var dit = doc.createElement( 'span' );
					dit.className = 'screen-reader-text';
					dit.textContent = ', ' + panier.annonce();
					a.appendChild( dit );
				}
				a.setAttribute( 'href', panier.garde() ? base : panier.adresse( base ) );
			} );
		} );
	}

	/* ---------- Boucles muettes : chargées et lues seulement à l'écran ---------- */
	function lire( video ) {
		if ( video.dataset.src && ! video.src ) {
			video.src = video.dataset.src;
		}
		video.muted = true;
		var p = video.play();
		if ( p && p.catch ) {
			p.catch( function () {} );
		}
	}
	var guetteur = 'IntersectionObserver' in window ? new IntersectionObserver( function ( entrees ) {
		entrees.forEach( function ( e ) {
			if ( e.isIntersecting && ! e.target.dataset.arret ) {
				lire( e.target );
			} else if ( ! e.isIntersecting ) {
				e.target.pause();
			}
		} );
	}, { rootMargin: '120px' } ) : null;

	function boucles( racine ) {
		if ( ! guetteur || calme.matches || economie ) {
			return;
		}
		tous( 'video[data-boucle]', racine ).forEach( function ( v ) {
			if ( ! neuf( v, 'boucle' ) ) {
				return;
			}
			var carte = v.closest( '.n360-film__vue' );
			if ( ! carte || carte.closest( '.n360-films--une' ) ) {
				guetteur.observe( v );
				return;
			}
			// Dans une liste de films, l'extrait part au survol ou au clavier.
			var partir = function () {
				lire( v );
				v.addEventListener( 'playing', function () {
					v.classList.add( 'est-lue' );
				}, { once: true } );
			};
			carte.addEventListener( 'pointerenter', partir );
			carte.addEventListener( 'focus', partir );
			carte.addEventListener( 'pointerleave', function () {
				v.pause();
			} );
			carte.addEventListener( 'blur', function () {
				v.pause();
			} );
		} );
	}

	/* ---------- Accueil : on entre dans le film par le ruban du logo ---------- */
	var F = { x: 443.6, y: 307.5 }; // Point du ruban vers lequel on avance.

	function trace( x, y, s ) {
		var X = function ( u ) {
			return ( x + u * s ).toFixed( 1 );
		};
		var Y = function ( u ) {
			return ( y + u * s ).toFixed( 1 );
		};
		var a = function ( r, grand, sens, px, py ) {
			return 'A' + ( r * s ).toFixed( 1 ) + ' ' + ( r * s ).toFixed( 1 ) + ' 0 ' + grand + ' ' + sens + ' ' + X( px ) + ' ' + Y( py );
		};
		return 'M' + X( 0 ) + ' ' + Y( 258.1 ) + a( 258.1, 0, 1, 516.2, 258.1 ) + 'V' + Y( 358.9 ) + a( 178, 0, 0, 836, 466.1 ) + a( 90, 0, 1, 936.2, 434.9 ) +
			'L' + X( 1000 ) + ' ' + Y( 457.7 ) + 'C' + X( 985 ) + ' ' + Y( 494 ) + ' ' + X( 966 ) + ' ' + Y( 531 ) + ' ' + X( 945.2 ) + ' ' + Y( 560 ) +
			a( 324.8, 0, 1, 369.2, 356.5 ) + 'L' + X( 371 ) + ' ' + Y( 333 ) + 'V' + Y( 258.5 ) + a( 112.9, 0, 0, 145.2, 258.5 ) + 'V' + Y( 597.1 ) + a( 72.6, 0, 1, 0, 597.1 ) + 'Z';
	}

	function hero( section ) {
		if ( ! neuf( section, 'hero' ) ) {
			return;
		}
		var film = section.querySelector( '[data-hero-film]' );
		if ( ! film ) {
			return;
		}
		var video = film.querySelector( 'video' );
		var pause = film.querySelector( '[data-pause]' );
		var son = film.querySelector( '[data-son]' );
		var texte = film.querySelector( '[data-soustitre]' );
		var glyphe = section.querySelector( '[data-nc]' );
		var scene = section.querySelector( '.n360-hero__scene' );
		var aLEcran = false;
		// Sur téléphone, le film attend le premier mouvement : une visite éclair ne le télécharge pas.
		var attend = window.matchMedia( '(max-width: 899px)' ).matches;
		// Il y joue dans sa version légère. Sans elle, un film lourd attend un appui.
		var leger = attend || economie ? video.dataset.leger : '';
		var enCours = '';
		var arrete = calme.matches || economie || ( attend && ! leger && 'lourd' in video.dataset );

		function etat() {
			if ( pause ) {
				pause.setAttribute( 'aria-pressed', arrete ? 'true' : 'false' );
				pause.querySelector( '[data-pause-texte]' ).textContent = arrete ? 'Lancer le film' : 'Mettre en pause';
			}
			if ( son ) {
				son.setAttribute( 'aria-pressed', video.muted ? 'false' : 'true' );
				son.querySelector( '[data-son-texte]' ).textContent = video.muted ? 'Activer le son' : 'Couper le son';
			}
		}
		function jouer() {
			var muet = video.muted;
			// Avec le son, c'est toujours le film complet.
			if ( ! enCours || ( ! muet && enCours !== video.dataset.src ) ) {
				enCours = muet && leger ? leger : video.dataset.src;
				video.src = enCours;
			}
			video.muted = muet;
			var p = video.play();
			if ( p && p.catch ) {
				p.catch( function () {
					// Le navigateur refuse la lecture sonore : on continue sans le son.
					if ( ! video.muted ) {
						video.muted = true;
						video.play().catch( function () {} );
						etat();
					}
				} );
			}
		}
		video.muted = true;
		if ( pause ) {
			pause.hidden = false;
			pause.addEventListener( 'click', function () {
				arrete = attend && video.paused ? false : ! arrete;
				attend = false;
				if ( arrete ) {
					video.pause();
				} else {
					jouer();
				}
				etat();
			} );
		}
		if ( son ) {
			son.hidden = false;
			son.addEventListener( 'click', function () {
				video.muted = ! video.muted;
				if ( ! video.muted ) {
					// Avec le son, l'histoire reprend au début et s'arrête à la fin.
					try {
						video.currentTime = 0;
					} catch ( e ) {} // Film pas encore chargé : il part déjà du début.
					arrete = false;
					jouer();
				}
				video.loop = video.muted;
				etat();
			} );
			video.addEventListener( 'ended', function () {
				video.muted = true;
				video.loop = true;
				if ( aLEcran && ! arrete ) {
					jouer();
				}
				etat();
			} );
		}
		// Sans le son, les paroles s'écrivent sur l'image.
		var piste = video.textTracks && video.textTracks[ 0 ];
		if ( texte && piste ) {
			piste.mode = 'hidden';
			piste.addEventListener( 'cuechange', function () {
				var c = piste.activeCues && piste.activeCues[ 0 ];
				texte.textContent = c ? c.text : '';
			} );
		}
		// Dans le ruban, le texte du carton de fin serait coupé : le film repart avant lui.
		var carton = parseFloat( film.dataset.carton ) || 0;
		if ( carton ) {
			video.addEventListener( 'timeupdate', function () {
				if ( video.muted && video.currentTime >= carton && section.classList.contains( 'est-prete' ) && ! section.classList.contains( 'est-ouverte' ) ) {
					video.currentTime = 0;
				}
			} );
		}
		etat();
		if ( guetteur ) {
			new IntersectionObserver( function ( e ) {
				aLEcran = e[ 0 ].isIntersecting;
				if ( aLEcran && ! arrete && ! attend ) {
					jouer();
				} else {
					video.pause();
				}
			}, { threshold: 0.05 } ).observe( film );
		}
		if ( attend ) {
			addEventListener( 'scroll', function () {
				attend = false;
				if ( aLEcran && ! arrete ) {
					jouer();
				}
			}, { passive: true, once: true } );
		}

		// En portrait, l'enseigne est basse : le film se place simplement dessous.
		var large = window.matchMedia( '(min-width: 900px) and (min-aspect-ratio: 5/4)' );
		var possible = window.CSS && CSS.supports && CSS.supports( 'clip-path', 'path("M0 0H1V1Z")' );
		if ( ! section.classList.contains( 'n360-hero--zoom' ) || ! glyphe || ! possible || calme.matches ) {
			return;
		}
		var pointe = section.querySelector( '.n360-ens__pointe' );
		var repos = null;

		function mesurer() {
			section.classList.toggle( 'est-prete', large.matches );
			if ( ! large.matches ) {
				film.style.clipPath = '';
				video.style.transform = '';
				repos = null;
				return;
			}
			var s = scene.getBoundingClientRect();
			var g = glyphe.getBoundingClientRect();
			repos = { x: g.left - s.left, y: g.top - s.top, s: g.width / 1000, l: s.width, h: s.height };
			// À la fin, le ruban est plus large que l'écran : le film occupe toute la vue.
			repos.fin = Math.max( repos.l / 145.2, repos.h / 105 ) * 1.04;
		}
		function dessiner() {
			if ( ! repos ) {
				return;
			}
			var r = section.getBoundingClientRect();
			var p = borner( -r.top / Math.max( 1, r.height - repos.h ) / 0.86, 0, 1 );
			var t = p * p * ( 3 - 2 * p );
			var s = repos.s * Math.pow( repos.fin / repos.s, t );
			var fx = repos.x + F.x * repos.s;
			var fy = repos.y + F.y * repos.s;
			fx += ( repos.l / 2 - fx ) * t;
			fy += ( repos.h / 2 - fy ) * t;
			var x = fx - F.x * s;
			var y = fy - F.y * s;
			film.style.clipPath = p >= 1 ? 'none' : 'path("' + trace( x, y, s ) + '")';

			// Le film a d'abord la taille du ruban, puis grandit avec lui jusqu'à remplir l'écran.
			var v0 = Math.max( 1000 * repos.s / repos.l, 681.3 * repos.s / repos.h ) * 1.06;
			var v = Math.min( 1, v0 * s / repos.s );
			var q = v0 >= 1 ? 1 : ( v - v0 ) / ( 1 - v0 );
			var cx = repos.x + 500 * repos.s;
			var cy = repos.y + 340.6 * repos.s;
			cx += ( repos.l / 2 - cx ) * q;
			cy += ( repos.h / 2 - cy ) * q;
			video.style.transform = 'translate(' + ( cx - repos.l / 2 ).toFixed( 1 ) + 'px,' + ( cy - repos.h / 2 ).toFixed( 1 ) + 'px) scale(' + v.toFixed( 4 ) + ')';
			if ( pointe ) {
				pointe.style.opacity = borner( 1 - p * 5, 0, 1 );
			}
			section.classList.toggle( 'est-ouverte', p > 0.93 );
		}
		mesurer();
		addEventListener( 'resize', function () {
			mesurer();
			dessiner();
		} );
		if ( doc.fonts && doc.fonts.ready ) {
			doc.fonts.ready.then( function () {
				mesurer();
				dessiner();
			} );
		}
		suivre( dessiner );
	}

	/* ---------- Le tour complet : on compose sa demande ---------- */
	function tour( section ) {
		if ( ! neuf( section, 'tour' ) ) {
			return;
		}
		var part = parseFloat( section.dataset.part ) || 60;
		var degres = section.querySelector( '[data-degres]' );
		var consigne = section.querySelector( '[data-consigne]' );
		var devis = section.querySelector( '[data-devis]' );
		var compte = section.querySelector( '[data-compte]' );
		var liste = section.querySelector( '[data-choisis]' );
		var vider = section.querySelector( '[data-vider]' );
		var poles = tous( '.n360-pole', section );
		var parts = tous( '.n360-part', section );
		var consigneInitiale = consigne ? consigne.textContent : '';
		var texteDevis = devis ? devis.textContent : '';
		var base = devis ? devis.getAttribute( 'href' ) : '';
		var affiche = 360;
		var vise = 360;

		function compter() {
			if ( affiche === vise ) {
				return;
			}
			var pas = ( vise - affiche ) * 0.22;
			affiche = Math.abs( vise - affiche ) < 1 ? vise : affiche + ( Math.abs( pas ) < 1 ? Math.sign( pas ) : pas );
			degres.textContent = Math.round( affiche ) + '°';
			requestAnimationFrame( compter );
		}
		function nomDe( cle ) {
			var p = section.querySelector( '.n360-pole[data-pole="' + cle + '"]' );
			return p ? p.dataset.nom : panier.noms()[ cle ];
		}
		function etiquettes( cles ) {
			liste.textContent = '';
			cles.forEach( function ( cle ) {
				var li = doc.createElement( 'li' );
				var b = doc.createElement( 'button' );
				b.type = 'button';
				b.dataset.retirer = cle;
				b.textContent = nomDe( cle );
				b.setAttribute( 'aria-label', 'Retirer ' + nomDe( cle ) );
				li.appendChild( b );
				liste.appendChild( li );
			} );
		}
		function montrer() {
			var cles = panier.liste();
			var ici = poles.filter( function ( p ) {
				return panier.a( p.dataset.pole );
			} ).length;
			parts.forEach( function ( g ) {
				var oui = panier.a( g.dataset.partDe );
				g.classList.toggle( 'est-choisie', oui );
				g.setAttribute( 'aria-checked', oui ? 'true' : 'false' );
			} );
			poles.forEach( function ( p ) {
				var b = p.querySelector( '[data-choix]' );
				var oui = panier.a( p.dataset.pole );
				p.classList.toggle( 'est-choisi', oui );
				b.setAttribute( 'aria-pressed', oui ? 'true' : 'false' );
				b.querySelector( '[data-choix-texte]' ).textContent = oui ? 'Sélectionné' : 'Ajouter à mon devis';
			} );
			vise = ici ? Math.round( ici * part ) : 360;
			if ( calme.matches ) {
				affiche = vise;
				degres.textContent = vise + '°';
			} else {
				compter();
			}
			consigne.textContent = ! ici ? consigneInitiale : ( ici === poles.length ? 'Tour complet' : ici + ( ici > 1 ? ' pôles choisis' : ' pôle choisi' ) );
			compte.textContent = panier.phrase();
			etiquettes( cles );
			vider.hidden = ! cles.length;
			if ( devis && base ) {
				devis.textContent = ! cles.length ? texteDevis : texteDevis + ( cles.length === 1 ? ' pour ce service' : ' pour ces ' + cles.length + ' services' );
				devis.setAttribute( 'href', cles.length && ! panier.garde() ? base + ( base.indexOf( '?' ) < 0 ? '?' : '&' ) + 'poles=' + cles.join( ',' ) : base );
			}
		}
		function basculer( cle ) {
			if ( panier.a( cle ) ) {
				panier.retirer( cle );
			} else {
				panier.mettre( cle, nomDe( cle ) );
			}
		}
		poles.forEach( function ( p ) {
			var b = p.querySelector( '[data-choix]' );
			b.hidden = false;
			b.addEventListener( 'click', function () {
				basculer( p.dataset.pole );
			} );
		} );
		parts.forEach( function ( g ) {
			g.addEventListener( 'click', function () {
				basculer( g.dataset.partDe );
			} );
			g.addEventListener( 'keydown', function ( e ) {
				if ( e.key === ' ' || e.key === 'Enter' ) {
					e.preventDefault();
					basculer( g.dataset.partDe );
				}
			} );
		} );
		liste.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[data-retirer]' );
			if ( b ) {
				panier.retirer( b.dataset.retirer );
				( liste.querySelector( 'button' ) || devis ).focus( { preventScroll: true } );
			}
		} );
		vider.addEventListener( 'click', function () {
			panier.vider();
			devis.focus( { preventScroll: true } );
		} );
		panier.suivre( montrer );
		if ( 'IntersectionObserver' in window ) {
			var o = new IntersectionObserver( function ( entrees ) {
				entrees.forEach( function ( e ) {
					var g = section.querySelector( '.n360-part[data-part-de="' + e.target.dataset.pole + '"]' );
					if ( g ) {
						g.classList.toggle( 'est-vue', e.isIntersecting );
					}
				} );
			}, { rootMargin: '-50% 0px -49.9% 0px' } );
			poles.forEach( function ( p ) {
				o.observe( p );
			} );
		}
	}

	/* ---------- La route se dessine en avançant ---------- */
	function methode( section ) {
		if ( ! neuf( section, 'methode' ) || calme.matches ) {
			return;
		}
		var route = section.querySelector( '.n360-methode__route' );
		suivre( function () {
			var r = route.getBoundingClientRect();
			var h = window.innerHeight;
			var p = borner( ( h * 0.86 - r.top ) / ( r.height + h * 0.22 ), 0, 1 );
			route.style.setProperty( '--p', p.toFixed( 3 ) );
		} );
	}

	/* ---------- Filtre des réalisations ---------- */
	function filtre( section ) {
		var barre = section.querySelector( '.n360-filtres' );
		if ( ! barre || ! neuf( section, 'filtre' ) ) {
			return;
		}
		var mur = section.querySelector( '.n360-mur' );
		barre.hidden = false;
		barre.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( 'button' );
			if ( ! b ) {
				return;
			}
			tous( 'button', barre ).forEach( function ( x ) {
				x.setAttribute( 'aria-pressed', x === b ? 'true' : 'false' );
			} );
			mur.classList.toggle( 'est-filtre', !! b.dataset.secteur );
			tous( '.n360-tuile', mur ).forEach( function ( t ) {
				t.hidden = !! b.dataset.secteur && '*' !== t.dataset.secteurs && ( ' ' + t.dataset.secteurs + ' ' ).indexOf( ' ' + b.dataset.secteur + ' ' ) < 0;
			} );
		} );
	}

	/* ---------- Visionneuse de films ---------- */
	var boite = null;
	var retour = null;
	function visionneuse( lien ) {
		retour = lien;
		if ( ! boite ) {
			boite = doc.createElement( 'dialog' );
			boite.className = 'n360-visionneuse';
			boite.innerHTML = '<div class="n360-visionneuse__scene"><div class="n360-visionneuse__tete"><p></p><button type="button" class="n360-visionneuse__fermer">Fermer</button></div><div class="n360-visionneuse__film"></div></div>';
			doc.body.appendChild( boite );
			boite.querySelector( 'button' ).addEventListener( 'click', function () {
				boite.close();
			} );
			boite.addEventListener( 'close', function () {
				boite.querySelector( '.n360-visionneuse__film' ).textContent = '';
				doc.documentElement.style.overflow = '';
				if ( retour ) {
					retour.focus( { preventScroll: true } );
				}
			} );
			boite.addEventListener( 'click', function ( e ) {
				if ( e.target.classList.contains( 'n360-visionneuse__film' ) ) {
					boite.close();
				}
			} );
		}
		var d = lien.dataset;
		var place = boite.querySelector( '.n360-visionneuse__film' );
		var film;
		if ( d.youtube ) {
			film = doc.createElement( 'iframe' );
			film.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( d.youtube ) + '?autoplay=1&rel=0';
			film.allow = 'autoplay; encrypted-media; fullscreen';
			film.title = d.titre;
		} else {
			film = doc.createElement( 'video' );
			// Sur un écran large, la version horizontale quand elle existe.
			film.src = d.large && innerWidth > innerHeight ? d.large : d.video;
			film.controls = true;
			film.playsInline = true;
			if ( d.textes ) {
				var piste = doc.createElement( 'track' );
				piste.kind = 'subtitles';
				piste.srclang = 'fr';
				piste.label = 'Français';
				piste.src = d.textes;
				film.appendChild( piste );
			}
			if ( d.affiche ) {
				film.poster = d.affiche;
			}
		}
		place.textContent = '';
		place.appendChild( film );
		boite.setAttribute( 'aria-label', 'Film : ' + d.titre );
		boite.querySelector( '.n360-visionneuse__tete p' ).textContent = d.titre;
		doc.documentElement.style.overflow = 'hidden';
		boite.showModal();
		// Le film de l'accueil se tait pendant la lecture dans la visionneuse.
		tous( '[data-hero-film] video' ).forEach( function ( v ) {
			v.pause();
		} );
		if ( film.play ) {
			var p = film.play();
			if ( p && p.catch ) {
				p.catch( function () {} );
			}
		}
	}
	doc.addEventListener( 'click', function ( e ) {
		var lien = e.target.closest ? e.target.closest( '[data-film]' ) : null;
		if ( ! lien || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || ! window.HTMLDialogElement ) {
			return;
		}
		if ( doc.body.classList.contains( 'elementor-editor-active' ) || ! ( lien.dataset.video || lien.dataset.youtube ) ) {
			return;
		}
		e.preventDefault();
		visionneuse( lien );
	} );

	/* ---------- Formulaire de devis ---------- */
	function formulaire( form ) {
		if ( ! neuf( form, 'form' ) || ! window.fetch || ! window.FormData ) {
			return;
		}
		var message = form.querySelector( '[data-message]' );
		var bouton = form.querySelector( 'button[type="submit"]' );
		var cases = tous( '[name="poles[]"]', form );
		var compte = form.querySelector( '[data-compte]' );
		var vider = form.querySelector( '[data-vider]' );
		var adresse = new URLSearchParams( location.search );
		var nomCase = function ( c ) {
			return c.parentNode.textContent.trim();
		};

		// Services venus d'un lien, puis ceux choisis plus tôt sur le site.
		( adresse.get( 'poles' ) || '' ).replace( 'nasir-resto', 'terangascan' ).split( ',' ).forEach( function ( cle ) {
			cases.forEach( function ( c ) {
				if ( cle && c.value === cle ) {
					panier.mettre( cle, nomCase( c ) );
				}
			} );
		} );
		[ 'motif', 'origine' ].forEach( function ( nom ) {
			var v = adresse.get( nom === 'origine' ? 'de' : nom );
			var champ = form.elements[ nom ];
			if ( v && champ && ( champ.tagName !== 'SELECT' || champ.querySelector( 'option[value="' + v.replace( /[^a-z]/g, '' ) + '"]' ) ) ) {
				champ.value = v;
			}
		} );
		panier.suivre( function () {
			cases.forEach( function ( c ) {
				c.checked = panier.a( c.value );
			} );
			compte.textContent = panier.phrase();
			vider.hidden = ! panier.liste().length;
		} );
		cases.forEach( function ( c ) {
			c.addEventListener( 'change', function () {
				if ( c.checked ) {
					panier.mettre( c.value, nomCase( c ) );
				} else {
					panier.retirer( c.value );
				}
			} );
		} );
		vider.addEventListener( 'click', function () {
			panier.vider();
			cases[ 0 ].focus();
		} );

		// L'estimation composée sur la page Tarifs, ou reçue dans un lien.
		var estimation = form.querySelector( '[data-estimation]' );
		if ( estimation ) {
			var lignes = estimation.querySelector( '[data-estimation-lignes]' );
			panier.actualiser( estimation );
			tous( '[data-tarif]', lignes ).forEach( function ( li ) {
				panier.prendre( li.dataset.tarif, panier.lireLigne( li ) );
			} );
			if ( panier.garde() && ( adresse.has( 'tarifs' ) || adresse.has( 'tarifs[]' ) ) ) {
				// La sélection est gardée : recharger la page ne ramènera pas une prestation retirée.
				adresse.delete( 'tarifs' );
				adresse.delete( 'tarifs[]' );
				history.replaceState( null, '', location.pathname + ( adresse.toString() ? '?' + adresse : '' ) + location.hash );
			}
			panier.suivre( function () {
				var p = panier.prises();
				var cles = Object.keys( p );
				estimation.hidden = ! cles.length;
				form.elements.tarifs.value = cles.join( ',' );
				lignes.textContent = '';
				cles.forEach( function ( cle ) {
					var li = doc.createElement( 'li' );
					var nom = doc.createElement( 'span' );
					var montant = doc.createElement( 'strong' );
					var b = doc.createElement( 'button' );
					nom.textContent = p[ cle ].n;
					montant.textContent = prix( p[ cle ].x ) + ( p[ cle ].x && p[ cle ].u === 'mois' ? ' par\u00a0mois' : '' );
					b.type = 'button';
					b.setAttribute( 'aria-label', 'Retirer ' + p[ cle ].n );
					b.addEventListener( 'click', function () {
						panier.laisser( cle );
						( lignes.querySelector( 'button' ) || cases[ 0 ] ).focus();
					} );
					li.appendChild( nom );
					li.appendChild( montant );
					li.appendChild( b );
					lignes.appendChild( li );
				} );
				var total = estimation.querySelector( '[data-estimation-total]' );
				total.textContent = '';
				panier.basDeFacture().forEach( function ( l ) {
					var ligne = doc.createElement( 'div' );
					[ 'dt', 'dd' ].forEach( function ( balise, i ) {
						var e = doc.createElement( balise );
						e.textContent = l[ i ];
						ligne.appendChild( e );
					} );
					total.appendChild( ligne );
				} );
			} );
		}

		function erreurs( liste ) {
			var premier = null;
			tous( '[data-erreur]', form ).forEach( function ( e ) {
				var nom = e.dataset.erreur;
				var champ = form.querySelector( '[name="' + nom + '"]' );
				e.textContent = liste[ nom ] || '';
				if ( champ ) {
					if ( liste[ nom ] ) {
						champ.setAttribute( 'aria-invalid', 'true' );
						premier = premier || champ;
					} else {
						champ.removeAttribute( 'aria-invalid' );
					}
				}
			} );
			if ( premier ) {
				premier.focus();
			}
		}
		function verifier() {
			var l = {};
			var v = function ( n ) {
				return form.elements[ n ].value.trim();
			};
			if ( ! v( 'nom' ) ) {
				l.nom = 'Indiquez votre nom et votre prénom.';
			}
			if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test( v( 'email' ) ) ) {
				l.email = 'Indiquez une adresse e-mail valide, par exemple nom@entreprise.sn.';
			}
			if ( v( 'message' ).length < 10 ) {
				l.message = 'Décrivez votre projet en une phrase au moins.';
			}
			if ( ! form.elements.accord.checked ) {
				l.accord = 'Cochez cette case pour que nous puissions traiter votre demande.';
			}
			return l;
		}
		function dire( ok, texte ) {
			message.className = 'n360-form__message ' + ( ok ? 'est-ok' : 'est-souci' );
			message.textContent = texte;
		}
		// Une erreur corrigée disparaît sans attendre le prochain envoi.
		form.addEventListener( 'input', function ( e ) {
			if ( e.target.getAttribute( 'aria-invalid' ) ) {
				e.target.removeAttribute( 'aria-invalid' );
				form.querySelector( '[data-erreur="' + e.target.name + '"]' ).textContent = '';
			}
		} );
		function envoyer( encore ) {
			return fetch( form.getAttribute( 'action' ), { method: 'POST', body: new FormData( form ), headers: { Accept: 'application/json' }, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					if ( ! r.jeton || encore ) {
						return r;
					}
					// La page vient d'un cache trop ancien : le serveur donne un jeton neuf, et la demande repart seule.
					form.elements.jeton.value = r.jeton;
					return new Promise( function ( suite ) {
						setTimeout( suite, 3500 );
					} ).then( function () {
						return envoyer( true );
					} );
				} );
		}
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var l = verifier();
			erreurs( l );
			if ( Object.keys( l ).length ) {
				dire( false, 'Il manque une information. Vérifiez les champs signalés.' );
				return;
			}
			var infos = { services: panier.liste().join( ',' ) || 'non_precise', motif: form.elements.motif.value };
			var t = panier.totaux();
			if ( t.une + t.mois ) {
				infos.value = t.une + t.mois;
				infos.currency = 'XOF';
				infos.prestations = Object.keys( panier.prises() ).join( ',' );
			}
			bouton.disabled = true;
			bouton.setAttribute( 'aria-busy', 'true' );
			envoyer()
				.then( function ( r ) {
					erreurs( r.erreurs || {} );
					dire( r.ok, r.message );
					if ( r.ok ) {
						form.reset();
						panier.oublier();
						message.focus( { preventScroll: true } );
						message.scrollIntoView( { block: 'center', behavior: calme.matches ? 'auto' : 'smooth' } );
						compterDemande( r.ref, infos );
					}
				} )
				.catch( function () {
					dire( false, 'La connexion a été coupée. Vérifiez votre réseau, puis renvoyez votre demande.' );
				} )
				.then( function () {
					bouton.disabled = false;
					bouton.removeAttribute( 'aria-busy' );
				} );
		} );
	}

	// Retour d'un envoi fait sans JavaScript, ou depuis une page mise en cache.
	( function () {
		var ref = new URLSearchParams( location.search ).get( 'envoye' );
		if ( ref ) {
			compterDemande( ref, { services: 'non_precise' } );
			panier.oublier();
			history.replaceState( null, '', location.pathname + '#devis' );
		}
	} )();

	/* ---------- Simulateur : le ticket avance, le téléphone du client suit ---------- */
	function comptoir( section ) {
		if ( ! neuf( section, 'comptoir' ) ) {
			return;
		}
		var etapes;
		try {
			etapes = JSON.parse( section.dataset.comptoir );
		} catch ( e ) {
			return;
		}
		var bouton = section.querySelector( '[data-ticket-bouton]' );
		var client = section.querySelector( '.n360-comptoir__client' );
		var mots = tous( '.n360-comptoir__mots .n360-ens__f', section );
		var barres = tous( '.n360-comptoir__etapes li', section );
		var touche = false;
		function aller( n ) {
			var e = etapes[ n ];
			var avant = section.dataset.etape;
			section.dataset.pas = n;
			section.dataset.etape = e.e;
			section.dataset.suite = e.s;
			section.querySelector( '[data-ticket-etat]' ).textContent = e.t;
			section.querySelector( '[data-ticket-regle]' ).textContent = n > 3 ? 'Payée' : 'À payer';
			section.querySelector( '[data-client-mot]' ).textContent = mots[ n ].textContent + '.';
			section.querySelector( '[data-client-phrase]' ).textContent = e.p;
			bouton.textContent = e.b;
			barres.forEach( function ( li, i ) {
				li.className = i === Math.min( n, 3 ) ? 'est-ici' : ( i < n ? 'est-faite' : '' );
			} );
			if ( avant !== e.e ) {
				client.style.setProperty( '--avant', 'var(--' + avant + ')' );
				client.classList.remove( 'est-en-route' );
				void client.offsetWidth; // Relance l'animation.
				client.classList.add( 'est-en-route' );
			}
		}
		bouton.hidden = false;
		bouton.addEventListener( 'click', function () {
			touche = true;
			aller( ( Number( section.dataset.pas ) + 1 ) % etapes.length );
		} );
		// La première étape avance seule, une fois : elle montre le lien entre les deux écrans.
		if ( 'IntersectionObserver' in window && ! calme.matches && ! doc.body.classList.contains( 'elementor-editor-active' ) ) {
			var vu = new IntersectionObserver( function ( entrees ) {
				if ( entrees[ 0 ].isIntersecting ) {
					vu.disconnect();
					setTimeout( function () {
						if ( ! touche ) {
							aller( 1 );
						}
					}, 1400 );
				}
			}, { threshold: 0.6 } );
			vu.observe( client );
		}
	}

	/* ---------- Départ ---------- */
	function lancer( racine ) {
		racine = racine || doc;
		var avec = function ( selecteur, fonction ) {
			if ( racine.matches && racine.matches( selecteur ) ) {
				fonction( racine );
			}
			tous( selecteur, racine ).forEach( fonction );
		};
		avec( '[data-hero]', hero );
		avec( '[data-tour]', tour );
		avec( '[data-methode]', methode );
		avec( '[data-filtre]', filtre );
		avec( '[data-comptoir]', comptoir );
		avec( '[data-devis-form]', formulaire );
		liensDevis();
		boucles( racine );
	}
	if ( doc.readyState === 'loading' ) {
		doc.addEventListener( 'DOMContentLoaded', function () {
			lancer();
		} );
	} else {
		lancer();
	}

	// Éditeur Elementor : chaque bloc modifié est relancé.
	function brancherElementor() {
		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/global', function ( $bloc ) {
				lancer( $bloc[ 0 ] );
			} );
		}
	}
	if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
		brancherElementor();
	} else {
		addEventListener( 'elementor/frontend/init', brancherElementor );
	}
} )();
