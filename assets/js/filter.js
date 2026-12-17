/**
 * AJAX product filter: loads the filtered archive page and swaps the product area.
 * Anything unexpected falls back to a normal page load.
 */
( function ( $, window, document ) {
	'use strict';

	var MDVS = window.MDVS;
	var areas = [ '#main', 'main', '#primary', '#content', '.site-content' ];
	var controller = null;

	if ( ! MDVS || ! window.fetch || ! window.DOMParser || ! window.history.pushState ) {
		return;
	}

	function query( root, selector ) {
		try {
			return root.querySelector( selector );
		} catch ( error ) {
			MDVS.warn( 'Invalid filter area selector', selector );
			return null;
		}
	}

	function list( root ) {
		return root.querySelector( '.products, .wc-block-product-template, .woocommerce-no-products-found' );
	}

	/** Product areas of the current and the new page, or null. */
	function findAreas( next ) {
		var selector = MDVS.filterArea || areas.filter( function ( name ) {
			var now = query( document, name );
			return now && now.contains( list( document ) ) && query( next, name );
		} )[ 0 ];
		// Themes without a usual main element: whatever holds the product list, its sorting and its pagination.
		var pair = [ document, next ].map( function ( root ) {
			return selector ? query( root, selector ) : list( root ) && list( root ).parentElement;
		} );
		return pair[ 0 ] && pair[ 1 ] ? pair : null;
	}

	function focusKey( link ) {
		var group = link && link.closest( '.mdvs-group' );
		return group ? [ group.getAttribute( 'data-attribute' ), link.getAttribute( 'data-value' ) ] : null;
	}

	function load( url, push, key ) {
		if ( controller ) {
			controller.abort();
		}
		controller = new AbortController();
		document.body.classList.add( 'mdvs-filtering' );

		window.fetch( url, { signal: controller.signal, credentials: 'same-origin' } ).then( function ( response ) {
			if ( ! response.ok ) {
				throw new Error( 'HTTP ' + response.status );
			}
			return response.text();
		} ).then( function ( html ) {
			var next = new DOMParser().parseFromString( html, 'text/html' );
			var pair = findAreas( next );
			if ( ! pair ) {
				throw new Error( 'No product area found' );
			}

			// Filters outside the product area, such as in a sidebar, are matched by position.
			var outside = function ( root, area ) {
				return Array.prototype.filter.call( root.querySelectorAll( '.mdvs-filter' ), function ( node ) {
					return ! area.contains( node );
				} );
			};
			var fresh = outside( next, pair[ 1 ] );
			var old = outside( document, pair[ 0 ] );
			if ( fresh.length !== old.length ) {
				throw new Error( 'Filters differ between pages' );
			}
			old.forEach( function ( node, i ) {
				node.replaceWith( document.adoptNode( fresh[ i ] ) );
			} );
			pair[ 0 ].replaceWith( document.adoptNode( pair[ 1 ] ) );

			document.title = next.title;
			if ( push ) {
				window.history.pushState( { mdvsFilter: true }, '', url );
			}
			document.body.classList.remove( 'mdvs-filtering' );
			$( document.body ).trigger( 'mdvs_filtered', [ url ] );
			announce();

			if ( key ) {
				Array.prototype.some.call( document.querySelectorAll( '.mdvs-filter .mdvs-item' ), function ( link ) {
					var other = focusKey( link );
					if ( other[ 0 ] === key[ 0 ] && other[ 1 ] === key[ 1 ] ) {
						link.focus( { preventScroll: true } );
						return true;
					}
					return false;
				} );
			}
		} ).catch( function ( error ) {
			if ( error.name !== 'AbortError' ) {
				MDVS.warn( 'AJAX filter fell back to a page load', error );
				window.location.assign( url );
			}
		} );
	}

	function announce() {
		var node = document.getElementById( 'mdvs-filter-status' );
		var count = document.querySelector( '.woocommerce-result-count' );
		if ( ! node ) {
			node = document.createElement( 'div' );
			node.id = 'mdvs-filter-status';
			node.className = 'mdvs-offscreen';
			node.setAttribute( 'role', 'status' );
			document.body.appendChild( node );
		}
		node.textContent = '';
		setTimeout( function () {
			node.textContent = count ? count.textContent.trim() : MDVS.i18n.updated;
		}, 50 );
	}

	$( document ).on( 'click', '.mdvs-filter[data-ajax="1"] a', function ( event ) {
		if ( event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
			return;
		}
		event.preventDefault();
		if ( ! window.history.state || ! window.history.state.mdvsFilter ) {
			window.history.replaceState( { mdvsFilter: true }, '', window.location.href );
		}
		load( this.href, true, focusKey( this ) );
	} );

	window.addEventListener( 'popstate', function ( event ) {
		if ( event.state && event.state.mdvsFilter ) {
			load( window.location.href, false, null );
		}
	} );
}( jQuery, window, document ) );
