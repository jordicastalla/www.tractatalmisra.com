/* Filtres instantanis de l'elenc i la cartelleria. */
( () => {
	const caixa = document.querySelector( '.filtres' );
	const llista = document.querySelector( ':is(.elenc, .cartells) .wp-block-post-template' );
	if ( ! caixa || ! llista ) return;
	const fitxes = [ ...llista.children ];
	const compte = caixa.querySelector( '.filtres__compte' );
	const autoria = caixa.querySelector( '[data-autoria]' );
	const historics = caixa.querySelector( '[data-historics]' );
	let filtre = '';

	const aplica = () => {
		let n = 0;
		fitxes.forEach( ( f ) => {
			const c = f.classList;
			const titol = c.contains( 'elenc__grup' );
			const veu = ( ! filtre || c.contains( filtre ) ) && ( ! autoria?.value || c.contains( autoria.value ) );
			const vell = c.contains( 'estat-historic' );
			c.add( 'filtrat' );
			c.toggle( 'es-visible', vell && !! historics?.checked );
			f.hidden = ! veu;
			if ( veu && ! titol && ( ! vell || historics?.checked ) ) n++;
		} );
		compte.textContent = n ? ( n === 1 ? compte.dataset.una : compte.dataset.mes.replace( '%d', n ) ) : compte.dataset.res;
	};

	caixa.addEventListener( 'click', ( e ) => {
		const b = e.target.closest( '[data-filtre]' );
		if ( ! b ) return;
		filtre = b.dataset.filtre;
		caixa.querySelectorAll( '[data-filtre]' ).forEach( ( x ) => x.setAttribute( 'aria-pressed', x === b ) );
		aplica();
	} );
	caixa.addEventListener( 'change', aplica );
	aplica();
} )();
