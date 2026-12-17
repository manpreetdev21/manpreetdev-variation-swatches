/**
 * Swatches in WooCommerce variation forms (product page and quick view).
 *
 * Swatches only set the native dropdowns. WooCommerce keeps finding the variation and updating price, stock,
 * gallery, SKU, description and the cart button.
 */
( function ( $, window, document ) {
	'use strict';

	var MDVS = window.MDVS;
	if ( ! MDVS ) {
		return;
	}

	function Form( $form ) {
		this.$form = $form;
		this.$fields = $form.find( '.mdvs-field' );
		this.$selects = $form.find( '.variations select' );
		this.$hidden = this.$fields.filter( '.mdvs-hidden' ).find( 'select' );
		this.matrix = MDVS.matrix( $form.find( '.mdvs-matrix' )[ 0 ] );
		this.isMain = MDVS.url && Number( $form.data( 'product_id' ) ) === MDVS.product;
		this.timer = 0;
		this.urlDirty = false;
		this.restoring = false;
		this.autoPicks = 0;
		this.initial = this.chosen();

		var self = this;
		$form.off( '.mdvs' );
		$form.on( 'mdvs:pick.mdvs', '.mdvs-group', function ( event, value ) {
			self.autoPicks = 0;
			if ( self.$hidden.length ) {
				// Hidden attributes follow the customer's choice; their old value must not rule options out.
				self.$hidden.val( '' ).trigger( 'change' );
			}
			$( this ).closest( '.mdvs-field' ).find( 'select' ).val( value ).trigger( 'change' );
		} );
		$form.on( 'woocommerce_variation_has_changed.mdvs', function () {
			self.urlDirty = ! self.restoring;
			self.schedule();
		} );
		$form.on( 'woocommerce_update_variation_values.mdvs reset_data.mdvs', function () {
			self.schedule();
		} );
		$form.on( 'click.mdvs', '.reset_variations', function () {
			self.autoPicks = 0;
			// The link disappears and WooCommerce may focus the first dropdown, which is hidden here.
			setTimeout( function () {
				self.$fields.not( '.mdvs-hidden' ).first().find( '.mdvs-item[tabindex="0"]' ).trigger( 'focus' );
			}, 20 );
		} );
		$form.on( 'show_variation.mdvs', function () {
			$form.find( '.mdvs-copy' ).prop( 'hidden', false );
		} );
		$form.on( 'hide_variation.mdvs', function () {
			$form.find( '.mdvs-copy' ).prop( 'hidden', true ).find( '.mdvs-copy-status' ).text( '' );
		} );

		if ( this.isMain ) {
			$( window ).off( 'popstate.mdvs' ).on( 'popstate.mdvs', function () {
				self.restore( true );
			} );
			// The server preselects from the URL; this covers pages served from a cache that ignores it.
			this.restore( false );
		}
		this.sync();
	}

	Form.prototype.key = function ( select ) {
		return select.getAttribute( 'data-attribute_name' ) || select.name;
	};

	Form.prototype.chosen = function () {
		var self = this;
		var chosen = {};
		this.$selects.each( function () {
			chosen[ self.key( this ) ] = this.value || '';
		} );
		return chosen;
	};

	/** One select change fires many events; work once after they settle. */
	Form.prototype.schedule = function () {
		var self = this;
		clearTimeout( this.timer );
		this.timer = setTimeout( function () {
			self.sync();
		}, 0 );
	};

	Form.prototype.sync = function () {
		var self = this;
		if ( this.fillHidden() ) {
			return;
		}
		var chosen = this.chosen();
		var visible = this.visible( chosen );

		this.$fields.each( function () {
			var group = this.querySelector( '.mdvs-group' );
			if ( group ) {
				MDVS.paint( group, self.matrix || self.matrixFromSelect( this ), visible );
				self.showName( this, group );
			}
		} );
		this.partialImage( chosen );
		if ( this.isMain && this.urlDirty ) {
			this.pushUrl( chosen );
		}
		this.urlDirty = false;
		this.$form.trigger( 'mdvs_synced', [ chosen ] );
	};

	/** Chosen values without those of hidden attributes. */
	Form.prototype.visible = function ( chosen ) {
		var visible = $.extend( {}, chosen );
		this.$hidden.each( function ( i, select ) {
			visible[ Form.prototype.key( select ) ] = '';
		} );
		return visible;
	};

	/**
	 * Once the visible attributes are chosen, hidden ones take a fitting value: in stock first, then their default.
	 */
	Form.prototype.fillHidden = function () {
		var self = this;
		var chosen = this.chosen();
		var visible = this.visible( chosen );
		var waiting = this.$selects.not( this.$hidden ).filter( function () {
			return ! this.value;
		} ).length;
		var empty = this.$hidden.filter( function () {
			return ! this.value;
		} );
		if ( waiting || ! empty.length || this.autoPicks > 5 ) {
			return false;
		}
		this.autoPicks++;

		var rank = function ( row ) {
			var isDefault = self.$hidden.toArray().every( function ( select ) {
				var key = self.key( select );
				var value = row[ 1 ][ self.matrix.a.indexOf( key ) ];
				return ! value || value === self.initial[ key ];
			} );
			return ( row[ 2 ] > 0 ? 2 : 0 ) + ( isDefault ? 1 : 0 );
		};
		var best = this.matrix ? MDVS.rows( this.matrix, visible ).reduce( function ( winner, row ) {
			return ! winner || rank( row ) > rank( winner ) ? row : winner;
		}, null ) : null;

		empty.each( function () {
			var key = self.key( this );
			var value = best ? best[ 1 ][ self.matrix.a.indexOf( key ) ] || self.initial[ key ] : '';
			$( this ).val( value || $( this ).find( 'option:not(:disabled)' ).filter( '[value!=""]' ).val() ).trigger( 'change' );
		} );
		return true;
	};

	/** Without plugin data (very old theme templates) fall back to what WooCommerce left in the dropdown. */
	Form.prototype.matrixFromSelect = function ( field ) {
		var select = field.querySelector( 'select' );
		return {
			a: [ this.key( select ) ],
			r: $( select ).find( 'option:not(:disabled)' ).filter( '[value!=""]' ).map( function () {
				return [ [ 0, [ this.value ], 1, null, 0, 0 ] ];
			} ).get()
		};
	};

	Form.prototype.showName = function ( field, group ) {
		if ( group.getAttribute( 'data-show-name' ) !== '1' ) {
			return;
		}
		var $label = $( field ).closest( 'tr, .variation-row' ).find( '.label label, th label' ).first();
		var $name = $label.find( '.mdvs-name' );
		var name = MDVS.selectedName( group );
		if ( ! $label.length ) {
			return;
		}
		if ( ! $name.length ) {
			$name = $( '<span class="mdvs-name"></span>' ).appendTo( $label );
		}
		$name.text( name ? MDVS.separator + ' ' + name : '' );
	};

	/** Show a variation image before every attribute is chosen, when there is only one candidate image. */
	Form.prototype.partialImage = function ( chosen ) {
		var variations = this.$form.data( 'product_variations' );
		var keys = Object.keys( chosen );
		var picked = keys.filter( function ( key ) {
			return chosen[ key ];
		} );
		if ( ! MDVS.partial || ! Array.isArray( variations ) || ! picked.length || picked.length === keys.length || ! $.fn.wc_variations_image_update ) {
			return;
		}
		var images = {};
		var match = null;
		variations.forEach( function ( variation ) {
			var fits = picked.every( function ( key ) {
				return ! variation.attributes[ key ] || variation.attributes[ key ] === chosen[ key ];
			} );
			if ( fits && variation.image_id ) {
				images[ variation.image_id ] = true;
				match = match || variation;
			}
		} );
		if ( match && Object.keys( images ).length === 1 ) {
			this.$form.wc_variations_image_update( match );
		}
	};

	/* ---------- URLs ---------- */

	Form.prototype.pushUrl = function ( chosen ) {
		var url = new URL( window.location.href );
		Object.keys( chosen ).forEach( function ( key ) {
			if ( chosen[ key ] ) {
				url.searchParams.set( key, chosen[ key ] );
			} else {
				url.searchParams.delete( key );
			}
		} );
		if ( url.href !== window.location.href ) {
			window.history.pushState( { mdvs: true }, '', url.href );
		}
	};

	Form.prototype.restore = function ( fallBack ) {
		var self = this;
		var params = new URL( window.location.href ).searchParams;
		var keys = this.$selects.toArray().map( this.key );
		var inUrl = keys.some( function ( key ) {
			return params.has( key );
		} );
		if ( ! inUrl && ! fallBack ) {
			return;
		}
		var current = this.chosen();
		var target = {};
		keys.forEach( function ( key ) {
			target[ key ] = inUrl ? params.get( key ) || '' : self.initial[ key ];
		} );
		if ( keys.every( function ( key ) {
			return target[ key ] === current[ key ];
		} ) ) {
			return;
		}

		// Clear first: WooCommerce removes options that do not fit the previous selection.
		this.restoring = true;
		this.$selects.val( '' ).trigger( 'change' );
		this.$selects.each( function () {
			var value = target[ self.key( this ) ];
			var exists = $( this ).find( 'option' ).filter( function () {
				return this.value === value;
			} ).length;
			if ( value && exists ) {
				$( this ).val( value ).trigger( 'change' );
			}
		} );
		this.restoring = false;
		this.urlDirty = false;
	};

	$( document ).on( 'click', '.mdvs-copy-button', function () {
		var $button = $( this );
		var $form = $button.closest( 'form' );
		var $status = $button.siblings( '.mdvs-copy-status' );
		var url = new URL( $button.data( 'url' ), window.location.href );
		$form.find( '.variations select' ).each( function () {
			if ( this.value ) {
				url.searchParams.set( this.getAttribute( 'data-attribute_name' ) || this.name, this.value );
			}
		} );

		function done( ok ) {
			$status.text( ok ? MDVS.i18n.copied : MDVS.i18n.copyFailed + ' ' + url.href );
		}
		function legacy() {
			// The clipboard API needs HTTPS; this still works on plain HTTP.
			var $input = $( '<textarea readonly class="mdvs-offscreen"></textarea>' ).val( url.href ).appendTo( $form );
			var ok = false;
			$input[ 0 ].select();
			try {
				ok = document.execCommand( 'copy' );
			} catch ( error ) {
				MDVS.warn( 'Copy failed', error );
			}
			$input.remove();
			$button.trigger( 'focus' );
			done( ok );
		}
		if ( window.navigator.clipboard && window.isSecureContext ) {
			window.navigator.clipboard.writeText( url.href ).then( function () {
				done( true );
			}, legacy );
		} else {
			legacy();
		}
	} );

	/* ---------- Start ---------- */

	// WooCommerce announces every form it starts, including those in quick views.
	$( document ).on( 'wc_variation_form', function ( event ) {
		var $form = $( event.target );
		if ( $form.is( 'form' ) && $form.find( '.mdvs-field' ).length ) {
			$form.data( 'mdvs', new Form( $form ) );
		}
	} );

	// Some quick views insert a form and never start it.
	if ( MDVS.quickView && ! MDVS.product && window.MutationObserver ) {
		$( function () {
			var pending = 0;
			new MutationObserver( function () {
				clearTimeout( pending );
				pending = setTimeout( function () {
					$( '.variations_form' ).has( '.mdvs-field' ).each( function () {
						var $form = $( this );
						if ( ! $form.data( 'mdvs' ) && $.fn.wc_variation_form && window.wc_add_to_cart_variation_params ) {
							$form.wc_variation_form();
						}
					} );
				}, 400 );
			} ).observe( document.body, { childList: true, subtree: true } );
		} );
	}
}( jQuery, window, document ) );
