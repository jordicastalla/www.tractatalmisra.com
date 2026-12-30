/* La fletxa encesa que torna la pàgina dalt, i l'espurneig d'acer de la daga en clicar. */
( () => {
	const quiet = matchMedia( '(prefers-reduced-motion: reduce)' );
	const atzar = ( a, b ) => a + Math.random() * ( b - a );
	const capa = () => {
		const c = document.createElement( 'div' );
		c.className = 'amunt-vol';
		c.setAttribute( 'aria-hidden', 'true' );
		document.body.append( c );
		return c;
	};

	const boto = document.querySelector( '.amunt' );
	if ( boto ) {
		const mira = () => boto.classList.toggle( 'es-veu', scrollY > innerHeight * 1.5 );
		addEventListener( 'scroll', mira, { passive: true } );
		mira();

		const dispara = () => {
			const r = boto.getBoundingClientRect(), c = capa(), cos = document.createElement( 'div' );
			cos.className = 'amunt-vol__cos';
			cos.append( boto.querySelector( '.amunt__foc' ).cloneNode( true ), boto.querySelector( '.amunt__fletxa' ).cloneNode() );
			c.append( cos );
			const x = r.left + r.width / 2, ample = cos.offsetWidth, y = r.top - 58, lluny = -cos.offsetHeight - 60;
			const lloc = ( py, k ) => `translate(${ Math.min( x, innerWidth - ample * k / 2 ) - ample / 2 }px,${ py }px) scale(${ k })`;
			cos.animate( [
				{ transform: lloc( y, .55 ), easing: 'ease-out' },
				{ transform: lloc( y + 18, .62 ), offset: .2, easing: 'cubic-bezier(.5,0,.85,.6)' },
				{ transform: lloc( lluny, 1.1 ) },
			], { duration: 950, fill: 'both' } );
			cos.firstChild.animate( [ { transform: 'scale(.5,.3)' }, { transform: 'scale(.9,.6)', offset: .2 }, { transform: 'scale(1,1.35)' } ], { duration: 950, fill: 'both' } );
			// Espurnes: cada una bota quan la fletxa passa per la seua altura.
			for ( let i = 0; i < 30; i++ ) {
				const e = document.createElement( 'i' ), t = i / 29, py = ( y + 60 ) * ( 1 - t ), px = Math.min( x, innerWidth - ample / 2 ) + atzar( -16, 16 );
				e.style.setProperty( '--m', atzar( 5, 12 ) + 'px' );
				e.style.setProperty( '--c', [ '#d2501f', '#f2a23a', '#ffe7a3' ][ i % 3 ] );
				c.append( e );
				e.animate( [
					{ transform: `translate(${ px }px,${ py }px) scale(1)`, opacity: 1 },
					{ transform: `translate(${ px + atzar( -46, 30 ) }px,${ py + atzar( 50, 130 ) }px) scale(.2) rotate(${ atzar( -180, 180 ) }deg)`, opacity: 0 },
				], { duration: atzar( 450, 800 ), delay: 230 + 640 * Math.pow( t, .55 ), easing: 'ease-out' } );
			}
			boto.classList.add( 'es-dispara' );
			setTimeout( () => {
				c.remove();
				boto.classList.remove( 'es-dispara' );
			}, 1750 );
		};

		boto.addEventListener( 'click', ( e ) => {
			e.preventDefault();
			if ( boto.classList.contains( 'es-dispara' ) ) return;
			const suau = ! quiet.matches && 'animate' in boto;
			if ( suau ) dispara();
			setTimeout( () => {
				scrollTo( { top: 0, behavior: suau ? 'smooth' : 'instant' } );
				[ ...document.querySelectorAll( '.lloc-capcalera a, .lloc-capcalera button' ) ].find( ( x ) => x.offsetParent )?.focus( { preventScroll: true } );
			}, suau ? 230 : 0 );
		} );
	}

	const NS = 'http://www.w3.org/2000/svg';
	const daga = matchMedia( '(hover:hover) and (pointer:fine) and (prefers-contrast:no-preference)' );
	addEventListener( 'pointerdown', ( e ) => {
		if ( e.button || 'mouse' !== e.pointerType || ! daga.matches || quiet.matches ) return;
		const on = e.target instanceof Element ? e.target : null;
		if ( ! on || on.closest( '.amunt,#wpadminbar,input,textarea,select,video,iframe,[contenteditable]' ) || 'text' === getComputedStyle( on ).cursor ) return;
		const c = capa(), s = document.createElementNS( NS, 'svg' );
		( on.closest( 'dialog[open]' ) || document.body ).append( c );
		const dibuixa = ( d, color ) => {
			const p = document.createElementNS( NS, 'path' );
			p.setAttribute( 'd', d );
			p.setAttribute( 'fill', color );
			p.setAttribute( 'stroke', '#1e1915' );
			p.setAttribute( 'stroke-width', '1.6' );
			p.setAttribute( 'stroke-linejoin', 'round' );
			s.append( p );
			return p;
		};
		s.setAttribute( 'width', 1 );
		s.setAttribute( 'height', 1 );
		c.append( s );
		const lloc = `translate(${ e.clientX }px,${ e.clientY }px)`;
		const gir = atzar( -20, 20 );
		for ( let i = 0; i < 8; i++ ) {
			const a = i * 45 + atzar( -14, 14 ), l = atzar( 12, 22 );
			dibuixa( `M0-2.2L${ l } 0L0 2.2L-3 0Z`, i % 2 ? '#f2a23a' : '#fff6dc' ).animate( [
				{ transform: `${ lloc } rotate(${ a }deg) translateX(10px) scale(1)`, opacity: 1 },
				{ opacity: 1, offset: .6 },
				{ transform: `${ lloc } translateY(8px) rotate(${ a }deg) translateX(${ atzar( 34, 58 ) }px) scale(.35)`, opacity: 0 },
			], { duration: atzar( 300, 460 ), easing: 'cubic-bezier(.1,.7,.4,1)', fill: 'both' } );
		}
		dibuixa( 'M0-17L3.5-3.5L17 0L3.5 3.5L0 17L-3.5 3.5L-17 0L-3.5-3.5Z', '#fff6dc' ).animate( [
			{ transform: `${ lloc } rotate(${ gir }deg) scale(.2)`, opacity: 1 },
			{ transform: `${ lloc } rotate(${ gir + 25 }deg) scale(1.1)`, opacity: 1, offset: .35 },
			{ transform: `${ lloc } rotate(${ gir + 45 }deg) scale(0)`, opacity: 1 },
		], { duration: 300, easing: 'ease-out', fill: 'both' } );
		setTimeout( () => c.remove(), 500 );
	}, { passive: true } );
} )();
