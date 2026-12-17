/**
 * Swatches in product lists: image and price preview, and add to cart for a complete selection.
 */
( function ( $, window, document ) {
	'use strict';

	var MDVS = window.MDVS;
	if ( ! MDVS ) {
		return;
	}

	function endpoint( name ) {
		return MDVS.ajax.replace( '%%endpoint%%', name );
	}

	function state( box ) {
		var data = $( box ).data( 'mdvsState' );
		if ( ! data ) {
			var $card = $( box ).closest( 'li.product, .wc-block-product, .product, li, .mdvs-card' );
			var $button = $card.find( 'a.add_to_cart_button, a.product_type_variable, .wp-block-button__link' ).not( '.mdvs-archive *' ).first();
			var $image = $card.find( 'img' ).not( '.mdvs-archive img' ).first();
			var $price = $card.find( '.price, .wc-block-components-product-price' ).not( '.mdvs-archive *' ).first();
			data = {
				matrix: MDVS.matrix( box ),
				chosen: {},
				request: null,
				$button: $button,
				buttonText: $button.text(),
				buttonHref: $button.attr( 'href' ),
				buttonLabel: $button.attr( 'aria-label' ),
				$image: $image,
				image: { src: $image.attr( 'src' ), srcset: $image.attr( 'srcset' ), sizes: $image.attr( 'sizes' ) },
				$price: $price,
				priceHtml: $price.html()
			};
			$( box ).data( 'mdvsState', data );
		}
		return data;
	}

	function setImage( data, image ) {
		[ 'src', 'srcset', 'sizes' ].forEach( function ( name ) {
			if ( image[ name ] ) {
				data.$image.attr( name, image[ name ] );
			} else {
				data.$image.removeAttr( name );
			}
		} );
	}

	function setButton( data, href, text, ready ) {
		data.$button.attr( 'href', href ).toggleClass( 'mdvs-ready', ready );
		if ( data.$button.text() !== text ) {
			data.$button.text( text );
		}
		if ( ready ) {
			data.$button.removeAttr( 'aria-label' );
		} else if ( data.buttonLabel ) {
			data.$button.attr( 'aria-label', data.buttonLabel );
		}
	}

	function selectionUrl( box, data ) {
		var url = new URL( box.getAttribute( 'data-link' ), window.location.href );
		Object.keys( data.chosen ).forEach( function ( key ) {
			if ( data.chosen[ key ] ) {
				url.searchParams.set( key, data.chosen[ key ] );
			}
		} );
		return url.href;
	}

	function message( box, text ) {
		$( box ).find( '.mdvs-archive-message' ).text( text );
	}

	function update( box ) {
		var data = state( box );
		var matrix = data.matrix;
		if ( ! matrix ) {
			return;
		}
		var picked = matrix.a.filter( function ( key ) {
			return data.chosen[ key ];
		} );
		var complete = picked.length === matrix.a.length;
		var names = [];

		$( box ).find( '.mdvs-group' ).each( function () {
			MDVS.paint( this, matrix, data.chosen );
			if ( this.getAttribute( 'data-show-name' ) === '1' && MDVS.selectedName( this ) ) {
				names.push( MDVS.selectedName( this ) );
			}
		} );
		$( box ).find( '.mdvs-archive-names' ).text( names.join( ', ' ) );
		$( box ).find( '.mdvs-clear' ).prop( 'hidden', ! picked.length );
		message( box, '' );

		// Image: when all matching variations share one.
		var rows = MDVS.rows( matrix, data.chosen );
		var images = {};
		rows.forEach( function ( row ) {
			images[ row[ 5 ] ] = true;
		} );
		var image = Object.keys( images ).length === 1 && matrix.i && matrix.i[ Object.keys( images )[ 0 ] ];
		setImage( data, picked.length && image ? { src: image[ 0 ], srcset: image[ 1 ], sizes: image[ 2 ] } : data.image );

		if ( data.request ) {
			data.request.abort();
			data.request = null;
		}
		data.$price.html( data.priceHtml );
		// The known stock decides at once; the reply below corrects the button, and the server checks every add to cart.
		var ready = complete && MDVS.cart && rows.length > 0 && rows.every( function ( row ) {
			return row[ 2 ];
		} );
		setButton( data, picked.length ? selectionUrl( box, data ) : data.buttonHref, ready ? MDVS.button : data.buttonText, !! ready );
		if ( complete ) {
			loadVariation( box, data );
		}
	}

	/** Ask WooCommerce for the variation; nothing is sent until the selection is complete. */
	function loadVariation( box, data ) {
		$( box ).addClass( 'is-loading' );
		var request = $.post( endpoint( 'get_variation' ), $.extend( { product_id: box.getAttribute( 'data-product' ) }, data.chosen ) );
		data.request = request;
		request.done( function ( variation ) {
			var buyable = variation && variation.variation_is_visible && variation.is_purchasable && variation.is_in_stock && MDVS.cart;
			setButton( data, selectionUrl( box, data ), buyable ? MDVS.button : data.buttonText, !! buyable );
			if ( ! variation || ! variation.variation_is_visible ) {
				message( box, MDVS.i18n.noMatch );
				return;
			}
			if ( variation.price_html ) {
				data.$price.html( $( '<div>' ).html( variation.price_html ).find( '.price' ).html() || variation.price_html );
			}
			if ( ! variation.is_purchasable || ! variation.is_in_stock ) {
				message( box, $( '<div>' ).html( variation.availability_html ).text().trim() || MDVS.i18n.noMatch );
			}
			$( document.body ).trigger( 'mdvs_archive_variation', [ variation, box ] );
		} ).fail( function ( xhr, status ) {
			if ( status !== 'abort' ) {
				MDVS.warn( 'get_variation failed', xhr );
				message( box, MDVS.i18n.error );
			}
		} ).always( function () {
			if ( data.request === request ) {
				data.request = null;
				$( box ).removeClass( 'is-loading' );
			}
		} );
	}

	function addToCart( box, data, retried ) {
		var $button = data.$button;
		var payload = {
			product_id: box.getAttribute( 'data-product' ),
			attributes: data.chosen,
			quantity: $button.attr( 'data-quantity' ) || 1,
			nonce: MDVS.nonce
		};
		$button.removeClass( 'added' ).addClass( 'loading' );
		if ( ! retried ) {
			$( document.body ).trigger( 'adding_to_cart', [ $button, payload ] );
		}
		$.post( endpoint( 'mdvs_add_to_cart' ), payload ).done( function ( response ) {
			$button.removeClass( 'loading' );
			if ( ! response || response.success === false ) {
				message( box, response && response.data && response.data.message || MDVS.i18n.error );
				return;
			}
			if ( MDVS.redirect ) {
				window.location = MDVS.redirect;
				return;
			}
			$( document.body ).trigger( 'added_to_cart', [ response.fragments, response.cart_hash, $button ] );
			// Block themes keep their mini cart in sync through this event.
			document.body.dispatchEvent( new CustomEvent( 'wc-blocks_added_to_cart', { bubbles: true, detail: { preserveCartData: false } } ) );
		} ).fail( function ( xhr ) {
			var fresh = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.nonce;
			if ( fresh && ! retried ) {
				// The page came from a cache and its nonce expired.
				MDVS.nonce = fresh;
				addToCart( box, data, true );
				return;
			}
			$button.removeClass( 'loading' );
			MDVS.warn( 'Add to cart failed', xhr );
			message( box, MDVS.i18n.error );
		} );
	}

	$( document ).on( 'mdvs:pick', '.mdvs-archive .mdvs-group', function ( event, value ) {
		var box = $( this ).closest( '.mdvs-archive' )[ 0 ];
		state( box ).chosen[ this.getAttribute( 'data-attribute' ) ] = value;
		update( box );
	} );

	$( document ).on( 'click', '.mdvs-clear', function ( event ) {
		event.preventDefault();
		var box = $( this ).closest( '.mdvs-archive' )[ 0 ];
		state( box ).chosen = {};
		update( box );
		$( box ).find( '.mdvs-item[tabindex="0"]' ).first().trigger( 'focus' );
	} );

	// Runs before handlers bound on the body by themes and WooCommerce.
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.mdvs-ready' ) : null;
		if ( ! button || event.ctrlKey || event.metaKey || event.shiftKey ) {
			return;
		}
		var box = $( '.mdvs-archive' ).filter( function () {
			var data = $( this ).data( 'mdvsState' );
			return data && data.$button[ 0 ] === button;
		} )[ 0 ];
		if ( box ) {
			event.preventDefault();
			event.stopPropagation();
			if ( ! $( button ).hasClass( 'loading' ) ) {
				addToCart( box, state( box ) );
			}
		}
	}, true );

	/** Mark unavailable options of every list item not handled yet. */
	MDVS.startArchives = function () {
		$( '.mdvs-archive' ).each( function () {
			if ( ! $( this ).data( 'mdvsState' ) ) {
				var data = state( this );
				$( this ).find( '.mdvs-group' ).each( function () {
					if ( data.matrix ) {
						MDVS.paint( this, data.matrix, {} );
					}
				} );
			}
		} );
	};

	$( MDVS.startArchives );
	$( document.body ).on( 'mdvs_filtered post-load', MDVS.startArchives );
}( jQuery, window, document ) );
