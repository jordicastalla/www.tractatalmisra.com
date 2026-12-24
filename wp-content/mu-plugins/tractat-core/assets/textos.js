/* El Tractat → Textos i imatges: tria d'imatges de la Galeria i avís de canvis sense desar. */
( () => {
	const formulari = document.getElementById( 'tt-formulari' );
	const tria = document.getElementById( 'tt-que' );
	if ( ! formulari ) {
		return;
	}
	let pendent = false;
	const marca = () => {
		pendent = true;
		formulari.querySelector( '.tt-pendent' ).hidden = false;
	};
	formulari.addEventListener( 'input', marca );
	// Només s'envien les caselles que han canviat: una pàgina amb moltes fotos podria passar el límit de PHP.
	const caselles = [ ...formulari.querySelectorAll( '[name^="t["],[name^="f["]' ) ];
	const originals = new Map( caselles.map( ( c ) => [ c, c.value ] ) );
	formulari.addEventListener( 'submit', () => {
		pendent = false;
		caselles.forEach( ( c ) => {
			c.disabled = c.value === originals.get( c );
		} );
	} );
	window.addEventListener( 'pageshow', () => caselles.forEach( ( c ) => {
		c.disabled = false;
	} ) );
	window.addEventListener( 'beforeunload', ( e ) => {
		if ( pendent ) {
			e.preventDefault();
		}
	} );
	tria.addEventListener( 'change', () => tria.form.requestSubmit() );

	formulari.addEventListener( 'click', ( e ) => {
		const boto = e.target.closest( '.tt-imatge button' );
		if ( ! boto ) {
			return;
		}
		const caixa = boto.parentElement;
		if ( boto.classList.contains( 'tt-lleva' ) ) {
			caixa.querySelector( 'input' ).value = '0';
			caixa.classList.add( 'es-buida' );
			caixa.classList.remove( 'es-nova' );
			marca();
			return;
		}
		const marc = wp.media( {
			title: tractatTextos.tria,
			button: { text: tractatTextos.posa },
			library: { type: 'image' },
			multiple: false,
		} );
		marc.on( 'select', () => {
			const foto = marc.state().get( 'selection' ).first().toJSON();
			caixa.querySelector( 'input' ).value = foto.id;
			caixa.querySelector( 'img' ).src = ( foto.sizes?.medium || foto ).url;
			caixa.dataset.avis = tractatTextos.nova;
			caixa.classList.add( 'es-nova' );
			caixa.classList.remove( 'es-buida' );
			const alt = caixa.closest( '.tt-bloc' ).querySelector( '.tt-camp--alt input' );
			if ( alt && foto.alt ) {
				alt.value = foto.alt;
			}
			marca();
		} );
		marc.open();
	} );
} )();
