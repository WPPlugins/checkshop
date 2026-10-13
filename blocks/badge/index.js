/**
 * Editor side of the "CheckShop trust mark" block.
 *
 * Plain script, no build step. The block is rendered on the server; in the
 * editor it shows a placeholder because the mark is drawn by the CheckShop
 * loader on the live site.
 */
( function ( blocks, element, i18n, blockEditor ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'checkshop/badge', {
		edit: function () {
			var blockProps = blockEditor.useBlockProps( {
				className: 'checkshop-badge-placeholder',
				style: {
					padding: '16px',
					border: '1px dashed #e5e7eb',
					borderRadius: '12px',
					color: '#4b5563',
					textAlign: 'center'
				}
			} );
			return el(
				'div',
				blockProps,
				el( 'strong', { style: { color: '#0f172a' } }, __( 'CheckShop trust mark', 'checkshop' ) ),
				el( 'br' ),
				__( 'Your trust mark appears here on the live site.', 'checkshop' )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.i18n, window.wp.blockEditor );
