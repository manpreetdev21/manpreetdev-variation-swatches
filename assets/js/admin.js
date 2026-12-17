/**
 * Admin controls: color pickers, image pickers, conditional fields, live preview and the product panel.
 */
( function ( $, window, document ) {
	'use strict';

	var text = window.MDVS_ADMIN || {};

	/* ---------- Color pickers ---------- */

	function startPickers( root ) {
		$( root ).find( '.mdvs-color' ).not( '.wp-color-picker' ).filter( function () {
			// Pickers inside closed sections start when the section opens.
			return ! $( this ).closest( 'details:not([open])' ).length;
		} ).each( function () {
			var input = this;
			$( input ).wpColorPicker( {
				change: function ( event, ui ) {
					input.value = ui.color.toString();
					$( input ).trigger( 'mdvs:change' );
				},
				clear: function () {
					$( input ).trigger( 'mdvs:change' );
				}
			} );
		} );
	}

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
		$row.find( '.wp-color-result' ).trigger( 'click' );
	} );

	/** An open picker listens on the body and would fail once its input is gone. */
	function removeColorRows( $rows ) {
		$rows.find( '.wp-picker-active .wp-color-picker' ).wpColorPicker( 'close' );
		$rows.remove();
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
		} );
		frame.open();
	} );

	function clearImage( $box ) {
		$box.find( 'input' ).val( '' );
		$box.find( 'img' ).removeAttr( 'src' ).prop( 'hidden', true );
		$box.find( '.mdvs-remove-image' ).prop( 'hidden', true );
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
		} ).find( 'select, input:not([type="hidden"])' ).first();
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
			var value = this.value === '' ? this.getAttribute( 'data-blank' ) : this.value + this.getAttribute( 'data-unit' );
			stage.style.setProperty( this.getAttribute( 'data-css' ), value );
		} );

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

	$( document ).on( 'input change mdvs:change', '.mdvs-admin :input, .mdvs-form-field :input, #mdvs_product_data :input', function () {
		applyConditions();
		preview();
	} );

	/* ---------- Tools ---------- */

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
		applyConditions();
		preview();
	} );
}( jQuery, window, document ) );
