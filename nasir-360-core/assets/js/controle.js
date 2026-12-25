/** Contrôle du référencement : lit chaque page comme un visiteur et vérifie dix points. */
( function () {
	'use strict';
	var c = window.n360Controle;
	var bouton = document.querySelector( '[data-controler]' );
	var etat = document.querySelector( '[data-etat]' );
	var zone = document.querySelector( '[data-resultats]' );
	if ( ! c || ! bouton ) {
		return;
	}

	function lire( url, options ) {
		return fetch( url, Object.assign( { credentials: 'omit', cache: 'no-store' }, options || {} ) );
	}
	function contenu( doc, selecteur ) {
		var e = doc.querySelector( selecteur );
		return e ? ( e.getAttribute( 'content' ) || e.getAttribute( 'href' ) || '' ).trim() : '';
	}
	function examiner( page ) {
		return lire( page.url ).then( function ( r ) {
			return r.text().then( function ( html ) {
				// Lecture du code reçu, sans JavaScript.
				var d = new DOMParser().parseFromString( html, 'text/html' );
				var json = [];
				var jsonFaux = 0;
				d.querySelectorAll( 'script[type="application/ld+json"]' ).forEach( function ( s ) {
					try {
						json.push( JSON.parse( s.textContent ) );
					} catch ( e ) {
						jsonFaux++;
					}
				} );
				var sansAlt = [];
				d.querySelectorAll( 'img:not([alt])' ).forEach( function ( i ) {
					sansAlt.push( ( i.getAttribute( 'src' ) || '' ).split( '/' ).pop() );
				} );
				var icone = d.querySelector( 'link[rel~="icon"]' );
				var h1 = d.querySelectorAll( 'h1' );
				d.querySelectorAll( 'script, style, noscript, template' ).forEach( function ( e ) {
					e.remove();
				} );
				return {
					page: page,
					code: r.status,
					deplacee: r.redirected,
					titre: d.title.trim(),
					description: contenu( d, 'meta[name="description"]' ),
					nbDescriptions: d.querySelectorAll( 'meta[name="description"]' ).length,
					canonique: contenu( d, 'link[rel="canonical"]' ),
					nbCanoniques: d.querySelectorAll( 'link[rel="canonical"]' ).length,
					robots: contenu( d, 'meta[name="robots"]' ),
					ogTitre: contenu( d, 'meta[property="og:title"]' ),
					ogDescription: contenu( d, 'meta[property="og:description"]' ),
					ogImage: contenu( d, 'meta[property="og:image"]' ),
					icone: icone ? icone.getAttribute( 'href' ) : '',
					sansAlt: sansAlt,
					h1: h1.length,
					mots: ( d.body.textContent.match( /\S+/g ) || [] ).length,
					json: json.length,
					jsonFaux: jsonFaux
				};
			} );
		} );
	}

	function point( titre, soucis, bon, conseil, moyen ) {
		var b = document.createElement( 'div' );
		b.className = 'n360-point ' + ( soucis.length ? ( moyen ? 'est-moyen' : 'est-souci' ) : 'est-ok' );
		var signe = document.createElement( 'span' );
		signe.className = 'n360-point__etat';
		signe.textContent = soucis.length ? ( moyen ? '!' : '✕' ) : '✓';
		var t = document.createElement( 'b' );
		t.textContent = titre;
		var corps = document.createElement( 'div' );
		var p = document.createElement( 'p' );
		p.textContent = soucis.length ? conseil : bon;
		corps.appendChild( p );
		if ( soucis.length ) {
			var ul = document.createElement( 'ul' );
			soucis.slice( 0, 12 ).forEach( function ( s ) {
				var li = document.createElement( 'li' );
				if ( s.page ) {
					var a = document.createElement( 'a' );
					a.href = s.page.modifier || s.page.url;
					a.textContent = s.page.nom;
					li.appendChild( a );
					li.appendChild( document.createTextNode( ' : ' + s.texte ) );
				} else {
					li.textContent = s.texte;
				}
				ul.appendChild( li );
			} );
			if ( soucis.length > 12 ) {
				var reste = document.createElement( 'li' );
				reste.textContent = 'et ' + ( soucis.length - 12 ) + ' autres.';
				ul.appendChild( reste );
			}
			corps.appendChild( ul );
		}
		b.appendChild( signe );
		b.appendChild( t );
		b.appendChild( corps );
		zone.appendChild( b );
	}

	function doublons( liste, cle ) {
		var vus = {};
		var soucis = [];
		liste.forEach( function ( r ) {
			var v = r[ cle ].toLowerCase();
			if ( v && vus[ v ] ) {
				soucis.push( { page: r.page, texte: 'identique à « ' + vus[ v ] + ' »' } );
			}
			vus[ v ] = vus[ v ] || r.page.nom;
		} );
		return soucis;
	}

	function filtrer( liste, test, texte ) {
		return liste.filter( test ).map( function ( r ) {
			return { page: r.page, texte: typeof texte === 'function' ? texte( r ) : texte };
		} );
	}

	bouton.addEventListener( 'click', function () {
		bouton.disabled = true;
		zone.textContent = '';
		var liste = [];
		var i = 0;

		function suite() {
			if ( i >= c.pages.length ) {
				return Promise.resolve();
			}
			var page = c.pages[ i++ ];
			etat.textContent = 'Lecture de « ' + page.nom + ' » (' + i + ' sur ' + c.pages.length + ')';
			return examiner( page ).then( function ( r ) {
				liste.push( r );
			}, function () {
				liste.push( { page: page, code: 0, titre: '', description: '', canonique: '', robots: '', ogTitre: '', ogDescription: '', ogImage: '', icone: '', sansAlt: [], h1: 0, mots: 0, json: 0, jsonFaux: 0, nbDescriptions: 0, nbCanoniques: 0 } );
			} ).then( suite );
		}

		// Trois lectures à la fois.
		Promise.all( [ suite(), suite(), suite() ] ).then( function () {
			etat.textContent = 'Vérification des images de partage et du plan du site';
			var images = {};
			liste.forEach( function ( r ) {
				if ( r.ogImage ) {
					images[ r.ogImage ] = null;
				}
			} );
			var charges = Object.keys( images ).map( function ( url ) {
				return new Promise( function ( ok ) {
					var im = new Image();
					im.onload = function () {
						images[ url ] = [ im.naturalWidth, im.naturalHeight ];
						ok();
					};
					im.onerror = ok;
					im.src = url;
				} );
			} );
			var plan = lire( c.plan ).then( function ( r ) {
				return r.text().then( function ( t ) {
					return { code: r.status, texte: t };
				} );
			} ).catch( function () {
				return { code: 0, texte: '' };
			} );
			var ancien = lire( c.ancien ).then( function ( r ) {
				return { redirige: r.redirected, code: r.status };
			} ).catch( function () {
				return { redirige: false, code: 0 };
			} );
			var robots = lire( c.robots ).then( function ( r ) {
				return r.text();
			} ).catch( function () {
				return '';
			} );
			return Promise.all( [ plan, ancien, robots ].concat( charges ) ).then( function ( r ) {
				return { plan: r[ 0 ], ancien: r[ 1 ], robots: r[ 2 ], images: images };
			} );
		} ).then( function ( s ) {
			// Sur le domaine de test, toutes les pages sont cachées : on les contrôle quand même.
			var visibles = liste.filter( function ( r ) {
				return c.test || r.robots.indexOf( 'noindex' ) < 0;
			} );
			point( '1. Partage sur WhatsApp et les réseaux (Open Graph)',
				filtrer( liste, function ( r ) {
					return ! r.ogTitre || ! r.ogDescription || ! r.ogImage;
				}, 'il manque le titre, la description ou l’image' ).concat( filtrer( liste, function ( r ) {
					var t = r.ogImage && s.images[ r.ogImage ];
					return r.ogImage && ( ! t || t[ 0 ] < 600 );
				}, 'l’image de partage est introuvable ou trop petite' ) ),
				'Chaque page a son titre, sa phrase et son image quand le lien est partagé.',
				'Ajoutez une image de partage dans la boîte « Référencement » de ces pages.' );
			point( '2. Icône du site (favicon)', liste.length && ! liste[ 0 ].icone ? [ { texte: 'Aucune icône déclarée.' } ] : [], 'L’icône est déclarée.', 'Choisissez-la dans Apparence > Personnaliser > Identité du site.' );
			point( '3. Un titre unique par page',
				filtrer( liste, function ( r ) {
					return ! r.titre;
				}, 'aucun titre' ).concat( filtrer( liste, function ( r ) {
					return r.titre.length > 70;
				}, function ( r ) {
					return 'trop long, ' + r.titre.length + ' caractères';
				} ), doublons( visibles, 'titre' ) ),
				'Tous les titres sont présents, différents et assez courts.', 'Reprenez le champ « Titre dans Google » de ces pages.' );
			point( '4. Description dans Google',
				filtrer( liste, function ( r ) {
					return ! r.description;
				}, 'aucune description' ).concat( filtrer( liste, function ( r ) {
					return r.nbDescriptions > 1;
				}, 'plusieurs descriptions : deux extensions écrivent la même balise' ), filtrer( liste, function ( r ) {
					return r.description.length > 165 || ( r.description && r.description.length < 60 );
				}, function ( r ) {
					return r.description.length + ' caractères, visez 120 à 155';
				} ), doublons( visibles, 'description' ) ),
				'Chaque page a sa phrase, à la bonne longueur.', 'Reprenez le champ « Description dans Google » de ces pages.' );
			point( '5. Texte alternatif des images', filtrer( liste, function ( r ) {
				return r.sansAlt.length;
			}, function ( r ) {
				return r.sansAlt.slice( 0, 3 ).join( ', ' );
			} ), 'Toutes les images ont un texte alternatif.', 'Décrivez ces images dans la médiathèque.' );
			var manque = visibles.filter( function ( r ) {
				return s.plan.texte.indexOf( r.page.url ) < 0;
			} );
			var decoupe = s.plan.texte.indexOf( '<sitemapindex' ) >= 0;
			point( '6. Plan du site', s.plan.code !== 200 ? [ { texte: c.plan + ' ne répond pas.' } ] : ( decoupe ? [] : manque.map( function ( r ) {
				return { page: r.page, texte: 'absente du plan' };
			} ) ), 'Le plan du site répond' + ( decoupe ? '.' : ' et contient toutes les pages.' ) + ' Donnez cette adresse à la Search Console : ' + c.plan, 'Vérifiez les permaliens, puis relancez.' );
			point( '7. Adresse officielle (canonical)', filtrer( visibles, function ( r ) {
				return r.nbCanoniques !== 1 || r.canonique.replace( /\/$/, '' ) !== r.page.url.replace( /\/$/, '' );
			}, function ( r ) {
				return r.nbCanoniques > 1 ? 'plusieurs adresses officielles' : ( r.canonique ? 'pointe vers ' + r.canonique : 'absente' );
			} ), 'Chaque page désigne sa propre adresse, une seule fois.', 'Deux extensions SEO actives en même temps sont la cause la plus courante.' );
			point( '8. Redirections 301', ( s.ancien.redirige ? [] : [ { texte: c.ancien + ' ne redirige pas.' } ] ).concat( filtrer( liste, function ( r ) {
				return r.code !== 200;
			}, function ( r ) {
				return 'répond avec le code ' + r.code;
			} ) ), 'Les anciennes adresses mènent aux nouvelles et aucune page ne répond en erreur.', 'Ajoutez les redirections manquantes dans Nasir 360 > Redirections.' );
			point( '9. Contenu lisible sans JavaScript', filtrer( liste, function ( r ) {
				return r.h1 !== 1 || r.mots < 80;
			}, function ( r ) {
				return r.h1 !== 1 ? r.h1 + ' titres H1 au lieu d’un seul' : 'seulement ' + r.mots + ' mots dans le code reçu';
			} ), 'Les textes sont dans le code de chaque page : Google les lit du premier coup.', 'Vérifiez ces pages.' );
			point( '10. Données structurées', filtrer( liste, function ( r ) {
				return ! r.json || r.jsonFaux;
			}, function ( r ) {
				return r.jsonFaux ? 'données illisibles' : 'aucune donnée';
			} ), 'L’agence, les services, les réalisations et les films sont décrits pour Google et les assistants IA.', 'Vérifiez ces pages.' );

			var autres = [];
			if ( ! c.visible ) {
				autres.push( { texte: 'Le site demande à Google de ne pas l’indexer : décochez la case dans Réglages > Lecture.' } );
			}
			if ( c.test && visibles.some( function ( r ) {
				return r.robots.indexOf( 'noindex' ) < 0;
			} ) ) {
				autres.push( { texte: 'Site de test : certaines pages ne portent pas la consigne « noindex ». Videz le cache.' } );
			}
			if ( ! c.test ) {
				autres = autres.concat( filtrer( liste, function ( r ) {
					return r.robots.indexOf( 'noindex' ) >= 0;
				}, 'encore cachée à Google (noindex)' ) );
			}
			if ( ! c.https ) {
				autres.push( { texte: 'L’adresse du site ne commence pas par https.' } );
			}
			if ( /Disallow:\s*\/\s*$/m.test( s.robots ) ) {
				autres.push( { texte: 'Le fichier robots.txt bloque tout le site.' } );
			}
			( c.genants || [] ).forEach( function ( f ) {
				autres.push( { texte: 'Un fichier ' + f + ' posé à la racine de l’hébergement passe avant celui du site : supprimez-le.' } );
			} );
			point( 'Et aussi', autres, c.test ? 'Site de test : caché à Google, comme prévu. Il s’ouvrira sur son domaine définitif.' : 'Le site est ouvert à Google et servi en https.', 'À corriger avant la mise en ligne.' );
			etat.textContent = liste.length + ' pages contrôlées.';
			bouton.disabled = false;
			bouton.textContent = 'Relancer le contrôle';
		} );
	} );
} )();
