/* CheckShop settings: "Check connection" button. */
( function ( $ ) {
	'use strict';

	$( function () {
		var $btn = $( '#checkshop-verify-btn' );
		var $result = $( '#checkshop-verify-result' );

		$btn.on( 'click', function () {
			$btn.prop( 'disabled', true );
			$result.attr( 'class', 'is-loading' ).text( checkshopAdmin.checking );

			$.post( checkshopAdmin.ajaxUrl, {
				action: 'checkshop_verify_connection',
				nonce: checkshopAdmin.nonce
			} ).done( function ( response ) {
				var data = ( response && response.data ) || {};
				if ( response && response.success ) {
					$result.attr( 'class', 'is-success' ).text( data.message || '' );
					if ( data.warning ) {
						$result.append( $( '<span class="checkshop-warning"></span>' ).text( data.warning ) );
					}
				} else {
					$result.attr( 'class', 'is-error' ).text( data.message || checkshopAdmin.requestFail );
				}
			} ).fail( function ( xhr ) {
				var data = xhr && xhr.responseJSON && xhr.responseJSON.data;
				$result.attr( 'class', 'is-error' ).text( ( data && data.message ) || checkshopAdmin.requestFail );
			} ).always( function () {
				$btn.prop( 'disabled', false );
			} );
		} );
	} );
} )( jQuery );
