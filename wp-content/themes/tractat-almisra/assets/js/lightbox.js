/* Visor d'imatges amb <dialog>. Funciona amb teclat, ratolí i lliscant el dit. */
( () => {
	const T = window.tractatText || {};
	let visor, img, peu, compte, passa, grup, i;

	const crea = () => {
		visor = document.createElement( 'dialog' );
		visor.className = 'visor';
		visor.setAttribute( 'aria-label', T.visor );
		visor.innerHTML = '<div class="visor__barra"><span class="visor__compte" aria-live="polite"></span><div class="visor__passa"><button type="button" data-pas="-1"></button><button type="button" data-pas="1"></button></div><button type="button" data-tanca></button></div><div class="visor__marc"><img alt=""></div><p class="visor__peu"></p>';
		img = visor.querySelector( 'img' );
		peu = visor.querySelector( '.visor__peu' );
		compte = visor.querySelector( '.visor__compte' );
		passa = visor.querySelector( '.visor__passa' );
		visor.querySelector( '[data-pas="-1"]' ).textContent = T.anterior;
		visor.querySelector( '[data-pas="1"]' ).textContent = T.seguent;
		visor.querySelector( '[data-tanca]' ).textContent = T.tanca;
		visor.addEventListener( 'click', ( e ) => {
			const b = e.target.closest( '[data-pas]' );
			if ( b ) mostra( i + Number( b.dataset.pas ) );
			else if ( e.target.closest( '[data-tanca]' ) || e.target.matches( '.visor__marc' ) ) visor.close();
		} );
		visor.addEventListener( 'keydown', ( e ) => {
			if ( e.key === 'ArrowLeft' ) mostra( i - 1 );
			if ( e.key === 'ArrowRight' ) mostra( i + 1 );
		} );
		let x = null;
		visor.addEventListener( 'pointerdown', ( e ) => ( x = e.pointerType === 'touch' ? e.clientX : null ) );
		visor.addEventListener( 'pointerup', ( e ) => {
			if ( x !== null && Math.abs( e.clientX - x ) > 60 && ( window.visualViewport?.scale ?? 1 ) === 1 ) mostra( i + ( e.clientX < x ? 1 : -1 ) );
			x = null;
		} );
		visor.addEventListener( 'close', () => {
			img.removeAttribute( 'src' );
			grup[ i ].focus();
		} );
		document.body.append( visor );
	};

	const mostra = ( n ) => {
		i = ( n + grup.length ) % grup.length;
		const a = grup[ i ];
		const mini = a.querySelector( 'img' );
		img.src = a.dataset.gran;
		img.alt = mini?.alt || '';
		peu.textContent = a.dataset.peu || a.closest( 'figure' )?.querySelector( 'figcaption' )?.textContent || mini?.alt || '';
		passa.hidden = grup.length < 2;
		compte.textContent = grup.length < 2 ? '' : T.compte.replace( '%1$s', i + 1 ).replace( '%2$s', grup.length );
		if ( grup.length > 1 ) new Image().src = grup[ ( i + 1 ) % grup.length ].dataset.gran;
	};

	document.addEventListener( 'click', ( e ) => {
		const a = e.target.closest( 'a[data-gran]' );
		if ( ! a || e.ctrlKey || e.metaKey || e.shiftKey ) return;
		e.preventDefault();
		if ( ! visor ) crea();
		// El grup és la galeria o la graella on està la imatge, sense les que el filtre amaga.
		const caixa = a.closest( '.wp-block-gallery, .cartells' );
		grup = caixa ? [ ...caixa.querySelectorAll( 'a[data-gran]' ) ].filter( ( x ) => ! x.closest( '[hidden]' ) ) : [ a ];
		mostra( grup.indexOf( a ) );
		visor.showModal();
	} );
} )();
