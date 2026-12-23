/* Previsualització dels blocs del Tractat en l'editor. Sense compilació. */
( function ( blocks, element, SSR, be, comp, i18n ) {
	const el = element.createElement;
	const __ = i18n.__;
	const Render = SSR.default || SSR;

	const controls = {
		'tractat/sincronitzat': ( p ) =>
			el( comp.TextControl, {
				label: __( 'Nom curt (slug) del patró', 'tractat-core' ),
				value: p.attributes.slug,
				onChange: ( slug ) => p.setAttributes( { slug } ),
			} ),
		'tractat/formulari': ( p ) =>
			el( comp.SelectControl, {
				label: __( 'Tipus de formulari', 'tractat-core' ),
				value: p.attributes.tipus,
				options: [
					{ label: __( 'Contacte', 'tractat-core' ), value: 'contacte' },
					{ label: __( 'Sol·licitud de soci/a', 'tractat-core' ), value: 'soci' },
				],
				onChange: ( tipus ) => p.setAttributes( { tipus } ),
			} ),
		'tractat/mapa': ( p ) =>
			el( comp.SelectControl, {
				label: __( 'Lloc', 'tractat-core' ),
				value: p.attributes.lloc,
				options: [
					{ label: __( 'El Camp de Mirra', 'tractat-core' ), value: 'poble' },
					{ label: __( 'Centre d\'Interpretació', 'tractat-core' ), value: 'museu' },
				],
				onChange: ( lloc ) => p.setAttributes( { lloc } ),
			} ),
	};

	[ 'tractat/sincronitzat', 'tractat/mapa-web', 'tractat/formulari', 'tractat/mapa' ].forEach( ( nom ) => {
		blocks.registerBlockType( nom, {
			edit( props ) {
				const control = controls[ nom ];
				return el(
					'div',
					be.useBlockProps(),
					control && el( be.InspectorControls, null, el( comp.PanelBody, { title: __( 'Opcions', 'tractat-core' ) }, control( props ) ) ),
					el( comp.Disabled, null, el( Render, { block: nom, attributes: props.attributes } ) )
				);
			},
			save: () => null,
		} );
	} );
} )( window.wp.blocks, window.wp.element, window.wp.serverSideRender, window.wp.blockEditor, window.wp.components, window.wp.i18n );
