/**
 * Nasir 360 : comportements des sections.
 * Tout le contenu est déjà dans la page. Ce fichier ajoute le mouvement et le confort, sans bibliothèque.
 */
( function () {
	'use strict';

	var doc = document;
	var calme = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	var economie = navigator.connection && navigator.connection.saveData;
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
			if ( ! carte ) {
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
		var glyphe = section.querySelector( '[data-nc]' );
		var scene = section.querySelector( '.n360-hero__scene' );
		var arrete = calme.matches || economie;

		function etat() {
			if ( ! pause ) {
				return;
			}
			pause.setAttribute( 'aria-pressed', arrete ? 'true' : 'false' );
			pause.querySelector( '[data-pause-texte]' ).textContent = arrete ? 'Lancer l’extrait' : 'Mettre en pause';
		}
		if ( pause ) {
			pause.addEventListener( 'click', function () {
				arrete = ! arrete;
				if ( arrete ) {
					video.pause();
				} else {
					lire( video );
				}
				etat();
			} );
		}
		etat();
		if ( guetteur ) {
			new IntersectionObserver( function ( e ) {
				if ( e[ 0 ].isIntersecting && ! arrete ) {
					lire( video );
				} else {
					video.pause();
				}
			} ).observe( film );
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
		var poles = tous( '.n360-pole', section );
		var consigneInitiale = consigne ? consigne.textContent : '';
		var texteDevis = devis ? devis.textContent : '';
		var base = devis ? devis.getAttribute( 'href' ) : '';
		var choisis = {};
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
		function montrer() {
			var liste = Object.keys( choisis );
			var n = liste.length;
			tous( '.n360-part', section ).forEach( function ( g ) {
				g.classList.toggle( 'est-choisie', !! choisis[ g.dataset.partDe ] );
			} );
			poles.forEach( function ( p ) {
				var b = p.querySelector( '[data-choix]' );
				var oui = !! choisis[ p.dataset.pole ];
				b.setAttribute( 'aria-pressed', oui ? 'true' : 'false' );
				b.textContent = oui ? 'Retirer de mon devis' : 'Ajouter à mon devis';
			} );
			vise = n ? Math.round( n * part ) : 360;
			if ( calme.matches ) {
				affiche = vise;
				degres.textContent = vise + '°';
			} else {
				compter();
			}
			consigne.textContent = ! n ? consigneInitiale : ( n === poles.length ? 'Tour complet' : n + ( n > 1 ? ' pôles choisis' : ' pôle choisi' ) );
			if ( devis && base ) {
				devis.textContent = n ? texteDevis + ( n === 1 ? ' pour ce pôle' : ' pour ces ' + n + ' pôles' ) : texteDevis;
				devis.setAttribute( 'href', n ? base + ( base.indexOf( '?' ) < 0 ? '?' : '&' ) + 'poles=' + liste.join( ',' ) : base );
			}
			// Le raccourci en bas du téléphone suit la composition en cours.
			tous( '[data-devis-suivi]' ).forEach( function ( a ) {
				a.dataset.texte = a.dataset.texte || a.textContent;
				a.dataset.base = a.dataset.base || a.getAttribute( 'href' );
				a.textContent = n ? a.dataset.texte + ' ' + vise + '°' : a.dataset.texte;
				a.setAttribute( 'href', n && devis ? devis.getAttribute( 'href' ) : a.dataset.base );
			} );
		}
		function basculer( nom ) {
			if ( choisis[ nom ] ) {
				delete choisis[ nom ];
			} else {
				choisis[ nom ] = true;
			}
			montrer();
		}
		poles.forEach( function ( p ) {
			var b = p.querySelector( '[data-choix]' );
			b.hidden = false;
			b.addEventListener( 'click', function () {
				basculer( p.dataset.pole );
			} );
		} );
		tous( '.n360-part', section ).forEach( function ( g ) {
			g.addEventListener( 'click', function () {
				basculer( g.dataset.partDe );
			} );
		} );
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

		function erreurs( liste ) {
			var premier = null;
			tous( '[data-erreur]', form ).forEach( function ( e ) {
				var nom = e.dataset.erreur;
				var champ = form.querySelector( '[name="' + nom + '"]' );
				e.textContent = liste[ nom ] || '';
				if ( champ ) {
					if ( liste[ nom ] ) {
						champ.setAttribute( 'aria-invalid', 'true' );
						if ( e.id ) {
							champ.setAttribute( 'aria-describedby', e.id );
						}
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
				l.nom = 'Indiquez votre nom.';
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
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var l = verifier();
			erreurs( l );
			if ( Object.keys( l ).length ) {
				dire( false, 'Il manque une information. Vérifiez les champs signalés.' );
				return;
			}
			bouton.disabled = true;
			bouton.setAttribute( 'aria-busy', 'true' );
			fetch( form.getAttribute( 'action' ), { method: 'POST', body: new FormData( form ), headers: { Accept: 'application/json' }, credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.json();
				} )
				.then( function ( r ) {
					erreurs( r.erreurs || {} );
					dire( r.ok, r.message );
					if ( r.ok ) {
						form.reset();
						message.scrollIntoView( { block: 'center', behavior: calme.matches ? 'auto' : 'smooth' } );
						( window.dataLayer = window.dataLayer || [] ).push( { event: 'demande_devis' } );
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
		avec( '[data-devis-form]', formulaire );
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
