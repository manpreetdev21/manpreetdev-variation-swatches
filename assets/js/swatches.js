/**
 * Shared swatch behavior: clicks, keyboard, availability painting, "more" and tooltips.
 *
 * All listeners are delegated from the document, so swatches added later (quick view, AJAX lists) work at once.
 * A pick triggers "mdvs:pick" with the new value on the group; the product and archive scripts act on it.
 */
( function ( $, window, document ) {
	'use strict';

	var MDVS = window.MDVS || {};
	var doc = $( document );

	/* ---------- Availability ---------- */

	/**
	 * Rows of the matrix that fit the chosen values, ignoring one attribute.
	 * Matrix rows: [ id, values, stock, quantity, low, image, price, priceText ]. An empty value means "any".
	 */
	MDVS.rows = function ( matrix, chosen, ignore ) {
		return matrix.r.filter( function ( row ) {
			return matrix.a.every( function ( key, i ) {
				return key === ignore || ! chosen[ key ] || ! row[ 1 ][ i ] || row[ 1 ][ i ] === chosen[ key ];
			} );
		} );
	};

	function priceText( rows ) {
		var prices = rows.filter( function ( row ) {
			return row[ 7 ];
		} ).sort( function ( a, b ) {
			return a[ 6 ] - b[ 6 ];
		} );
		if ( ! prices.length ) {
			return '';
		}
		var min = prices[ 0 ][ 7 ];
		var max = prices[ prices.length - 1 ][ 7 ];
		return min === max ? min : min + ' – ' + max;
	}

	/** Update states, notes, labels and tooltips of one group. */
	MDVS.paint = function ( group, matrix, chosen ) {
		var key = group.getAttribute( 'data-attribute' );
		var index = matrix ? matrix.a.indexOf( key ) : -1;
		var rows = matrix ? MDVS.rows( matrix, chosen, key ) : [];
		var complete = matrix && matrix.a.every( function ( name ) {
			return name === key || chosen[ name ];
		} );
		var items = group.querySelectorAll( '.mdvs-item' );
		var focusable = null;

		items.forEach( function ( item ) {
			var value = item.getAttribute( 'data-value' );
			var selected = chosen[ key ] === value;
			var mine = index < 0 ? [] : rows.filter( function ( row ) {
				return ! row[ 1 ][ index ] || row[ 1 ][ index ] === value;
			} );
			var inStock = mine.filter( function ( row ) {
				return row[ 2 ] > 0;
			} );
			var unavailable = index >= 0 && ! mine.length;
			var oos = mine.length > 0 && ! inStock.length;
			var blocked = ! selected && ( unavailable || ( oos && ! MDVS.oosClick ) );
			var effect = unavailable ? MDVS.effects.unavailable : oos ? MDVS.effects.oos : '';
			var note = '';
			var low = false;

			if ( oos ) {
				note = MDVS.oosLabel;
			} else if ( complete && mine.length === 1 && mine[ 0 ][ 3 ] ) {
				low = !! mine[ 0 ][ 4 ];
				note = ( low ? MDVS.lowText : MDVS.stockText ).replace( '{stock}', mine[ 0 ][ 3 ] );
			}

			item.classList.toggle( 'is-selected', selected );
			item.classList.toggle( 'is-unavailable', unavailable );
			item.classList.toggle( 'is-oos', oos );
			[ 'disable', 'blur', 'cross', 'hide' ].forEach( function ( name ) {
				item.classList.toggle( 'fx-' + name, effect === name && ! ( selected && name === 'hide' ) );
			} );
			if ( selected ) {
				item.classList.remove( 'mdvs-extra' );
			}

			if ( item.getAttribute( 'role' ) === 'radio' ) {
				item.setAttribute( 'aria-checked', selected ? 'true' : 'false' );
				if ( blocked ) {
					item.setAttribute( 'aria-disabled', 'true' );
				} else {
					item.removeAttribute( 'aria-disabled' );
				}
				item.tabIndex = -1;
				if ( selected || ( ! focusable && ! blocked ) ) {
					focusable = item;
				}
			}

			item.setAttribute( 'aria-label', [
				item.getAttribute( 'data-name' ),
				unavailable ? MDVS.i18n.unavailable : oos ? MDVS.i18n.oos : note
			].filter( Boolean ).join( ', ' ) );
			item.setAttribute( 'data-price', priceText( inStock.length ? inStock : mine ) );

			var noteNode = item.querySelector( '.mdvs-note' );
			if ( note && ! noteNode ) {
				noteNode = document.createElement( 'span' );
				noteNode.className = 'mdvs-note';
				item.appendChild( noteNode );
			}
			if ( noteNode ) {
				noteNode.textContent = note;
				noteNode.classList.toggle( 'is-low', low );
			}
		} );

		focusable = focusable || items[ 0 ];
		if ( focusable && focusable.getAttribute( 'role' ) === 'radio' ) {
			focusable.tabIndex = 0;
		}
	};

	/** Name of the selected swatch of a group. */
	MDVS.selectedName = function ( group ) {
		var item = group.querySelector( '.mdvs-item.is-selected' );
		return item ? item.getAttribute( 'data-name' ) : '';
	};

	MDVS.matrix = function ( node ) {
		try {
			return node ? JSON.parse( node.getAttribute( 'data-matrix' ) ) : null;
		} catch ( error ) {
			MDVS.warn( 'Invalid variation data', error );
			return null;
		}
	};

	MDVS.warn = function ( message, detail ) {
		if ( MDVS.debug && window.console ) {
			window.console.warn( '[MDVS] ' + message, detail || '' );
		}
	};

	/* ---------- Picking ---------- */

	function pick( item ) {
		if ( item.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}
		var selected = item.classList.contains( 'is-selected' );
		if ( selected && ! MDVS.deselect ) {
			return;
		}
		$( item ).closest( '.mdvs-group' ).trigger( 'mdvs:pick', [ selected ? '' : item.getAttribute( 'data-value' ) ] );
	}

	doc.on( 'click', '.mdvs-item[role="radio"]', function ( event ) {
		event.preventDefault();
		pick( this );
	} );

	doc.on( 'keydown', '.mdvs-item[role="radio"]', function ( event ) {
		var key = event.key;
		if ( key === 'Enter' || key === ' ' || key === 'Spacebar' ) {
			event.preventDefault();
			pick( this );
			return;
		}

		var rtl = window.getComputedStyle( this ).direction === 'rtl';
		var step = { ArrowDown: 1, ArrowUp: -1, ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1 }[ key ];
		if ( ! step && key !== 'Home' && key !== 'End' ) {
			return;
		}
		event.preventDefault();
		var items = $( this ).closest( '.mdvs-group' ).find( '.mdvs-item' ).filter( function () {
			return this.offsetParent !== null;
		} );
		var next = key === 'Home' ? 0 : key === 'End' ? items.length - 1 : ( items.index( this ) + step + items.length ) % items.length;
		items.attr( 'tabindex', -1 );
		items.eq( next ).attr( 'tabindex', 0 ).trigger( 'focus' );
	} );

	doc.on( 'click keydown', '.mdvs-more[role="button"]', function ( event ) {
		if ( event.type === 'keydown' && event.key !== ' ' && event.key !== 'Enter' ) {
			return;
		}
		event.preventDefault();
		var extra = $( this ).closest( '.mdvs-group' ).find( '.mdvs-extra' ).removeClass( 'mdvs-extra' );
		extra.first().trigger( 'focus' );
		$( this ).remove();
	} );

	/* ---------- Tooltip ---------- */

	var tip = null;
	var tipTarget = null;
	var openTimer = 0;
	var closeTimer = 0;

	function buildTip() {
		tip = document.createElement( 'div' );
		tip.className = 'mdvs-tip mdvs-tip-' + MDVS.tip.animation;
		tip.id = 'mdvs-tip';
		tip.setAttribute( 'role', 'tooltip' );
		tip.hidden = true;
		// The pointer may move onto the tooltip without closing it (WCAG 1.4.13).
		tip.addEventListener( 'pointerenter', function () {
			clearTimeout( closeTimer );
		} );
		tip.addEventListener( 'pointerleave', closeTip );
		document.body.appendChild( tip );
	}

	function fillTip( item ) {
		var image = item.getAttribute( 'data-tip-image' );
		var fill = item.querySelector( '.mdvs-fill' );
		var price = item.getAttribute( 'data-price' );
		var shown = item.querySelector( '.mdvs-text' );
		var label = item.getAttribute( 'data-tip' );
		tip.textContent = '';
		if ( shown && shown.textContent.trim() === label ) {
			label = ''; // Already readable on the swatch.
		}

		if ( image ) {
			var img = document.createElement( 'img' );
			img.src = image;
			img.alt = item.getAttribute( 'data-name' ) || '';
			img.onload = function () {
				if ( tipTarget === item ) {
					placeTip();
				}
			};
			tip.appendChild( img );
		} else if ( MDVS.tip.color && fill && fill.style.background ) {
			var sample = document.createElement( 'span' );
			sample.className = 'mdvs-tip-color';
			sample.style.background = fill.style.background;
			tip.appendChild( sample );
		}
		[ label, price ].forEach( function ( text, i ) {
			if ( text ) {
				var line = document.createElement( 'span' );
				line.className = i ? 'mdvs-tip-price' : 'mdvs-tip-text';
				line.textContent = text;
				tip.appendChild( line );
			}
		} );
	}

	function placeTip() {
		var anchor = ( tipTarget.querySelector( '.mdvs-box' ) || tipTarget ).getBoundingClientRect();
		var width = tip.offsetWidth;
		var height = tip.offsetHeight;
		var gap = 8;
		var viewWidth = document.documentElement.clientWidth;
		var viewHeight = window.innerHeight;
		var side = MDVS.tip.position;
		var fits = {
			top: anchor.top - height - gap >= 0,
			bottom: anchor.bottom + height + gap <= viewHeight,
			left: anchor.left - width - gap >= 0,
			right: anchor.right + width + gap <= viewWidth
		};
		var opposite = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };
		if ( ! fits[ side ] ) {
			side = fits[ opposite[ side ] ] ? opposite[ side ] : fits.top ? 'top' : 'bottom';
		}

		var left = anchor.left + ( anchor.width - width ) / 2;
		var top = anchor.top + ( anchor.height - height ) / 2;
		if ( side === 'top' ) {
			top = anchor.top - height - gap;
		} else if ( side === 'bottom' ) {
			top = anchor.bottom + gap;
		} else if ( side === 'left' ) {
			left = anchor.left - width - gap;
		} else {
			left = anchor.right + gap;
		}
		left = Math.max( 4, Math.min( left, viewWidth - width - 4 ) );
		tip.style.left = left + 'px';
		tip.style.top = top + 'px';
		tip.style.setProperty( '--mdvs-tip-arrow', anchor.left + anchor.width / 2 - left + 'px' );
		tip.setAttribute( 'data-side', side );
	}

	function openTip( item, delay ) {
		clearTimeout( openTimer );
		clearTimeout( closeTimer );
		if ( tipTarget === item ) {
			return;
		}
		openTimer = setTimeout( function () {
			if ( ! document.contains( item ) ) {
				return;
			}
			if ( ! tip ) {
				buildTip();
			}
			closeNow();
			tipTarget = item;
			fillTip( item );
			if ( ! tip.childNodes.length ) {
				tipTarget = null;
				return;
			}
			tip.hidden = false;
			item.setAttribute( 'aria-describedby', tip.id );
			placeTip();
			tip.classList.add( 'is-open' );
		}, delay );
	}

	function closeNow() {
		if ( tipTarget ) {
			tipTarget.removeAttribute( 'aria-describedby' );
			tipTarget = null;
			tip.classList.remove( 'is-open' );
			tip.hidden = true;
		}
	}

	function closeTip() {
		clearTimeout( openTimer );
		clearTimeout( closeTimer );
		closeTimer = setTimeout( closeNow, 120 );
	}

	if ( MDVS.tip ) {
		doc.on( 'pointerover', '.mdvs-item[data-tip]', function ( event ) {
			if ( event.originalEvent.pointerType !== 'touch' ) {
				openTip( this, MDVS.tip.delay );
			}
		} );
		doc.on( 'pointerout', '.mdvs-item[data-tip]', function ( event ) {
			if ( event.originalEvent.pointerType !== 'touch' && ! this.contains( event.relatedTarget ) ) {
				closeTip();
			}
		} );
		// Touch has no hover: a tap shows the tooltip for a moment.
		doc.on( 'pointerup', '.mdvs-item[data-tip]', function ( event ) {
			if ( event.originalEvent.pointerType === 'touch' ) {
				openTip( this, 0 );
				closeTimer = setTimeout( closeNow, 1800 );
			}
		} );
		doc.on( 'focusin', '.mdvs-item[data-tip]', function () {
			if ( this.matches( ':focus-visible' ) ) {
				openTip( this, MDVS.tip.delay );
			}
		} );
		doc.on( 'focusout', '.mdvs-item[data-tip]', closeTip );
		doc.on( 'keydown', function ( event ) {
			if ( event.key === 'Escape' ) {
				clearTimeout( openTimer );
				closeNow();
			}
		} );
		window.addEventListener( 'scroll', closeNow, { passive: true, capture: true } );
	}

	window.MDVS = MDVS;
}( jQuery, window, document ) );
