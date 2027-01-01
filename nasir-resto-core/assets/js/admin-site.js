/* Écrans du site : lignes à ordonner, choix de fichiers et aperçu. */
( function () {
	'use strict';

	var form = document.querySelector( '.nrs-edit form.nrs-card' ), dirty = false;

	function changed( node ) {
		node.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	/* Fichier de la médiathèque */
	function pick( button ) {
		var kind = button.dataset.pick;
		var frame = wp.media( { title: kind === 'video' ? 'Choisir une vidéo' : 'Choisir une image', button: { text: 'Utiliser ce fichier' }, library: { type: kind }, multiple: false } );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON(), input;
			if ( button.hasAttribute( 'data-submit' ) ) {
				button.form.elements.value.value = file.id;
				button.form.submit();
				return;
			}
			if ( kind === 'video' ) {
				input = button.parentNode.querySelector( 'input' );
				input.value = file.url;
			} else {
				var box = button.closest( '.nrs-image' );
				input = box.querySelector( 'input' );
				input.value = file.id;
				box.querySelector( 'img' ).src = file.sizes && file.sizes.medium ? file.sizes.medium.url : file.url;
				box.classList.add( 'has-image' );
				button.textContent = 'Changer l’image';
			}
			changed( input );
		} );
		frame.open();
		frame.content.mode( 'browse' );
	}

	var count = 1000;
	function add( box ) {
		var list = box.querySelector( '[data-list]' ), holder = document.createElement( list.tagName );
		holder.innerHTML = box.querySelector( 'template' ).innerHTML.replace( /__i__/g, String( count++ ) );
		var row = holder.querySelector( '[data-row]' ), choice = box.querySelector( '[data-choice]' );
		list.appendChild( row );
		if ( choice ) {
			var option = choice.selectedOptions[ 0 ];
			if ( ! option.hasAttribute( 'data-empty' ) ) {
				row.querySelector( '[data-label]' ).value = option.textContent;
				row.querySelector( '[data-url]' ).value = option.dataset.url;
				row.querySelector( '[data-page]' ).value = option.value;
				row.querySelector( '[data-url]' ).readOnly = option.value !== '0';
			}
		}
		row.querySelector( 'input[type=text]' ).focus();
		changed( row );
	}

	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) { return; }
		if ( b.dataset.confirm && ! window.confirm( b.dataset.confirm ) ) { e.preventDefault(); return; }
		if ( b.dataset.pick ) { pick( b ); return; }
		if ( b.hasAttribute( 'data-clear' ) ) {
			var box = b.closest( '.nrs-image' );
			box.querySelector( 'input' ).value = 0;
			box.classList.remove( 'has-image' );
			var choose = box.querySelector( '[data-pick]' );
			choose.textContent = 'Choisir une image';
			choose.focus();
			changed( box );
			return;
		}
		if ( b.hasAttribute( 'data-add' ) ) { add( b.closest( '[data-rows]' ) ); return; }
		var row = b.closest( '[data-row]' );
		if ( ! row ) { return; }
		var list = row.parentNode;
		if ( b.hasAttribute( 'data-up' ) && row.previousElementSibling ) {
			list.insertBefore( row, row.previousElementSibling );
		} else if ( b.hasAttribute( 'data-down' ) && row.nextElementSibling ) {
			list.insertBefore( row.nextElementSibling, row );
		} else if ( b.hasAttribute( 'data-remove' ) ) {
			var next = row.nextElementSibling || row.previousElementSibling;
			row.remove();
			( next ? next.querySelector( '[data-remove]' ) : list.closest( '[data-rows]' ).querySelector( '[data-add]' ) ).focus();
			changed( list );
			return;
		} else {
			return;
		}
		b.focus();
		changed( list );
	} );

	/* Prévenir avant de quitter avec des changements non enregistrés */
	document.addEventListener( 'input', function ( e ) {
		if ( e.target.closest( '.nrs-card, [data-rows]' ) && ! e.target.closest( '.nrs-new' ) && ! e.target.matches( '[data-choice]' ) ) { dirty = true; }
	} );
	document.addEventListener( 'submit', function () { dirty = false; } );
	window.addEventListener( 'beforeunload', function ( e ) { if ( dirty ) { e.preventDefault(); e.returnValue = ''; } } );

	/* Aperçu : la section est redessinée par le site avec les valeurs du formulaire, sans rien enregistrer. */
	var preview = document.querySelector( '[data-preview]' );
	if ( ! preview || ! form ) { return; }
	var screen = preview.querySelector( '.nrs-screen' ), frame = preview.querySelector( 'iframe' ), note = preview.querySelector( '[data-note]' );
	var id = preview.dataset.preview, text = note.textContent, width = 1280, timer, call = 0;

	function size() {
		var scale = Math.min( 1, screen.clientWidth / width );
		frame.style.width = width + 'px';
		frame.style.height = screen.clientHeight / scale + 'px';
		frame.style.transform = 'scale(' + scale + ')';
		frame.style.marginLeft = Math.max( 0, ( screen.clientWidth - width * scale ) / 2 ) + 'px';
	}
	function show() {
		var part = frame.contentDocument && frame.contentDocument.getElementById( id );
		if ( part ) { part.scrollIntoView( { behavior: 'instant', block: 'start' } ); }
	}
	function refresh() {
		var mine = ++call, data = new FormData( form );
		data.delete( 'nresto_site_action' );
		fetch( preview.dataset.url, { method: 'POST', body: data, credentials: 'same-origin' } ).then( function ( r ) {
			if ( ! r.ok ) { throw new Error( r.status ); }
			return r.text();
		} ).then( function ( html ) {
			if ( mine !== call ) { return; }
			var doc = frame.contentDocument, old = doc.getElementById( id ), fresh = new DOMParser().parseFromString( html, 'text/html' ).getElementById( id );
			note.textContent = fresh ? text : 'Cette section est masquée tant que son titre est vide.';
			if ( old && fresh ) {
				fresh = doc.importNode( fresh, true );
				old.replaceWith( fresh );
				fresh.dispatchEvent( new doc.defaultView.CustomEvent( 'nresto:section', { bubbles: true } ) );
			} else if ( old ) {
				old.style.opacity = '.3';
			}
		} ).catch( function () {
			if ( mine === call ) { note.textContent = 'L’aperçu n’a pas pu se charger. Vos changements restent dans le formulaire : enregistrez, puis ouvrez le site.'; }
		} );
	}
	form.addEventListener( 'input', function () {
		clearTimeout( timer );
		timer = setTimeout( refresh, 500 );
	} );
	frame.addEventListener( 'load', function () {
		show();
		frame.contentDocument.addEventListener( 'click', function ( e ) { if ( e.target.closest( 'a' ) && ! e.target.closest( '[data-embed]' ) ) { e.preventDefault(); } }, true );
	} );
	preview.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-width]' );
		if ( ! b ) { return; }
		width = Number( b.dataset.width );
		preview.querySelectorAll( '[data-width]' ).forEach( function ( x ) { x.setAttribute( 'aria-pressed', String( x === b ) ); } );
		size();
		setTimeout( show, 50 );
	} );
	window.addEventListener( 'resize', size );
	size();
	frame.src = preview.dataset.url;
}() );
