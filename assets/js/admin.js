/**
 * Admin controls: color pickers, image pickers, conditional fields, live preview and the product panel.
 */
( function ( $, window, document ) {
	'use strict';

	var text = window.MDVS_ADMIN || {};

	/* ---------- Color pickers ---------- */

	/** On the settings screen the picker button shows the color code instead of "Select Color". */
	function showValue( input ) {
		var $row = $( input ).closest( '.mdvs-section .mdvs-row' );
		var value = input.value || text.noColor;
		$row.find( '.wp-color-result-text' ).text( value );
		$row.find( '.wp-color-result' ).attr( 'aria-label', text.colorValue && text.colorValue.replace( '%1$s', $row.find( '.mdvs-label' ).text() ).replace( '%2$s', value ) );
	}

	function startPickers( root ) {
		$( root ).find( '.mdvs-color' ).not( '.wp-color-picker' ).filter( function () {
			// Pickers inside closed sections start when the section opens.
			return ! $( this ).closest( 'details:not([open])' ).length;
		} ).each( function () {
			var input = this;
			$( input ).wpColorPicker( {
				change: function ( event, ui ) {
					input.value = ui.color.toString();
					showValue( input );
					$( input ).trigger( 'mdvs:change' );
				},
				clear: function () {
					showValue( input );
					$( input ).trigger( 'mdvs:change' );
				}
			} );
			showValue( input );
		} );
	}

	// Near the right edge the floating picker opens to the left.
	document.addEventListener( 'click', function ( event ) {
		var $box = $( event.target ).closest( '.mdvs-section .wp-picker-container' );
		if ( $box.length ) {
			$box.toggleClass( 'is-end', $box.closest( '.mdvs-sheet' )[ 0 ].getBoundingClientRect().right - $box[ 0 ].getBoundingClientRect().left < 275 );
		}
	}, true ); // The picker stops its clicks from bubbling.

	document.addEventListener( 'toggle', function ( event ) {
		if ( event.target.open && event.target.matches( '.mdvs-box-details, .mdvs-option' ) ) {
			startPickers( event.target );
		}
	}, true );

	$( document ).on( 'click', '.mdvs-add-color', function () {
		var $list = $( this ).closest( '.mdvs-colors' );
		var $row = $( '<span class="mdvs-color-row"></span>' );
		$( '<input type="text" class="mdvs-color" maxlength="7">' )
			.attr( $list.data( 'list-attr' ), $list.data( 'list-name' ) )
			.attr( 'aria-label', text.color )
			.val( '#888888' )
			.appendTo( $row );
		$( '<button type="button" class="button-link mdvs-remove-color"></button>' ).text( text.remove ).appendTo( $row );
		$row.insertBefore( this );
		startPickers( $row );
		refresh();
		$row.find( '.wp-color-result' ).trigger( 'click' );
	} );

	/** An open picker listens on the body and would fail once its input is gone. */
	function removeColorRows( $rows ) {
		$rows.find( '.wp-picker-active .wp-color-picker' ).wpColorPicker( 'close' );
		$rows.remove();
		refresh();
	}

	$( document ).on( 'click', '.mdvs-remove-color', function () {
		removeColorRows( $( this ).closest( '.mdvs-color-row' ) );
	} );

	/* ---------- Images ---------- */

	$( document ).on( 'click', '.mdvs-pick-image', function () {
		var $box = $( this ).closest( '.mdvs-image' );
		var frame = window.wp.media( {
			title: text.chooseImage,
			button: { text: text.useImage },
			library: { type: 'image' },
			multiple: false
		} );
		frame.on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var url = image.sizes && image.sizes.thumbnail ? image.sizes.thumbnail.url : image.url;
			$box.find( 'input' ).val( image.id );
			$box.find( 'img' ).attr( 'src', url ).prop( 'hidden', false );
			$box.find( '.mdvs-remove-image' ).prop( 'hidden', false );
			refresh();
		} );
		frame.open();
	} );

	function clearImage( $box ) {
		$box.find( 'input' ).val( '' );
		$box.find( 'img' ).removeAttr( 'src' ).prop( 'hidden', true );
		$box.find( '.mdvs-remove-image' ).prop( 'hidden', true );
		refresh();
	}

	$( document ).on( 'click', '.mdvs-remove-image', function () {
		var $box = $( this ).closest( '.mdvs-image' );
		clearImage( $box );
		$box.find( '.mdvs-pick-image' ).trigger( 'focus' );
	} );

	/* ---------- Conditional fields ---------- */

	/** Fields of the same group: one option, one attribute, or the whole form. */
	function scopeOf( node ) {
		return $( node ).closest( '.mdvs-option, .mdvs-box-details, form' );
	}

	function controlIn( $scope, key ) {
		return $scope.find( '[data-field="' + key + '"]' ).filter( function () {
			return scopeOf( this ).is( $scope );
		} ).find( 'select, input:not([type="hidden"]):not([type="radio"]), input:checked' ).first();
	}

	function valueOf( $control ) {
		return $control.is( ':checkbox' ) ? ( $control.prop( 'checked' ) ? 'yes' : 'no' ) : $control.val();
	}

	function applyConditions() {
		$( '[data-show-if]' ).each( function () {
			var $scope = scopeOf( this );
			var rules = $( this ).data( 'show-if' );
			$( this ).toggle( Object.keys( rules ).every( function ( key ) {
				var $control = controlIn( $scope, key );
				return ! $control.length || valueOf( $control ) === rules[ key ];
			} ) );
		} );
		// Blend and angle mean nothing until there are two colors.
		$( '[data-field="blend"], [data-field="angle"]' ).each( function () {
			$( this ).toggle( scopeOf( this ).find( '.mdvs-colors .mdvs-color-row' ).length > 1 );
		} );
	}

	/* ---------- Term preview ---------- */

	/** Same result as Swatch_Renderer::background(). */
	function background( colors, blend, angle ) {
		if ( colors.length < 2 ) {
			return colors[ 0 ] || '';
		}
		return 'linear-gradient(' + ( parseInt( angle, 10 ) || 0 ) + 'deg, ' + colors.map( function ( color, i ) {
			return blend === 'gradient' ? color : color + ' ' + 100 * i / colors.length + '% ' + 100 * ( i + 1 ) / colors.length + '%';
		} ).join( ', ' ) + ')';
	}

	function termPreview() {
		$( '.mdvs-term-preview' ).each( function () {
			var $form = $( this ).closest( 'form' );
			var type = this.getAttribute( 'data-type' );
			var look = '';
			if ( type === 'color' ) {
				look = background( $form.find( '.mdvs-colors .mdvs-color' ).map( function () {
					return /^#([\da-f]{3}){1,2}$/i.test( this.value ) ? this.value : null;
				} ).get(), controlIn( $form, 'blend' ).val(), controlIn( $form, 'angle' ).val() );
			} else if ( type === 'image' || type === 'image_text' ) {
				look = $form.find( '[data-field="image"] img' ).attr( 'src' );
				look = look ? 'center / cover url("' + encodeURI( decodeURI( look ) ) + '")' : '';
			} else {
				this.textContent = controlIn( $form, 'label' ).val() || $form.find( '#tag-name, #name' ).val();
			}
			this.style.background = look;
			this.classList.toggle( 'is-empty', ! look && ! this.textContent );
		} );
	}

	/* ---------- Live preview ---------- */

	function preview() {
		var stage = document.querySelector( '.mdvs-preview-stage' );
		if ( ! stage ) {
			return;
		}
		var $form = $( stage ).closest( 'form' );
		var get = function ( key ) {
			var $control = controlIn( $form, key );
			return $control.length ? valueOf( $control ) : null;
		};

		$form.find( '[data-css]' ).each( function () {
			if ( this.type === 'radio' && ! this.checked ) {
				return;
			}
			var value = this.value === '' ? this.getAttribute( 'data-blank' ) : this.value + this.getAttribute( 'data-unit' );
			stage.style.setProperty( this.getAttribute( 'data-css' ), value );
		} );
		if ( $form.find( '[data-device="mobile"]' ).attr( 'aria-pressed' ) === 'true' ) {
			[ [ 'mobile_width', '--mdvs-w' ], [ 'mobile_height', '--mdvs-h' ] ].forEach( function ( pair ) {
				if ( get( pair[ 0 ] ) ) {
					stage.style.setProperty( pair[ 1 ], get( pair[ 0 ] ) + 'px' );
				}
			} );
		}

		$( stage ).find( '.mdvs-group' ).each( function () {
			var group = this;
			var items = group.querySelectorAll( '.mdvs-item' );
			[ [ 'shape', 'mdvs-shape-' ], [ 'layout', 'mdvs-layout-' ], [ 'hover_effect', 'mdvs-hover-' ] ].forEach( function ( pair ) {
				var value = get( pair[ 0 ] );
				if ( value !== null ) {
					group.className = group.className.replace( new RegExp( pair[ 1 ] + '\\S+' ), pair[ 1 ] + value );
				}
			} );
			[ [ 'selected_check', 'mdvs-check' ], [ 'radio_frame', 'mdvs-frame' ], [ 'uppercase', 'mdvs-upper' ] ].forEach( function ( pair ) {
				if ( get( pair[ 0 ] ) !== null ) {
					group.classList.toggle( pair[ 1 ], get( pair[ 0 ] ) === 'yes' );
				}
			} );
			items[ 1 ].classList.add( 'is-hover' );
			[ [ 3, 'is-unavailable', 'unavailable_effect' ], [ 4, 'is-oos', 'oos_effect' ] ].forEach( function ( state ) {
				var item = items[ state[ 0 ] ];
				var effect = get( state[ 2 ] ) || stage.getAttribute( 'data-' + state[ 2 ] );
				item.classList.add( state[ 1 ] );
				[ 'disable', 'blur', 'cross', 'hide' ].forEach( function ( name ) {
					item.classList.toggle( 'fx-' + name, name === effect );
				} );
			} );
		} );
	}

	$( document ).on( 'click', '.mdvs-device button', function () {
		$( this ).attr( 'aria-pressed', 'true' ).siblings().attr( 'aria-pressed', 'false' );
		preview();
	} );

	function refresh() {
		applyConditions();
		preview();
		termPreview();
		showUnsaved();
	}

	$( document ).on( 'input change mdvs:change', '.mdvs-admin :input, .mdvs-form-field :input, #mdvs_product_data :input, #tag-name, #edittag #name', refresh );

	/* ---------- Unsaved changes ---------- */

	var $settings = $( 'form.mdvs-layout' );
	var initial = null;

	function isDirty() {
		return initial !== null && $settings.serialize() !== initial;
	}

	function showUnsaved() {
		var $status = $settings.find( '.mdvs-unsaved' );
		var message = isDirty() ? $status.data( 'text' ) : '';
		if ( $status.text() !== message ) {
			$status.text( message );
			$settings.find( '.mdvs-discard' ).prop( 'hidden', ! message );
		}
	}

	$settings.on( 'submit', function () {
		initial = null;
	} ).on( 'click', '.mdvs-discard', function () {
		initial = null;
	} );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( isDirty() ) {
			event.preventDefault();
		}
	} );

	/* ---------- Settings search ---------- */

	var $results = $( '.mdvs-results' );

	function search() {
		var words = $( '#mdvs-search' ).val().toLowerCase().split( /\s+/ ).filter( Boolean );
		var found = ( text.index || [] ).filter( function ( item ) {
			var place = ( item[ 0 ] + ' ' + item[ 1 ] ).toLowerCase();
			return words.every( function ( word ) {
				return place.indexOf( word ) !== -1;
			} );
		} ).slice( 0, 12 );
		$results.prop( 'hidden', ! words.length );
		$results.find( 'p' ).prop( 'hidden', found.length > 0 );
		$results.find( 'ul' ).empty().append( found.map( function ( item ) {
			return $( '<li>' ).append( $( '<a>' ).attr( 'href', item[ 2 ] ).text( item[ 0 ] ).append( $( '<small>' ).text( item[ 1 ] ) ) );
		} ) );
	}

	$( '#mdvs-search' ).on( 'input focus', search );
	$( '.mdvs-search' ).on( 'keydown', function ( event ) {
		var $stops = $( this ).find( 'input, a' );
		var step = { ArrowDown: 1, ArrowUp: -1 }[ event.key ];
		if ( step ) {
			event.preventDefault();
			$stops.eq( Math.max( 0, Math.min( $stops.length - 1, $stops.index( event.target ) + step ) ) ).trigger( 'focus' );
		} else if ( event.key === 'Escape' ) {
			$results.prop( 'hidden', true );
		} else if ( event.key === 'Enter' && event.target.id === 'mdvs-search' && $stops.length > 1 ) {
			$stops[ 1 ].click();
		}
	} );
	$( document ).on( 'click focusin', function ( event ) {
		if ( ! $( event.target ).closest( '.mdvs-search' ).length ) {
			$results.prop( 'hidden', true );
		}
	} ).on( 'click', '.mdvs-results a', function () {
		$results.prop( 'hidden', true );
	} );

	/* ---------- Tools ---------- */

	$( document ).on( 'click', '.mdvs-copy', function () {
		// Also works on sites without HTTPS, where the clipboard API is missing.
		$( this.getAttribute( 'data-target' ) ).trigger( 'select' );
		document.execCommand( 'copy' );
		$( this ).trigger( 'focus' ).next( '[role="status"]' ).text( text.copied );
	} );

	$( document ).on( 'submit', '.mdvs-reset', function ( event ) {
		if ( ! window.confirm( text.confirmReset ) ) {
			event.preventDefault();
		}
	} );

	/* ---------- Add-term form ---------- */

	// WordPress adds terms over AJAX and only clears its own fields.
	$( document ).on( 'ajaxComplete', function ( event, xhr, settings ) {
		if ( typeof settings.data !== 'string' || settings.data.indexOf( 'action=add-tag' ) === -1 || /<wp_error/.test( xhr.responseText || '' ) ) {
			return;
		}
		var $form = $( '#addtag' );
		removeColorRows( $form.find( '.mdvs-color-row' ) );
		$form.find( '.mdvs-image' ).each( function () {
			clearImage( $( this ) );
		} );
		$form.find( '.mdvs-form-field .wp-picker-clear' ).trigger( 'click' );
		$form.find( '.mdvs-form-field input[type="text"]' ).val( '' );
		refresh();
	} );

	/* ---------- Product panel ---------- */

	/** mdvs[attributes][0][terms][1][colors][] => nested object. */
	function collect( root ) {
		var data = {};
		$( root ).find( '[data-name]' ).each( function () {
			if ( this.type === 'checkbox' && ! this.checked ) {
				return;
			}
			var path = this.getAttribute( 'data-name' ).replace( /\]/g, '' ).split( '[' ).slice( 1 );
			var list = path[ path.length - 1 ] === '';
			var node = data;
			if ( list ) {
				path.pop();
			}
			var last = path.pop();
			path.forEach( function ( key ) {
				node[ key ] = node[ key ] || {};
				node = node[ key ];
			} );
			if ( list ) {
				node[ last ] = node[ last ] || [];
				if ( this.value ) {
					node[ last ].push( this.value );
				}
			} else {
				node[ last ] = this.value;
			}
		} );
		return data;
	}

	var panel = document.getElementById( 'mdvs_product_data' );
	if ( panel ) {
		$( '#post' ).on( 'submit', function () {
			$( panel ).find( 'input[name="mdvs_product"]' ).val( JSON.stringify( collect( panel ) ) );
		} );
		// Attributes are saved over AJAX; the panel lists them after the next page load.
		$( document ).on( 'ajaxComplete', function ( event, xhr, settings ) {
			if ( typeof settings.data === 'string' && settings.data.indexOf( 'action=woocommerce_save_attributes' ) !== -1 && ! $( panel ).find( '.mdvs-stale' ).length ) {
				$( '<p class="mdvs-stale"></p>' ).text( text.saveFirst ).prependTo( panel );
			}
		} );
	}

	$( function () {
		startPickers( document );
		refresh();
		initial = $settings.length ? $settings.serialize() : null;
	} );
}( jQuery, window, document ) );
