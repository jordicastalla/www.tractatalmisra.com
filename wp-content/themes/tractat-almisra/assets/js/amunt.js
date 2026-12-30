/* Botó per a tornar dalt: ix quan ja s'ha baixat un bon tros. */
( () => {
	const boto = document.querySelector( '.amunt' );
	if ( ! boto ) return;
	const mira = () => boto.classList.toggle( 'es-veu', scrollY > innerHeight * 1.5 );
	addEventListener( 'scroll', mira, { passive: true } );
	mira();
	boto.addEventListener( 'click', ( e ) => {
		e.preventDefault();
		scrollTo( { top: 0, behavior: matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'instant' : 'smooth' } );
		[ ...document.querySelectorAll( '.lloc-capcalera a, .lloc-capcalera button' ) ].find( ( x ) => x.offsetParent )?.focus( { preventScroll: true } );
	} );
} )();
