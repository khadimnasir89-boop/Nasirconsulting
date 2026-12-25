/** Page Films : vidéos envoyées par morceaux, image tirée de la vidéo, ordre de la liste. */
( function () {
	'use strict';
	var page = document.querySelector( '[data-films]' );
	var R = window.n360Films;
	if ( ! page || ! R ) {
		return;
	}
	var MO = 1024 * 1024;
	var occupe = 0;

	function un( s, dans ) {
		return ( dans || page ).querySelector( s );
	}
	function tous( s, dans ) {
		return Array.prototype.slice.call( ( dans || page ).querySelectorAll( s ) );
	}
	function attendre( ms ) {
		return new Promise( function ( ok ) {
			setTimeout( ok, ms );
		} );
	}
	function poids( octets ) {
		return ( octets / MO ).toLocaleString( 'fr-FR', { maximumFractionDigits: octets < 10 * MO ? 1 : 0 } ) + ' Mo';
	}

	/* ---------- Appels au serveur ---------- */
	function appel( action, champs, progres, conduite ) {
		return new Promise( function ( ok, non ) {
			var d = new FormData();
			d.append( 'action', 'n360_film_' + action );
			d.append( 'jeton', R.jeton );
			Object.keys( champs ).forEach( function ( k ) {
				var v = champs[ k ];
				if ( v instanceof Blob ) {
					d.append( k, v, v.name || 'video.mp4' );
				} else {
					d.append( k, v );
				}
			} );
			var x = new XMLHttpRequest();
			if ( conduite ) {
				conduite.x = x;
			}
			x.open( 'POST', window.ajaxurl );
			x.timeout = 180000;
			if ( progres ) {
				x.upload.addEventListener( 'progress', function ( e ) {
					progres( e.loaded );
				} );
			}
			function rate( message ) {
				var e = new Error( message || '' );
				e.statut = x.status;
				non( e );
			}
			x.onload = function () {
				var r = null;
				try {
					r = JSON.parse( x.responseText );
				} catch ( e ) {} // Réponse de l'hébergeur, pas du site.
				if ( r && r.success ) {
					ok( r.data );
				} else {
					rate( r && typeof r.data === 'string' ? r.data : '' );
				}
			};
			x.onerror = x.ontimeout = x.onabort = function () {
				rate( '' );
			};
			x.send( d );
		} );
	}

	/**
	 * Envoie une vidéo morceau par morceau. Un échec est retenté, puis l'envoi peut reprendre au même endroit.
	 * « conduite.stop » arrête l'envoi quand une autre vidéo est choisie.
	 */
	function envoyer( fichier, suivre, conduite ) {
		conduite = conduite || {};
		var cle = '';
		var recu = 0;
		var taille = parseInt( R.morceau, 10 );
		var essais = 0;

		function rate( e, encore ) {
			if ( conduite.stop ) {
				e.annule = true;
				throw e;
			}
			if ( e.statut === 413 && ! e.message && taille > 200 * 1024 ) {
				taille = Math.max( 200 * 1024, Math.floor( taille / 2 ) );
				return encore();
			}
			if ( e.message ) {
				throw e; // Refus motivé : le message dit quoi faire.
			}
			essais++;
			if ( essais > 5 ) {
				e.message = e.statut
					? 'L’hébergement a refusé l’envoi (code ' + e.statut + '). Réessayez, ou transmettez ce code à votre hébergeur.'
					: 'La connexion a coupé. L’envoi reprendra où il s’est arrêté.';
				throw e;
			}
			return attendre( 1000 * Math.pow( 2, essais - 1 ) ).then( encore );
		}
		function ouvrir() {
			return appel( 'debut', { nom: fichier.name, taille: fichier.size, date: fichier.lastModified || 0 } ).then( function ( r ) {
				cle = r.envoi;
				recu = r.recu;
				essais = 0;
				return suite();
			}, function ( e ) {
				return rate( e, ouvrir );
			} );
		}
		function suite() {
			suivre( recu, fichier.size );
			if ( recu >= fichier.size ) {
				return finir();
			}
			return appel( 'morceau', { envoi: cle, position: recu, morceau: fichier.slice( recu, recu + taille ) }, function ( charge ) {
				suivre( Math.min( fichier.size, recu + Math.min( charge, taille ) ), fichier.size );
			}, conduite ).then( function ( r ) {
				if ( r.recu > recu ) {
					essais = 0;
				}
				recu = r.recu;
				return suite();
			}, function ( e ) {
				return rate( e, suite );
			} );
		}
		function finir() {
			return appel( 'fin', { envoi: cle } ).then( function ( r ) {
				if ( r.id ) {
					return r;
				}
				recu = r.recu;
				return suite();
			}, function ( e ) {
				return rate( e, finir );
			} );
		}
		occupe++;
		return ouvrir().then( function ( r ) {
			occupe--;
			return r;
		}, function ( e ) {
			occupe--;
			throw e;
		} );
	}
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( occupe ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );

	/* ---------- Lecture de la vidéo dans le navigateur ---------- */
	function evenement( video, nom, delai ) {
		return new Promise( function ( ok, non ) {
			var minuteur = setTimeout( non, delai || 15000 );
			video.addEventListener( nom, function f() {
				clearTimeout( minuteur );
				video.removeEventListener( nom, f );
				ok();
			} );
			video.addEventListener( 'error', function () {
				clearTimeout( minuteur );
				non();
			}, { once: true } );
		} );
	}
	function aller( video, t ) {
		var p = evenement( video, 'seeked', 8000 );
		video.currentTime = t;
		return p.then( function () {
			return new Promise( function ( ok ) {
				requestAnimationFrame( function () {
					requestAnimationFrame( ok );
				} );
			} );
		} );
	}
	/** Dessine l'image en cours. Renvoie aussi sa clarté, de 0 à 255. */
	function dessiner( video ) {
		var r = Math.min( 1, 1280 / Math.max( video.videoWidth, video.videoHeight ) );
		var c = document.createElement( 'canvas' );
		c.width = Math.round( video.videoWidth * r );
		c.height = Math.round( video.videoHeight * r );
		c.getContext( '2d' ).drawImage( video, 0, 0, c.width, c.height );
		var m = document.createElement( 'canvas' );
		m.width = m.height = 16;
		m.getContext( '2d' ).drawImage( c, 0, 0, 16, 16 );
		var p = m.getContext( '2d' ).getImageData( 0, 0, 16, 16 ).data;
		var somme = 0;
		for ( var i = 0; i < p.length; i += 4 ) {
			somme += 0.3 * p[ i ] + 0.6 * p[ i + 1 ] + 0.1 * p[ i + 2 ];
		}
		return { toile: c, clarte: somme / 256 };
	}
	function enFichier( toile, nom ) {
		function essai( type, qualite ) {
			return new Promise( function ( ok ) {
				toile.toBlob( ok, type, qualite );
			} );
		}
		return ( R.webp ? essai( 'image/webp', 0.82 ) : Promise.resolve( null ) ).then( function ( b ) {
			// Certains navigateurs ne savent pas écrire le WebP : on passe au JPEG.
			return b && b.type === 'image/webp' ? b : essai( 'image/jpeg', 0.86 );
		} ).then( function ( b ) {
			return new File( [ b ], nom + ( b.type === 'image/webp' ? '.webp' : '.jpg' ), { type: b.type } );
		} );
	}
	function racine( nom ) {
		return nom.replace( /\.[a-z0-9]+$/i, '' );
	}
	/** Première image nette : on saute les fondus au noir. */
	function meilleureImage( video ) {
		var duree = isFinite( video.duration ) ? video.duration : 0;
		var essais = [ 0.3, 0.45, 0.6, 0.15, 0.75 ];
		var gardee = null;
		return essais.reduce( function ( p, part ) {
			return p.then( function () {
				if ( gardee && gardee.clarte > 42 ) {
					return null;
				}
				return aller( video, duree * part ).then( function () {
					var i = dessiner( video );
					i.moment = duree * part;
					if ( ! gardee || i.clarte > gardee.clarte ) {
						gardee = i;
					}
				} );
			} );
		}, Promise.resolve() ).then( function () {
			return gardee;
		} );
	}
	/** Avertit avant l'envoi : poids, et format illisible sur beaucoup d'appareils. */
	function examiner( fichier ) {
		var bouts = [ fichier.slice( 0, MO ), fichier.slice( Math.max( 0, fichier.size - MO ) ) ];
		return Promise.all( bouts.map( function ( b ) {
			return b.arrayBuffer ? b.arrayBuffer() : new Response( b ).arrayBuffer();
		} ) ).then( function ( l ) {
			var hevc = l.some( function ( t ) {
				var o = new Uint8Array( t );
				for ( var i = 0; i < o.length - 4; i++ ) {
					if ( o[ i ] === 104 && ( ( o[ i + 1 ] === 118 && o[ i + 2 ] === 99 ) || ( o[ i + 1 ] === 101 && o[ i + 2 ] === 118 ) ) && o[ i + 3 ] === 49 ) {
						return true; // « hvc1 » ou « hev1 ».
					}
				}
				return false;
			} );
			if ( hevc ) {
				return 'Cette vidéo est en HEVC (H.265) : beaucoup de téléphones Android et d’ordinateurs ne la liront pas. Exportez-la plutôt en H.264.';
			}
			return fichier.size > 40 * MO ? 'Cette vidéo pèse ' + poids( fichier.size ) + ' : elle sera longue à charger sur téléphone. Visez moins de 20 Mo.' : '';
		} ).catch( function () {
			return '';
		} );
	}
	function estVideo( f ) {
		return /\.(mp4|webm)$/i.test( f.name );
	}

	/* ---------- Une fiche ---------- */
	function brancher( form ) {
		var lecteur = un( '[data-lecteur]', form );
		var zoneImage = un( '[data-image-zone]', form );
		var moment = un( '[data-moment]', form );
		var image = un( '[data-image]', form );
		var champImage = un( '[data-image-fichier]', form );
		var annuler = un( '[data-image-annuler]', form );
		var alerte = un( '[data-alerte]', form );
		var zone = un( '[data-envoi]', form );
		var barre = un( '.n360-barre span', zone );
		var etat = un( '[data-envoi-etat]', form );
		var reprendre = un( '[data-reprendre]', form );
		var attente = un( '[data-attente]', form );
		var remplacer = un( '[data-remplacer]', form );
		var apercu = un( '[name="f[apercu]"]', form );
		var boutons = tous( '.n360-fiche__envoi button', form );
		var ancienne = image.hidden ? '' : image.src;
		var enCours = false;
		var conduite = null;
		var voulu = null;
		var fichier = null;

		function montrerImage( f ) {
			image.src = f ? URL.createObjectURL( f ) : ancienne;
			image.hidden = ! f && ! ancienne;
			annuler.hidden = ! f || ! ancienne;
		}
		function garder( f ) {
			var t = new DataTransfer();
			if ( f ) {
				t.items.add( f );
			}
			champImage.files = t.files;
			montrerImage( f );
		}
		function prendre( i ) {
			return enFichier( i.toile, racine( fichier ? fichier.name : 'film' ) + '-image' ).then( function ( f ) {
				garder( f );
				if ( i.moment >= 1 ) {
					apercu.value = Math.floor( i.moment );
				}
			} );
		}
		function pret() {
			if ( isFinite( lecteur.duration ) && lecteur.duration > 0 ) {
				moment.max = lecteur.duration.toFixed( 1 );
			}
			zoneImage.hidden = false;
		}
		lecteur.addEventListener( 'loadedmetadata', pret );
		if ( lecteur.readyState > 0 ) {
			pret();
		}
		moment.addEventListener( 'input', function () {
			lecteur.pause();
			lecteur.currentTime = parseFloat( moment.value );
		} );
		moment.addEventListener( 'change', function () {
			var t = parseFloat( moment.value );
			aller( lecteur, Math.max( 0, t - 0.01 ) ).then( function () {
				var i = dessiner( lecteur );
				i.moment = t;
				return prendre( i );
			} ).catch( function () {} );
		} );
		champImage.addEventListener( 'change', function () {
			montrerImage( champImage.files[ 0 ] || null );
		} );
		annuler.addEventListener( 'click', function () {
			garder( null );
		} );

		function valeur( nom, v ) {
			var c = un( '[data-valeur="' + nom + '"]', form );
			c.value = v;
			c.disabled = false;
		}
		function progres( fait, total ) {
			var p = total ? Math.min( 100, 100 * fait / total ) : 0;
			barre.style.width = p.toFixed( 1 ) + '%';
			etat.textContent = p < 100 ? 'Envoi : ' + Math.floor( p ) + ' % (' + poids( fait ) + ' sur ' + poids( total ) + ')' : 'Vérification de la vidéo…';
		}
		function lancer() {
			if ( conduite ) {
				conduite.stop = true;
				if ( conduite.x ) {
					conduite.x.abort();
				}
			}
			conduite = {};
			enCours = true;
			zone.hidden = false;
			reprendre.hidden = true;
			zone.classList.remove( 'est-souci' );
			return envoyer( fichier, progres, conduite ).then( function ( r ) {
				enCours = false;
				conduite = null;
				etat.textContent = 'Vidéo bien reçue.';
				valeur( 'video', r.id );
				if ( voulu ) {
					partir();
				}
			}, function ( e ) {
				if ( e.annule ) {
					return; // Une autre vidéo a pris la place.
				}
				enCours = false;
				conduite = null;
				voulu = null;
				attente.textContent = '';
				zone.classList.add( 'est-souci' );
				etat.textContent = e.message;
				reprendre.hidden = e.statut === 415;
				boutons.forEach( function ( b ) {
					b.disabled = false;
				} );
			} );
		}
		reprendre.addEventListener( 'click', lancer );

		function video( f ) {
			fichier = f;
			var vide = un( '[data-vide]', form );
			if ( vide ) {
				vide.hidden = true;
			}
			alerte.hidden = true;
			examiner( f ).then( function ( m ) {
				alerte.textContent = m;
				alerte.hidden = ! m;
			} );
			lecteur.hidden = false;
			lecteur.preload = 'auto';
			lecteur.src = URL.createObjectURL( f );
			evenement( lecteur, 'loadeddata' ).then( function () {
				valeur( 'duree', isFinite( lecteur.duration ) ? Math.round( lecteur.duration ) : 0 );
				valeur( 'largeur', lecteur.videoWidth );
				valeur( 'hauteur', lecteur.videoHeight );
				return meilleureImage( lecteur ).then( function ( i ) {
					moment.value = i.moment;
					return prendre( i );
				} );
			} ).catch( function () {
				alerte.textContent = 'Ce navigateur n’arrive pas à lire la vidéo. Elle ne se lira sans doute pas non plus chez vos visiteurs : exportez-la en MP4 (H.264).';
				alerte.hidden = false;
			} );
			lancer();
		}
		remplacer.addEventListener( 'change', function () {
			var f = remplacer.files[ 0 ];
			if ( f ) {
				if ( estVideo( f ) ) {
					video( f );
				} else {
					alerte.textContent = 'Choisissez une vidéo MP4 (H.264).';
					alerte.hidden = false;
				}
			}
			remplacer.value = '';
		} );

		/* Sous-titres : les fichiers .srt de CapCut ou Premiere sont convertis. */
		var textes = un( '[name="textes"]', form );
		textes.addEventListener( 'change', function () {
			var f = textes.files[ 0 ];
			if ( ! f || ! /\.srt$/i.test( f.name ) ) {
				return;
			}
			f.text().then( function ( t ) {
				t = 'WEBVTT\n\n' + t.replace( /^\uFEFF/, '' ).replace( /\r\n?/g, '\n' ).replace( /(\d\d:\d\d:\d\d),(\d{3})/g, '$1.$2' );
				var d = new DataTransfer();
				d.items.add( new File( [ t ], racine( f.name ) + '.vtt', { type: 'text/vtt' } ) );
				textes.files = d.files;
			} );
		} );

		/* Enregistrement : si la vidéo voyage encore, la fiche attend son arrivée. */
		function partir() {
			occupe = 0;
			var c = document.createElement( 'input' );
			c.type = 'hidden';
			c.name = 'etat';
			c.value = voulu.value;
			form.appendChild( c );
			attente.textContent = 'Enregistrement…';
			HTMLFormElement.prototype.submit.call( form );
		}
		// La touche Entrée dans un champ ne met pas un film en ligne par surprise.
		form.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' && e.target.matches( 'input:not([type="file"]):not([type="checkbox"])' ) ) {
				e.preventDefault();
			}
		} );
		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			voulu = e.submitter || boutons[ 0 ];
			boutons.forEach( function ( b ) {
				b.disabled = true;
			} );
			if ( enCours ) {
				attente.textContent = 'La fiche sera enregistrée dès la fin de l’envoi. Gardez cette page ouverte.';
			} else {
				partir();
			}
		} );
		return { video: video };
	}

	/* ---------- Dépôt d'une ou plusieurs vidéos ---------- */
	var depot = un( '[data-depot]' );
	var nouveau = un( '[data-nouveau]' );
	function titreDe( nom ) {
		var t = racine( nom ).replace( /[\s_-]+/g, ' ' ).replace( /\b(v\d+|finale?|export|def|hd|4k|1080p?|720p?|1080x1920|1920x1080|h26[45]|\d{4,})\b/gi, ' ' ).replace( /\s+/g, ' ' ).trim();
		return t ? t.charAt( 0 ).toUpperCase() + t.slice( 1 ) : 'Nouveau film';
	}
	function seule( f ) {
		nouveau.hidden = false;
		depot.hidden = true;
		var form = un( 'form', nouveau );
		var fiche = brancher( form );
		var titre = un( '[name="f[titre]"]', form );
		titre.value = titreDe( f.name );
		fiche.video( f );
		titre.focus();
		titre.select();
	}
	function preparer( f ) {
		var v = document.createElement( 'video' );
		v.muted = true;
		v.playsInline = true;
		v.preload = 'auto';
		v.src = URL.createObjectURL( f );
		return evenement( v, 'loadeddata' ).then( function () {
			return meilleureImage( v );
		} ).then( function ( i ) {
			return enFichier( i.toile, racine( f.name ) + '-image' ).then( function ( image ) {
				return { duree: isFinite( v.duration ) ? Math.round( v.duration ) : 0, largeur: v.videoWidth, hauteur: v.videoHeight, apercu: Math.floor( i.moment ), image: image };
			} );
		} ).catch( function () {
			return {}; // Le serveur lira la durée et le format.
		} ).then( function ( infos ) {
			URL.revokeObjectURL( v.src );
			return infos;
		} );
	}
	function plusieurs( videos ) {
		var liste = un( '[data-envois]' );
		liste.hidden = false;
		var file = Promise.resolve();
		videos.forEach( function ( f ) {
			var li = document.createElement( 'li' );
			li.innerHTML = '<strong></strong><div class="n360-barre"><span></span></div><p role="status"></p>';
			un( 'strong', li ).textContent = titreDe( f.name );
			var etat = un( 'p', li );
			etat.textContent = 'En attente';
			liste.appendChild( li );
			function traiter() {
				var infos = preparer( f );
				li.classList.remove( 'est-souci' );
				return envoyer( f, function ( fait, total ) {
					var p = Math.min( 100, 100 * fait / total );
					un( '.n360-barre span', li ).style.width = p.toFixed( 1 ) + '%';
					etat.textContent = p < 100 ? Math.floor( p ) + ' % de ' + poids( total ) : 'Vérification…';
				} ).then( function ( r ) {
					return infos.then( function ( i ) {
						i.video = r.id;
						i.nom = f.name;
						return appel( 'creer', i );
					} );
				} ).then( function ( r ) {
					etat.textContent = 'Enregistré et masqué. ';
					var a = document.createElement( 'a' );
					a.href = r.fiche;
					a.textContent = 'Compléter la fiche';
					etat.appendChild( a );
				} ).catch( function ( e ) {
					li.classList.add( 'est-souci' );
					etat.textContent = ( e.message || 'L’envoi s’est arrêté.' ) + ' ';
					if ( e.statut !== 415 ) {
						var b = document.createElement( 'button' );
						b.type = 'button';
						b.className = 'button';
						b.textContent = 'Reprendre';
						b.addEventListener( 'click', traiter );
						etat.appendChild( b );
					}
				} );
			}
			file = file.then( traiter );
		} );
		file.then( function () {
			un( '[data-envois-fin]' ).hidden = false;
		} );
	}
	if ( depot ) {
		var choix = un( 'input[type="file"]', depot );
		var recevoir = function ( liste ) {
			var l = Array.prototype.slice.call( liste );
			var bonnes = l.filter( estVideo );
			var dire = un( '.description', depot );
			if ( bonnes.length < l.length ) {
				dire.textContent = 'Seules les vidéos MP4 et WebM sont acceptées. Une vidéo d’iPhone (.mov) doit d’abord être exportée en MP4 (H.264).';
				dire.classList.add( 'n360-alerte' );
			}
			if ( bonnes.length === 1 && un( '[data-envois]' ).hidden ) {
				seule( bonnes[ 0 ] );
			} else if ( bonnes.length ) {
				plusieurs( bonnes );
			}
		};
		choix.addEventListener( 'change', function () {
			recevoir( choix.files );
			choix.value = '';
		} );
		[ 'dragenter', 'dragover' ].forEach( function ( n ) {
			depot.addEventListener( n, function ( e ) {
				e.preventDefault();
				depot.classList.add( 'est-survol' );
			} );
		} );
		[ 'dragleave', 'drop' ].forEach( function ( n ) {
			depot.addEventListener( n, function ( e ) {
				e.preventDefault();
				depot.classList.remove( 'est-survol' );
			} );
		} );
		depot.addEventListener( 'drop', function ( e ) {
			recevoir( e.dataTransfer.files );
		} );
	}
	tous( 'form[data-fiche]' ).forEach( function ( f ) {
		if ( f.dataset.fiche !== '0' ) {
			brancher( f );
		}
	} );

	/* ---------- Ordre et suppression ---------- */
	var films = un( '[data-liste]' );
	if ( ! films ) {
		return;
	}
	var minuteur = 0;
	function noter( li ) {
		var dire = un( '[data-ordre-etat]' );
		var lignes = tous( 'li', films );
		clearTimeout( minuteur );
		minuteur = setTimeout( function () {
			appel( 'ordre', { ids: lignes.map( function ( l ) {
				return l.dataset.id;
			} ).join( ',' ) } ).then( function () {
				dire.textContent = li.dataset.nom + ' : position ' + ( lignes.indexOf( li ) + 1 ) + ' sur ' + lignes.length + '.';
				li.classList.add( 'est-range' );
				setTimeout( function () {
					li.classList.remove( 'est-range' );
				}, 900 );
			}, function ( e ) {
				window.alert( e.message || 'L’ordre n’a pas été enregistré. Rechargez la page.' );
			} );
		}, 350 );
	}
	films.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-sens]' );
		var s = e.target.closest( '[data-supprimer]' );
		if ( s && ! window.confirm( 'Supprimer « ' + s.dataset.supprimer + ' » du site ? Vous pourrez annuler.' ) ) {
			e.preventDefault();
		}
		if ( ! b ) {
			return;
		}
		var li = b.closest( 'li' );
		if ( b.dataset.sens === '-1' && li.previousElementSibling ) {
			films.insertBefore( li, li.previousElementSibling );
		} else if ( b.dataset.sens === '1' && li.nextElementSibling ) {
			films.insertBefore( li.nextElementSibling, li );
		} else {
			return;
		}
		b.focus();
		noter( li );
	} );
	var tire = null;
	films.addEventListener( 'pointerdown', function ( e ) {
		var li = e.target.closest( 'li' );
		if ( li ) {
			li.draggable = !! e.target.closest( '.n360-films__poignee' );
		}
	} );
	films.addEventListener( 'dragstart', function ( e ) {
		tire = e.target.closest( 'li' );
		tire.classList.add( 'est-tire' );
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', tire.dataset.id );
	} );
	films.addEventListener( 'dragover', function ( e ) {
		var li = e.target.closest( 'li' );
		if ( ! tire || ! li ) {
			return;
		}
		e.preventDefault();
		if ( li !== tire ) {
			var r = li.getBoundingClientRect();
			films.insertBefore( tire, e.clientY < r.top + r.height / 2 ? li : li.nextElementSibling );
		}
	} );
	films.addEventListener( 'dragend', function () {
		if ( tire ) {
			tire.classList.remove( 'est-tire' );
			tire.draggable = false;
			noter( tire );
			tire = null;
		}
	} );
} )();
