/**
 * Swatches in the cart and checkout blocks.
 *
 * Each line item gets a class through the official cartItemClass filter and the visuals are drawn with CSS,
 * so the React markup is never touched.
 */
( function ( window, document ) {
	'use strict';

	var checkout = window.wc && window.wc.blocksCheckout;
	var settings = window.MDVS_CART || {};
	var known = {};
	var sheet = null;

	if ( ! checkout || ! checkout.registerCheckoutFilters ) {
		return;
	}

	/** Block class names use the attribute label in lower case with dashes. */
	function slug( label ) {
		return String( label ).toLowerCase().trim().replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' );
	}

	function hash( text ) {
		var value = 0;
		for ( var i = 0; i < text.length; i++ ) {
			value = ( ( value << 5 ) - value + text.charCodeAt( i ) ) | 0;
		}
		return ( value >>> 0 ).toString( 36 );
	}

	function addRules( name, visuals ) {
		if ( ! sheet ) {
			var style = document.createElement( 'style' );
			document.head.appendChild( style );
			sheet = style.sheet;
		}
		visuals.forEach( function ( visual ) {
			var key = slug( visual.label );
			var background = visual.image ? 'url("' + encodeURI( decodeURI( visual.image ) ) + '") center/cover' : visual.css;
			if ( key && background ) {
				sheet.insertRule(
					'.' + name + ' .wc-block-components-product-details__' + key + ' .wc-block-components-product-details__value::before{' +
					'content:"";display:inline-block;width:1em;height:1em;margin-inline-end:.35em;vertical-align:-.15em;' +
					'border:1px solid #8b93a1;border-radius:3px;box-sizing:border-box;background:' + background + '}',
					sheet.cssRules.length
				);
			}
		} );
	}

	checkout.registerCheckoutFilters( 'manpreetdev-variation-swatches', {
		cartItemClass: function ( value, extensions, args ) {
			var visuals = extensions && extensions.mdvs && extensions.mdvs.visuals;
			var context = args && args.context === 'summary' ? 'summary' : 'cart';
			if ( ! visuals || ! visuals.length || settings[ context ] !== 'yes' ) {
				return value;
			}
			var name = 'mdvs-line-' + hash( JSON.stringify( visuals ) );
			if ( ! known[ name ] ) {
				known[ name ] = true;
				addRules( name, visuals );
			}
			return ( value ? value + ' ' : '' ) + name;
		}
	} );
}( window, document ) );
