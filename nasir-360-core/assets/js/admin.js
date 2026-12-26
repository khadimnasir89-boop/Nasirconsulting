/** Écrans d'administration : choix d'un média, aperçu Google, installation du contenu. */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '.n360-media__choisir, .n360-media__retirer' );
		if ( ! b ) {
			return;
		}
		var zone = b.closest( '.n360-media' );
		var champ = zone.querySelector( 'input' );
		var apercu = zone.querySelector( '.n360-media__apercu' );
		var retirer = zone.querySelector( '.n360-media__retirer' );
		if ( b === retirer ) {
			champ.value = '';
			apercu.textContent = '';
			retirer.hidden = true;
			return;
		}
		var type = zone.dataset.type;
		var titres = { video: 'Choisir une vidéo', image: 'Choisir une image', text: 'Choisir un fichier de sous-titres (.vtt)' };
		var cadre = window.wp.media( { title: titres[ type ], library: { type: type }, multiple: false, button: { text: 'Utiliser ce fichier' } } );
		cadre.on( 'select', function () {
			var m = cadre.state().get( 'selection' ).first().toJSON();
			if ( type === 'text' ) {
				champ.value = m.id;
				apercu.textContent = m.filename;
				retirer.hidden = false;
				return;
			}
			var el = document.createElement( type === 'video' ? 'video' : 'img' );
			el.src = type === 'video' ? m.url + '#t=1' : ( m.sizes && m.sizes.medium ? m.sizes.medium.url : m.url );
			if ( type === 'video' ) {
				el.muted = true;
				el.preload = 'metadata';
			} else {
				el.alt = '';
			}
			champ.value = m.id;
			apercu.textContent = '';
			apercu.appendChild( el );
			retirer.hidden = false;
		} );
		cadre.open();
	} );

	/* Livrables illustrés : plusieurs images, chacune avec sa légende. */
	document.querySelectorAll( '.n360-galerie' ).forEach( function ( zone ) {
		var champ = zone.querySelector( 'textarea' );
		var liste = zone.querySelector( 'ul' );
		var vues = JSON.parse( zone.dataset.vues || '[]' );
		function noter() {
			champ.value = vues.map( function ( v ) {
				return v.id + ( v.legende ? ' | ' + v.legende.replace( /[\n|]/g, ' ' ) : '' );
			} ).join( '\n' );
		}
		function commande( texte, action ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'button-link';
			b.textContent = texte;
			b.addEventListener( 'click', action );
			return b;
		}
		function montrer() {
			liste.textContent = '';
			vues.forEach( function ( v, i ) {
				var li = document.createElement( 'li' );
				var img = document.createElement( 'img' );
				img.src = v.url;
				img.alt = '';
				var legende = document.createElement( 'input' );
				legende.type = 'text';
				legende.value = v.legende;
				legende.placeholder = 'Légende';
				legende.setAttribute( 'aria-label', 'Légende de l’image ' + ( i + 1 ) );
				legende.addEventListener( 'input', function () {
					v.legende = legende.value;
					noter();
				} );
				li.appendChild( img );
				li.appendChild( legende );
				if ( i ) {
					li.appendChild( commande( 'Monter', function () {
						vues.splice( i - 1, 0, vues.splice( i, 1 )[ 0 ] );
						montrer();
					} ) );
				}
				li.appendChild( commande( 'Retirer', function () {
					vues.splice( i, 1 );
					montrer();
				} ) );
				liste.appendChild( li );
			} );
			noter();
		}
		zone.querySelector( '.n360-galerie__ajouter' ).addEventListener( 'click', function () {
			var cadre = window.wp.media( { title: 'Ajouter des livrables', library: { type: 'image' }, multiple: 'add', button: { text: 'Ajouter' } } );
			cadre.on( 'select', function () {
				cadre.state().get( 'selection' ).each( function ( m ) {
					m = m.toJSON();
					vues.push( { id: m.id, url: m.sizes && m.sizes.medium ? m.sizes.medium.url : m.url, legende: m.caption || '' } );
				} );
				montrer();
			} );
			cadre.open();
		} );
		montrer();
	} );

	document.querySelectorAll( '[data-apercu]' ).forEach( function ( boite ) {
		var marque = boite.dataset.marque;
		var titre = boite.querySelector( '[name="n360_c[seo_titre]"]' );
		var desc = boite.querySelector( '[name="n360_c[seo_description]"]' );
		var vueT = boite.querySelector( '[data-apercu-titre]' );
		var vueD = boite.querySelector( '[data-apercu-description]' );
		var t0 = vueT.textContent;
		var d0 = vueD.textContent;
		function compteur( champ, max ) {
			var c = document.createElement( 'span' );
			c.className = 'n360-compte';
			champ.closest( '.n360-champ' ).querySelector( 'label' ).appendChild( c );
			return function ( n ) {
				c.textContent = n + ' / ' + max;
				c.classList.toggle( 'est-long', n > max );
			};
		}
		var ct = compteur( titre, 60 );
		var cd = compteur( desc, 155 );
		function maj() {
			var t = titre.value.trim() || t0;
			if ( marque && t.toLowerCase().indexOf( marque.toLowerCase() ) < 0 && ( t + ' | ' + marque ).length <= 65 ) {
				t += ' | ' + marque;
			}
			vueT.textContent = t;
			vueD.textContent = desc.value.trim() || d0 || 'Ajoutez une description : sans elle, Google choisit une phrase au hasard dans la page.';
			ct( t.length );
			cd( desc.value.trim().length );
		}
		titre.addEventListener( 'input', maj );
		desc.addEventListener( 'input', maj );
		maj();
	} );

	/**
	 * Visite les pages une à une, comme un inconnu : chacune garde sa copie prête.
	 *
	 * @param {string}   jeton  Jeton de l'écran.
	 * @param {Function} suivre Reçoit le nombre de pages prêtes et le total.
	 * @return {Promise} Fin du parcours.
	 */
	window.n360Preparer = function ( jeton, suivre ) {
		var d = new FormData();
		d.append( 'action', 'n360_vitesse' );
		d.append( 'jeton', jeton );
		return fetch( window.ajaxurl, { method: 'POST', body: d, credentials: 'same-origin' } ).then( function ( r ) {
			return r.json();
		} ).then( function ( r ) {
			if ( ! r.success ) {
				throw new Error( r.data || 'Action refusée.' );
			}
			var reste = r.data.reste;
			var total = r.data.total;
			suivre( total - reste.length, total );
			function suite() {
				var url = reste.shift();
				if ( ! url ) {
					return Promise.resolve();
				}
				return fetch( url, { credentials: 'omit', cache: 'no-store' } ).catch( function () {} ).then( function () {
					suivre( total - reste.length, total );
					return suite();
				} );
			}
			return Promise.all( [ suite(), suite() ] );
		} );
	};

	var bouton = document.querySelector( '[data-installer]' );
	if ( bouton ) {
		bouton.addEventListener( 'click', function () {
			var zone = document.querySelector( '[data-progres]' );
			var barre = zone.querySelector( '.n360-barre span' );
			var texte = zone.querySelector( '[data-etat]' );
			var pages = document.querySelector( '[name="n360_remplacer"]' );
			bouton.disabled = true;
			zone.hidden = false;
			function suite( etape ) {
				var d = new FormData();
				d.append( 'action', 'n360_installer' );
				d.append( 'jeton', bouton.dataset.installer );
				d.append( 'etape', etape );
				d.append( 'remplacer', pages && pages.checked ? '1' : '' );
				fetch( window.ajaxurl, { method: 'POST', body: d, credentials: 'same-origin' } ).then( function ( r ) {
					return r.json();
				} ).then( function ( r ) {
					if ( ! r.success ) {
						throw new Error( r.data || 'Étape refusée.' );
					}
					barre.style.width = r.data.progres + '%';
					texte.textContent = r.data.texte;
					if ( r.data.suite === null ) {
						bouton.disabled = false;
						bouton.textContent = 'Relancer l’installation';
						document.querySelector( '[data-fin]' ).hidden = false;
						// Les premiers visiteurs n'attendront pas : les pages se préparent pendant la lecture de cet écran.
						window.n360Preparer( bouton.dataset.vitesse, function ( n, total ) {
							texte.textContent = n < total ? 'Terminé. Préparation des pages pour les visiteurs : ' + n + ' sur ' + total + '.' : 'Terminé.';
						} ).catch( function () {} );
					} else {
						suite( r.data.suite );
					}
				} ).catch( function ( erreur ) {
					texte.textContent = 'Arrêt : ' + erreur.message + ' Relancez : l’installation reprend sans créer de doublon.';
					bouton.disabled = false;
				} );
			}
			suite( 0 );
		} );
	}
} )();

/** Tarifs : ajouter, retirer et déplacer des lignes. */
( function () {
	'use strict';
	var grille = document.querySelector( '[data-grille]' );
	if ( ! grille ) {
		return;
	}
	var n = 0;
	var sale = false;
	grille.addEventListener( 'input', function () {
		sale = true;
	} );
	grille.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) {
			return;
		}
		if ( b.dataset.confirmer && ! window.confirm( b.dataset.confirmer ) ) {
			e.preventDefault();
			return;
		}
		var groupe = b.closest( '.n360-grille__groupe' );
		var tr = b.closest( 'tr' );
		if ( b.hasAttribute( 'data-ajouter' ) ) {
			var t = document.createElement( 'tbody' );
			t.innerHTML = groupe.querySelector( 'template' ).innerHTML.replace( /__cle__/g, 'nouvelle-' + Date.now() + '-' + ( ++n ) );
			tr = groupe.querySelector( 'tbody' ).appendChild( t.firstElementChild );
			tr.classList.add( 'est-neuve' );
			tr.querySelector( 'input' ).focus();
		} else if ( b.hasAttribute( 'data-retirer' ) ) {
			var nom = tr.querySelector( 'input' ).value;
			if ( nom && ! window.confirm( 'Retirer « ' + nom + ' » de la grille ?' ) ) {
				return;
			}
			tr.remove();
		} else if ( b.hasAttribute( 'data-monter' ) && tr.previousElementSibling ) {
			tr.parentNode.insertBefore( tr, tr.previousElementSibling );
			b.focus();
		} else if ( b.hasAttribute( 'data-descendre' ) && tr.nextElementSibling ) {
			tr.parentNode.insertBefore( tr.nextElementSibling, tr );
			b.focus();
		} else {
			return;
		}
		sale = true;
	} );
	grille.addEventListener( 'submit', function () {
		sale = false;
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( sale ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );
} )();
