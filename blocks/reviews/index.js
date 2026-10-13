/**
 * Editor side of the "CheckShop reviews" block.
 *
 * Plain script, no build step. The block is rendered on the server; in the
 * editor it shows a placeholder with the chosen settings, because the
 * reviews are drawn by the CheckShop loader on the live site.
 */
( function ( blocks, element, i18n, blockEditor, components ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var sprintf = i18n.sprintf;
	var _n = i18n._n;

	blocks.registerBlockType( 'checkshop/reviews', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( {
				className: 'checkshop-reviews-placeholder',
				style: {
					padding: '16px',
					border: '1px dashed #e5e7eb',
					borderRadius: '12px',
					color: '#4b5563',
					textAlign: 'center',
					background: 'dark' === a.theme ? '#111827' : undefined
				}
			} );

			var controls = el(
				blockEditor.InspectorControls,
				{},
				el(
					components.PanelBody,
					{ title: __( 'Reviews', 'checkshop' ) },
					el( components.TextControl, {
						label: __( 'Title', 'checkshop' ),
						help: __( 'Leave empty to use CheckShop\'s own title in your visitor\'s language.', 'checkshop' ),
						value: a.title || '',
						onChange: function ( value ) {
							set( { title: value } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true
					} ),
					el( components.RangeControl, {
						label: __( 'Number of reviews', 'checkshop' ),
						min: 1,
						max: 12,
						value: a.limit,
						onChange: function ( value ) {
							set( { limit: value || 3 } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true
					} ),
					el( components.SelectControl, {
						label: __( 'Minimum rating', 'checkshop' ),
						value: String( a.minRating ),
						options: [ 5, 4, 3, 2, 1 ].map( function ( n ) {
							/* translators: %d: number of stars */
							return { value: String( n ), label: sprintf( _n( '%d star', '%d stars', n, 'checkshop' ), n ) };
						} ),
						onChange: function ( value ) {
							set( { minRating: parseInt( value, 10 ) || 4 } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true
					} ),
					el( components.SelectControl, {
						label: __( 'Theme', 'checkshop' ),
						value: a.theme,
						options: [
							{ value: 'light', label: __( 'Light', 'checkshop' ) },
							{ value: 'dark', label: __( 'Dark', 'checkshop' ) }
						],
						onChange: function ( value ) {
							set( { theme: value } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true
					} ),
					el( components.ToggleControl, {
						label: __( 'Compact (shorter review texts)', 'checkshop' ),
						checked: !! a.compact,
						onChange: function ( value ) {
							set( { compact: value } );
						},
						__nextHasNoMarginBottom: true
					} )
				)
			);

			return el(
				element.Fragment,
				{},
				controls,
				el(
					'div',
					blockProps,
					el( 'strong', { style: { color: 'dark' === a.theme ? '#f9fafb' : '#0f172a' } }, a.title || __( 'CheckShop reviews', 'checkshop' ) ),
					el( 'br' ),
					el(
						'span',
						{ style: { color: 'dark' === a.theme ? '#d1d5db' : undefined } },
						sprintf(
							/* translators: 1: number of reviews, 2: minimum number of stars */
							__( 'Your latest %1$d reviews with %2$d or more stars appear here on the live site.', 'checkshop' ),
							a.limit,
							a.minRating
						)
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor, window.wp.components );
