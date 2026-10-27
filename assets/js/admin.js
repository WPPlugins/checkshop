/* CheckShop settings: "Check connection" button and the live trust mark preview. */
( function ( $ ) {
	'use strict';

	var cfg = window.checkshopAdmin || {};

	// What the preview loader reported: "basic" (Free plan), "full" (paid),
	// "error" (no trust mark for the domain) or "" (not known yet).
	var tier = '';
	// Plan from "Check connection", e.g. "FREE" or "PRO".
	var plan = '';
	var updateNote = function () {};
	// Settings changed before the loader was listening: redraw once it answers.
	var redraw = null;
	var loaderReady = false;
	var missedChange = false;

	// Listen right away: the loader may answer before the page is ready.
	document.addEventListener( 'checkshop:preview-status', function ( e ) {
		var detail = ( e && e.detail ) || {};
		tier = detail.ok ? String( detail.tier || '' ) : 'error';
		loaderReady = true;
		if ( missedChange && redraw ) {
			missedChange = false;
			redraw();
			return;
		}
		updateNote();
	} );

	function initPreview() {
		var $preview = $( '#checkshop-preview' );
		if ( ! $preview.length ) {
			return;
		}

		var $note = $( '#checkshop-preview-note' );
		var $variant = $( '#checkshop_badge_variant' );
		var $size = $( '#checkshop_badge_size' );
		var $dismissable = $( '#checkshop_badge_dismissable' );
		var $theme = $( '#checkshop_badge_theme' );
		var $position = $( '#checkshop_badge_position' );
		var $enabled = $( '#checkshop_badge_enabled' );
		var $domain = $( '#checkshop_shop_domain' );
		var overlays = cfg.overlays || [];

		var loaderTag = document.getElementById( 'checkshop-badge-preview-js' );
		if ( loaderTag && loaderTag.getAttribute( 'data-preview-tier' ) ) {
			tier = loaderTag.getAttribute( 'data-preview-tier' );
			loaderReady = true;
		}

		function look() {
			return {
				variant: $variant.val() || 'card',
				dismissable: $dismissable.is( ':checked' ),
				size: $size.val() || 'md',
				theme: $theme.val() || 'light',
				side: /left/.test( $position.val() || '' ) ? 'left' : 'right',
				shop: $.trim( $domain.val() || '' ) || cfg.siteDomain || ''
			};
		}

		function addLine( text, withLink ) {
			var $line = $( '<span class="checkshop-preview-line"></span>' ).text( text );
			if ( withLink && cfg.pricingUrl ) {
				$line.append( ' ' ).append(
					$( '<a target="_blank" rel="noopener noreferrer"></a>' )
						.attr( 'href', cfg.pricingUrl )
						.text( cfg.pricingLink || '' )
				);
			}
			$note.append( $line );
		}

		updateNote = function () {
			var current = look();
			var paidLook = 'card' !== current.variant || 'light' !== current.theme;
			var isFree = 'basic' === tier || 'FREE' === plan;

			$note.empty();
			if ( 'error' === tier ) {
				addLine( cfg.noteNotFound || '', false );
			} else if ( paidLook && isFree ) {
				addLine( cfg.noteFree || '', true );
			} else if ( paidLook && 'full' !== tier ) {
				addLine( cfg.noteGeneral || '', true );
			}
			if ( -1 !== $.inArray( current.variant, overlays ) && ! $enabled.is( ':checked' ) ) {
				addLine( cfg.noteOverlay || '', false );
			}
			$note.prop( 'hidden', $note.is( ':empty' ) );
		};

		redraw = function () {
			var detail = look();
			if ( ! loaderReady ) {
				missedChange = true;
			}
			try {
				document.dispatchEvent( new CustomEvent( 'checkshop:preview', { detail: detail } ) );
			} catch ( err ) {
				// Very old browser: the preview keeps the saved look.
			}
			updateNote();
		};

		// Style is a selectWoo field, which fires jQuery change events.
		$variant.add( $dismissable ).add( $size ).add( $theme ).add( $position ).add( $enabled ).add( $domain ).on( 'change', redraw );
		updateNote();
	}

	$( function () {
		initPreview();

		var $btn = $( '#checkshop-verify-btn' );
		var $result = $( '#checkshop-verify-result' );

		$btn.on( 'click', function () {
			$btn.prop( 'disabled', true );
			$result.attr( 'class', 'is-loading' ).text( cfg.checking );

			$.post( cfg.ajaxUrl, {
				action: 'checkshop_verify_connection',
				nonce: cfg.nonce
			} ).done( function ( response ) {
				var data = ( response && response.data ) || {};
				if ( response && response.success ) {
					$result.attr( 'class', 'is-success' ).text( data.message || '' );
					if ( data.warning ) {
						$result.append( $( '<span class="checkshop-warning"></span>' ).text( data.warning ) );
					} else if ( data.plan ) {
						// Only when the key belongs to the previewed shop.
						plan = String( data.plan );
						updateNote();
					}
				} else {
					$result.attr( 'class', 'is-error' ).text( data.message || cfg.requestFail );
				}
			} ).fail( function ( xhr ) {
				var data = xhr && xhr.responseJSON && xhr.responseJSON.data;
				$result.attr( 'class', 'is-error' ).text( ( data && data.message ) || cfg.requestFail );
			} ).always( function () {
				$btn.prop( 'disabled', false );
			} );
		} );
	} );
} )( jQuery );
