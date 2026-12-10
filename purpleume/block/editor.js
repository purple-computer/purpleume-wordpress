// The block in the editor: a box with the room name. Plain JavaScript with the
// editor's globals, so there is nothing to build. The page itself is rendered
// on the server (render.php).
( function ( wp ) {
	const { createElement: el } = wp.element;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, Placeholder, TextControl } = wp.components;
	const { __ } = wp.i18n;

	const VALID = /^[A-Za-z0-9_.:-]{1,128}$/;

	wp.blocks.registerBlockType( 'purpleume/room', {
		edit( { attributes, setAttributes } ) {
			const room = attributes.room;
			const field = el( TextControl, {
				label: __( 'Room name', 'purpleume' ),
				value: room,
				onChange: ( value ) => setAttributes( { room: value.trim() } ),
				help: VALID.test( room )
					? __( 'Everyone on a page with this room name meets in the same room.', 'purpleume' )
					: __( 'Use 1 to 128 letters, digits and _ . : -', 'purpleume' ),
				__next40pxDefaultSize: true,
				__nextHasNoMarginBottom: true,
			} );
			return el(
				'div',
				useBlockProps(),
				el( InspectorControls, null, el( PanelBody, { title: __( 'Room', 'purpleume' ) }, field ) ),
				el(
					Placeholder,
					{
						icon: 'video-alt2',
						label: __( 'purpleUMe Video Room', 'purpleume' ),
						instructions: __( 'Visitors see the call here when they are logged in.', 'purpleume' ),
					},
					field
				)
			);
		},
		save: () => null,
	} );
} )( window.wp );
