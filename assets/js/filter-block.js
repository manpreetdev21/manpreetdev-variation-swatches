/**
 * Editor side of the Swatch Product Filter block. The front end is rendered in PHP.
 */
( function ( blocks, element, blockEditor, components, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var choices = window.MDVS_ATTRIBUTES || {};

	blocks.registerBlockType( 'mdvs/product-filter', {
		icon: 'art',
		description: __( 'Filter products by attribute with color, image and label swatches.', 'manpreetdev-variation-swatches' ),
		edit: function ( props ) {
			var attributes = props.attributes;
			var active = attributes.attribute ? attributes.attribute.split( ',' ) : [];

			function set( key ) {
				return function ( value ) {
					var next = {};
					next[ key ] = typeof value === 'boolean' ? ( value ? 'yes' : 'no' ) : value;
					props.setAttributes( next );
				};
			}
			function toggle( key, label ) {
				return el( components.ToggleControl, { key: key, label: label, checked: attributes[ key ] === 'yes', onChange: set( key ), __nextHasNoMarginBottom: true } );
			}

			var controls = el( blockEditor.InspectorControls, { key: 'controls' }, el(
				components.PanelBody,
				{ title: __( 'Filter settings', 'manpreetdev-variation-swatches' ) },
				el( 'fieldset', { style: { marginBottom: '16px' } },
					el( 'legend', null, __( 'Attributes', 'manpreetdev-variation-swatches' ) ),
					Object.keys( choices ).map( function ( slug ) {
						return el( components.CheckboxControl, {
							key: slug,
							label: choices[ slug ],
							checked: active.indexOf( slug ) !== -1,
							onChange: function ( on ) {
								props.setAttributes( { attribute: active.filter( function ( item ) {
									return item !== slug;
								} ).concat( on ? [ slug ] : [] ).join( ',' ) } );
							},
							__nextHasNoMarginBottom: true
						} );
					} )
				),
				el( components.SelectControl, {
					label: __( 'When several options are active', 'manpreetdev-variation-swatches' ),
					value: attributes.query_type,
					options: [
						{ value: 'and', label: __( 'Products must have all of them (AND)', 'manpreetdev-variation-swatches' ) },
						{ value: 'or', label: __( 'Products may have any of them (OR)', 'manpreetdev-variation-swatches' ) }
					],
					onChange: set( 'query_type' ),
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true
				} ),
				el( components.TextControl, { label: __( 'Title', 'manpreetdev-variation-swatches' ), value: attributes.title, onChange: set( 'title' ), __next40pxDefaultSize: true, __nextHasNoMarginBottom: true } ),
				toggle( 'ajax', __( 'Update products without reloading the page', 'manpreetdev-variation-swatches' ) ),
				toggle( 'counts', __( 'Show product counts', 'manpreetdev-variation-swatches' ) ),
				toggle( 'labels', __( 'Show names under color and image swatches', 'manpreetdev-variation-swatches' ) )
			) );

			return el( 'div', blockEditor.useBlockProps(), controls, el( components.Placeholder, {
				icon: 'art',
				label: __( 'Swatch Product Filter', 'manpreetdev-variation-swatches' ),
				instructions: active.length
					? active.map( function ( slug ) {
						return choices[ slug ] || slug;
					} ).join( ', ' )
					: __( 'Choose at least one attribute in the block settings.', 'manpreetdev-variation-swatches' )
			} ) );
		},
		save: function () {
			return null;
		}
	} );
}( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n ) );
