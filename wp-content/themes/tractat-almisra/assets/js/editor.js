/* Vista prèvia dels blocs del tema en l'editor del lloc. Sense compilació. */
( function ( blocks, element, SSR, be, comp, i18n ) {
	const el = element.createElement;
	const __ = i18n.__;
	const Render = SSR.default || SSR;
	const tria = ( etiqueta, clau, opcions ) => ( p ) =>
		el( comp.SelectControl, { label: etiqueta, value: p.attributes[ clau ], options: opcions, onChange: ( v ) => p.setAttributes( { [ clau ]: v } ) } );
	const controls = {
		'tractat/menu': tria( __( 'Part del menú', 'tractat-almisra' ), 'part', [
			{ label: __( 'Primera mitat', 'tractat-almisra' ), value: 'esquerra' },
			{ label: __( 'Segona mitat', 'tractat-almisra' ), value: 'dreta' },
			{ label: __( 'Botó i calaix mòbil', 'tractat-almisra' ), value: 'mobil' },
			{ label: __( 'Llista sencera', 'tractat-almisra' ), value: 'llista' },
		] ),
		'tractat/filtres': tria( __( 'Arxiu', 'tractat-almisra' ), 'tipus', [
			{ label: __( 'Cartelleria', 'tractat-almisra' ), value: 'cartell' },
			{ label: __( 'Elenc', 'tractat-almisra' ), value: 'actor' },
		] ),
	};
	const buit = {
		'tractat/molles': __( 'Molles de pa', 'tractat-almisra' ),
	};
	[ 'tractat/menu', 'tractat/molles', 'tractat/filtres', 'tractat/xarxes', 'tractat/manetes' ].forEach( ( nom ) => {
		blocks.registerBlockType( nom, {
			edit( props ) {
				return el(
					'div',
					be.useBlockProps(),
					controls[ nom ] && el( be.InspectorControls, null, el( comp.PanelBody, { title: __( 'Opcions', 'tractat-almisra' ) }, controls[ nom ]( props ) ) ),
					buit[ nom ] ? el( 'p', { className: 'molles' }, buit[ nom ] ) : el( comp.Disabled, null, el( Render, { block: nom, attributes: props.attributes } ) )
				);
			},
			save: () => null,
		} );
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.blockEditor, window.wp.components, window.wp.i18n );
