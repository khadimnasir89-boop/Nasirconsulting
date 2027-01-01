/* Le lecteur YouTube ou Vimeo n'est chargé qu'au clic. Sans script, le lien ouvre la vidéo dans un nouvel onglet. */
document.addEventListener( 'click', function ( e ) {
	var link = e.target.closest( '.nresto-video a[data-embed]' );
	if ( ! link || e.ctrlKey || e.metaKey || e.shiftKey ) { return; }
	e.preventDefault();
	var frame = document.createElement( 'iframe' );
	frame.src = link.dataset.embed;
	frame.title = link.dataset.title;
	frame.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
	frame.allowFullscreen = true;
	frame.referrerPolicy = 'strict-origin-when-cross-origin';
	link.replaceWith( frame );
	frame.focus();
} );
