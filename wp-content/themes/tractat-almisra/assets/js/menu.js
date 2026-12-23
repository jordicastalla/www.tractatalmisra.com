/* Menú: submenús amb teclat i toc, i calaix mòbil. */
( () => {
	const obri = document.querySelector( '.menu-obri' );
	const calaix = document.getElementById( 'menu-mobil' );
	if ( obri && calaix ) {
		obri.addEventListener( 'click', () => calaix.showModal() );
		calaix.addEventListener( 'click', ( e ) => {
			if ( e.target === calaix || e.target.closest( '.menu-tanca' ) ) calaix.close();
		} );
		matchMedia( '(min-width: 68rem)' ).addEventListener( 'change', ( e ) => e.matches && calaix.close() );
	}

	const grups = [ ...document.querySelectorAll( '.menu .te-fills' ) ];
	const posa = ( li, obert ) => {
		li.classList.toggle( 'es-obert', obert );
		li.querySelector( 'button' ).setAttribute( 'aria-expanded', obert );
	};
	grups.forEach( ( li ) => {
		li.querySelector( 'button' ).addEventListener( 'click', () => {
			const obert = li.classList.contains( 'es-obert' );
			grups.forEach( ( g ) => posa( g, g === li && ! obert ) );
		} );
		li.addEventListener( 'focusout', ( e ) => li.contains( e.relatedTarget ) || posa( li, false ) );
	} );
	document.addEventListener( 'keydown', ( e ) => {
		const li = e.key === 'Escape' && grups.find( ( g ) => g.classList.contains( 'es-obert' ) );
		if ( li ) {
			posa( li, false );
			li.querySelector( 'button' ).focus();
		}
	} );
	document.addEventListener( 'click', ( e ) => e.target.closest( '.te-fills' ) || grups.forEach( ( g ) => posa( g, false ) ) );
} )();
