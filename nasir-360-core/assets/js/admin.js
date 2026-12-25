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
