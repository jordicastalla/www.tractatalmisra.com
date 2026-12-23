/* Vídeos i mapes sota demanda. */
document.querySelectorAll( '.tractat-mapa__boto' ).forEach( ( b ) => ( b.hidden = false ) );
document.addEventListener( 'click', ( e ) => {
	const boto = e.target.closest( '.tractat-video__boto, .tractat-mapa__boto' );
	if ( ! boto || e.ctrlKey || e.metaKey || e.shiftKey ) return;
	e.preventDefault();
	const caixa = boto.closest( '[data-marc]' );
	const marc = document.createElement( 'iframe' );
	marc.src = caixa.dataset.marc;
	marc.title = caixa.dataset.titol;
	marc.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
	marc.allowFullscreen = true;
	marc.referrerPolicy = 'strict-origin-when-cross-origin';
	caixa.classList.add( 'es-obert' );
	caixa.replaceChildren( marc );
	marc.focus();
} );
