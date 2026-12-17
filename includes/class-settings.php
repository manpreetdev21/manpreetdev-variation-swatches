<?php
/**
 * Global settings: one schema drives defaults, sanitizing, the admin screens and the CSS variables.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Settings store.
 *
 * Field keys: type, label, default, and optionally choices, min, max, step, empty (blank allowed), desc,
 * css (variable name), unit, blank (CSS value used when empty), show_if (other field => value).
 */
final class Settings {

	const OPTION = 'mdvs_settings';

	/**
	 * Schema cache.
	 *
	 * @var array|null
	 */
	private static $schema = null;

	/**
	 * Merged values cache.
	 *
	 * @var array|null
	 */
	private static $values = null;

	/**
	 * Swatch types offered everywhere.
	 *
	 * @return array<string,string>
	 */
	public static function types() {
		return array(
			'select'     => __( 'Dropdown (no swatches)', 'manpreetdev-variation-swatches' ),
			'color'      => __( 'Color (single, dual, multi, gradient)', 'manpreetdev-variation-swatches' ),
			'image'      => __( 'Image', 'manpreetdev-variation-swatches' ),
			'label'      => __( 'Label / button', 'manpreetdev-variation-swatches' ),
			'radio'      => __( 'Radio button', 'manpreetdev-variation-swatches' ),
			'image_text' => __( 'Image + text', 'manpreetdev-variation-swatches' ),
		);
	}

	/**
	 * Swatch shapes.
	 *
	 * @return array<string,string>
	 */
	public static function shapes() {
		return array(
			'circle'  => __( 'Circle / pill', 'manpreetdev-variation-swatches' ),
			'square'  => __( 'Square', 'manpreetdev-variation-swatches' ),
			'rounded' => __( 'Rounded square', 'manpreetdev-variation-swatches' ),
			'custom'  => __( 'Custom corner radius', 'manpreetdev-variation-swatches' ),
		);
	}

	/**
	 * Image fit choices.
	 *
	 * @return array<string,string>
	 */
	public static function fits() {
		return array(
			'cover'   => __( 'Crop to fill', 'manpreetdev-variation-swatches' ),
			'contain' => __( 'Show the whole image', 'manpreetdev-variation-swatches' ),
		);
	}

	/**
	 * Image focal points.
	 *
	 * @return array<string,string>
	 */
	public static function positions() {
		return array(
			'center' => __( 'Center', 'manpreetdev-variation-swatches' ),
			'top'    => __( 'Top', 'manpreetdev-variation-swatches' ),
			'bottom' => __( 'Bottom', 'manpreetdev-variation-swatches' ),
			'left'   => __( 'Left', 'manpreetdev-variation-swatches' ),
			'right'  => __( 'Right', 'manpreetdev-variation-swatches' ),
		);
	}

	/**
	 * Generic field.
	 *
	 * @param string $type    Field type.
	 * @param string $label   Label.
	 * @param mixed  $default Default value.
	 * @param array  $extra   Other keys.
	 * @return array
	 */
	public static function field( $type, $label, $default, array $extra = array() ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.defaultFound
		return array(
			'type'    => $type,
			'label'   => $label,
			'default' => $default,
		) + $extra;
	}

	/**
	 * Select field.
	 *
	 * @param string $label   Label.
	 * @param string $default Default choice.
	 * @param array  $choices Choices.
	 * @param array  $extra   Other keys.
	 * @return array
	 */
	public static function select( $label, $default, array $choices, array $extra = array() ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.defaultFound
		return self::field( 'select', $label, $default, array( 'choices' => $choices ) + $extra );
	}

	/**
	 * Whole-number field.
	 *
	 * @param string $label   Label.
	 * @param string $default Default.
	 * @param int    $min     Minimum.
	 * @param int    $max     Maximum.
	 * @param array  $extra   Other keys.
	 * @return array
	 */
	public static function number( $label, $default, $min, $max, array $extra = array() ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.defaultFound
		return self::field(
			'number',
			$label,
			$default,
			array(
				'min' => $min,
				'max' => $max,
			) + $extra
		);
	}

	/**
	 * Pixel field bound to a CSS variable.
	 *
	 * @param string $label   Label.
	 * @param string $default Default.
	 * @param int    $min     Minimum.
	 * @param int    $max     Maximum.
	 * @param string $css     CSS variable.
	 * @param array  $extra   Other keys.
	 * @return array
	 */
	private static function px( $label, $default, $min, $max, $css, array $extra = array() ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.defaultFound
		return self::number(
			$label,
			$default,
			$min,
			$max,
			array(
				'css'  => $css,
				'unit' => 'px',
			) + $extra
		);
	}

	/**
	 * Color, and opacity where it applies, of one swatch state.
	 *
	 * @param string $state    State key.
	 * @param array  $defaults Background, text and border.
	 * @param string $opacity  Default opacity in percent, or '' when the state has none.
	 * @return array
	 */
	private static function state( $state, array $defaults, $opacity = '' ) {
		$css    = 'normal' === $state ? '--mdvs-' : "--mdvs-{$state}-";
		$fields = array(
			"{$state}_bg"     => self::field(
				'color',
				__( 'Background', 'manpreetdev-variation-swatches' ),
				$defaults[0],
				array(
					'empty' => true,
					'css'   => "{$css}bg",
					'blank' => 'transparent',
				)
			),
			"{$state}_text"   => self::field(
				'color',
				__( 'Text', 'manpreetdev-variation-swatches' ),
				$defaults[1],
				array(
					'empty' => true,
					'css'   => "{$css}text",
					'blank' => 'inherit',
				)
			),
			"{$state}_border" => self::field(
				'color',
				__( 'Border', 'manpreetdev-variation-swatches' ),
				$defaults[2],
				array(
					'empty' => true,
					'css'   => "{$css}border",
					'blank' => 'transparent',
				)
			),
		);
		if ( '' !== $opacity ) {
			$fields[ "{$state}_opacity" ] = self::number(
				__( 'Opacity (%)', 'manpreetdev-variation-swatches' ),
				$opacity,
				10,
				100,
				array(
					'css'  => "{$css}opacity",
					'unit' => '%',
				)
			);
		}
		return $fields;
	}

	/**
	 * Full schema: tab => title, sections => title, desc, fields.
	 *
	 * @return array
	 */
	public static function schema() {
		if ( null === self::$schema ) {
			self::$schema = array(
				'general'  => array(
					'title'    => __( 'General Settings', 'manpreetdev-variation-swatches' ),
					'sections' => self::general(),
				),
				'design'   => array(
					'title'    => __( 'Swatch Design', 'manpreetdev-variation-swatches' ),
					'sections' => self::design(),
					'preview'  => true,
				),
				'product'  => array(
					'title'    => __( 'Product Page', 'manpreetdev-variation-swatches' ),
					'sections' => self::product(),
				),
				'archive'  => array(
					'title'    => __( 'Shop & Archive', 'manpreetdev-variation-swatches' ),
					'sections' => self::archive(),
				),
				'tooltip'  => array(
					'title'    => __( 'Tooltip Settings', 'manpreetdev-variation-swatches' ),
					'sections' => self::tooltip(),
					'preview'  => true,
				),
				'stock'    => array(
					'title'    => __( 'Stock Settings', 'manpreetdev-variation-swatches' ),
					'sections' => self::stock(),
					'preview'  => true,
				),
				'advanced' => array(
					'title'    => __( 'Advanced Settings', 'manpreetdev-variation-swatches' ),
					'sections' => self::advanced(),
				),
			);
		}
		return self::$schema;
	}

	/**
	 * General tab.
	 *
	 * @return array
	 */
	private static function general() {
		return array(
			'swatches' => array(
				'title'  => __( 'Swatches', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'enabled'      => self::field( 'toggle', __( 'Enable variation swatches', 'manpreetdev-variation-swatches' ), 'yes', array( 'desc' => __( 'Turns swatches on for product pages and quick views. Individual products can opt out.', 'manpreetdev-variation-swatches' ) ) ),
					'default_type' => self::select( __( 'Attributes without a swatch type', 'manpreetdev-variation-swatches' ), 'label', array_intersect_key( self::types(), array_flip( array( 'select', 'label', 'radio' ) ) ), array( 'desc' => __( 'Used for custom product attributes and for global attributes you have not configured yet.', 'manpreetdev-variation-swatches' ) ) ),
				),
			),
			'orders'   => array(
				'title'  => __( 'Cart, checkout and orders', 'manpreetdev-variation-swatches' ),
				'desc'   => __( 'Shows a small swatch next to the purchased variation. Display only: cart and order data are never changed.', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'show_cart'      => self::field( 'toggle', __( 'Cart page', 'manpreetdev-variation-swatches' ), 'yes' ),
					'show_mini_cart' => self::field( 'toggle', __( 'Mini cart', 'manpreetdev-variation-swatches' ), 'yes' ),
					'show_checkout'  => self::field( 'toggle', __( 'Checkout', 'manpreetdev-variation-swatches' ), 'yes' ),
					'show_order'     => self::field( 'toggle', __( 'Order confirmation and order details', 'manpreetdev-variation-swatches' ), 'yes' ),
					'show_email'     => self::field( 'toggle', __( 'Order emails (HTML emails only)', 'manpreetdev-variation-swatches' ), 'no' ),
				),
			),
		);
	}

	/**
	 * Swatch design tab.
	 *
	 * @return array
	 */
	private static function design() {
		return array(
			'size'     => array(
				'title'  => __( 'Size and shape', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'shape'         => self::select( __( 'Shape', 'manpreetdev-variation-swatches' ), 'circle', self::shapes() ),
					'radius'        => self::px( __( 'Corner radius (px)', 'manpreetdev-variation-swatches' ), '12', 0, 200, '--mdvs-radius-custom', array( 'show_if' => array( 'shape' => 'custom' ) ) ),
					'width'         => self::px( __( 'Width (px)', 'manpreetdev-variation-swatches' ), '38', 10, 400, '--mdvs-w', array( 'desc' => __( 'Label swatches use this as their minimum width.', 'manpreetdev-variation-swatches' ) ) ),
					'height'        => self::px( __( 'Height (px)', 'manpreetdev-variation-swatches' ), '38', 10, 400, '--mdvs-h' ),
					'mobile_width'  => self::number(
						__( 'Mobile width (px)', 'manpreetdev-variation-swatches' ),
						'',
						10,
						400,
						array(
							'empty' => true,
							'desc'  => __( 'Screens up to 767px. Leave empty to keep the desktop size.', 'manpreetdev-variation-swatches' ),
						)
					),
					'mobile_height' => self::number( __( 'Mobile height (px)', 'manpreetdev-variation-swatches' ), '', 10, 400, array( 'empty' => true ) ),
					'border_width'  => self::px( __( 'Border width (px)', 'manpreetdev-variation-swatches' ), '1', 0, 20, '--mdvs-bw' ),
					'padding'       => self::px( __( 'Gap between border and color or image (px)', 'manpreetdev-variation-swatches' ), '2', 0, 30, '--mdvs-pad' ),
				),
			),
			'layout'   => array(
				'title'  => __( 'Layout', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'layout'    => self::select(
						__( 'Layout', 'manpreetdev-variation-swatches' ),
						'wrap',
						array(
							'wrap'   => __( 'Wrap onto new lines', 'manpreetdev-variation-swatches' ),
							'stack'  => __( 'One per line', 'manpreetdev-variation-swatches' ),
							'scroll' => __( 'Single scrolling row', 'manpreetdev-variation-swatches' ),
						)
					),
					'alignment' => self::select( __( 'Alignment', 'manpreetdev-variation-swatches' ), 'flex-start', self::alignments(), array( 'css' => '--mdvs-align' ) ),
					'gap_x'     => self::px( __( 'Horizontal spacing (px)', 'manpreetdev-variation-swatches' ), '8', 0, 80, '--mdvs-gap-x' ),
					'gap_y'     => self::px( __( 'Vertical spacing (px)', 'manpreetdev-variation-swatches' ), '8', 0, 80, '--mdvs-gap-y' ),
				),
			),
			'type'     => array(
				'title'  => __( 'Text', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'font_size'   => self::px( __( 'Font size (px)', 'manpreetdev-variation-swatches' ), '14', 8, 60, '--mdvs-fs' ),
					'font_weight' => self::select(
						__( 'Font weight', 'manpreetdev-variation-swatches' ),
						'400',
						array(
							'400' => __( 'Regular', 'manpreetdev-variation-swatches' ),
							'500' => __( 'Medium', 'manpreetdev-variation-swatches' ),
							'600' => __( 'Semi-bold', 'manpreetdev-variation-swatches' ),
							'700' => __( 'Bold', 'manpreetdev-variation-swatches' ),
						),
						array( 'css' => '--mdvs-fw' )
					),
					'uppercase'   => self::field( 'toggle', __( 'Uppercase labels', 'manpreetdev-variation-swatches' ), 'no' ),
				),
			),
			'images'   => array(
				'title'  => __( 'Images and image + text', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'image_fit'      => self::select( __( 'Image cropping', 'manpreetdev-variation-swatches' ), 'cover', self::fits(), array( 'css' => '--mdvs-fit' ) ),
					'image_position' => self::select( __( 'Image focus', 'manpreetdev-variation-swatches' ), 'center', self::positions(), array( 'css' => '--mdvs-pos' ) ),
					'it_position'    => self::select(
						__( 'Image + text: image position', 'manpreetdev-variation-swatches' ),
						'row',
						array(
							'row'            => __( 'Before the text', 'manpreetdev-variation-swatches' ),
							'row-reverse'    => __( 'After the text', 'manpreetdev-variation-swatches' ),
							'column'         => __( 'Above the text', 'manpreetdev-variation-swatches' ),
							'column-reverse' => __( 'Below the text', 'manpreetdev-variation-swatches' ),
						),
						array( 'css' => '--mdvs-it-dir' )
					),
					'it_gap'         => self::px( __( 'Image + text: spacing (px)', 'manpreetdev-variation-swatches' ), '8', 0, 60, '--mdvs-it-gap' ),
					'it_font_size'   => self::px( __( 'Image + text: font size (px)', 'manpreetdev-variation-swatches' ), '14', 8, 60, '--mdvs-it-fs' ),
					'it_text_align'  => self::select(
						__( 'Image + text: text alignment', 'manpreetdev-variation-swatches' ),
						'start',
						array(
							'start'  => __( 'Start', 'manpreetdev-variation-swatches' ),
							'center' => __( 'Center', 'manpreetdev-variation-swatches' ),
							'end'    => __( 'End', 'manpreetdev-variation-swatches' ),
						),
						array( 'css' => '--mdvs-it-align' )
					),
				),
			),
			'radio'    => array(
				'title'  => __( 'Radio buttons', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'radio_size'  => self::px( __( 'Radio size (px)', 'manpreetdev-variation-swatches' ), '18', 10, 60, '--mdvs-radio' ),
					'radio_color' => self::field( 'color', __( 'Selected radio color', 'manpreetdev-variation-swatches' ), '#111827', array( 'css' => '--mdvs-radio-color' ) ),
					'radio_frame' => self::field( 'toggle', __( 'Frame each radio option', 'manpreetdev-variation-swatches' ), 'no' ),
				),
			),
			'normal'   => array(
				'title'  => __( 'State: normal', 'manpreetdev-variation-swatches' ),
				'desc'   => __( 'Color and image swatches show the background in the gap behind them. Text colors apply to labels, framed radio buttons and image + text.', 'manpreetdev-variation-swatches' ),
				'fields' => self::state( 'normal', array( '#ffffff', '#1f2937', '#8b93a1' ) ),
			),
			'hover'    => array(
				'title'  => __( 'State: hover', 'manpreetdev-variation-swatches' ),
				'fields' => self::state( 'hover', array( '#f3f4f6', '#111827', '#374151' ) ) + array(
					'hover_effect' => self::select(
						__( 'Hover effect', 'manpreetdev-variation-swatches' ),
						'none',
						array(
							'none'   => __( 'None', 'manpreetdev-variation-swatches' ),
							'grow'   => __( 'Grow', 'manpreetdev-variation-swatches' ),
							'lift'   => __( 'Lift', 'manpreetdev-variation-swatches' ),
							'shadow' => __( 'Shadow', 'manpreetdev-variation-swatches' ),
						)
					),
				),
			),
			'selected' => array(
				'title'  => __( 'State: selected', 'manpreetdev-variation-swatches' ),
				'fields' => self::state( 'selected', array( '#111827', '#ffffff', '#111827' ) ) + array(
					'selected_check' => self::field( 'toggle', __( 'Show a check mark on color and image swatches', 'manpreetdev-variation-swatches' ), 'yes' ),
				),
			),
			'disabled' => array(
				'title'  => __( 'State: unavailable combination', 'manpreetdev-variation-swatches' ),
				'fields' => self::state( 'disabled', array( '#f3f4f6', '#4b5563', '#c9ced6' ), '45' ),
			),
			'oos'      => array(
				'title'  => __( 'State: out of stock', 'manpreetdev-variation-swatches' ),
				'fields' => self::state( 'oos', array( '#f9fafb', '#4b5563', '#c9ced6' ), '65' ) + array(
					'cross_color' => self::field( 'color', __( 'Cross-out line', 'manpreetdev-variation-swatches' ), '#b91c1c', array( 'css' => '--mdvs-cross' ) ),
				),
			),
			'focus'    => array(
				'title'  => __( 'State: keyboard focus', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'focus_color' => self::field( 'color', __( 'Focus ring color', 'manpreetdev-variation-swatches' ), '#2563eb', array( 'css' => '--mdvs-focus' ) ),
					'focus_width' => self::px( __( 'Focus ring width (px)', 'manpreetdev-variation-swatches' ), '2', 1, 10, '--mdvs-focus-w' ),
				),
			),
		);
	}

	/**
	 * Flexbox alignments.
	 *
	 * @return array<string,string>
	 */
	private static function alignments() {
		return array(
			'flex-start' => __( 'Start', 'manpreetdev-variation-swatches' ),
			'center'     => __( 'Center', 'manpreetdev-variation-swatches' ),
			'flex-end'   => __( 'End', 'manpreetdev-variation-swatches' ),
		);
	}

	/**
	 * Product page tab.
	 *
	 * @return array
	 */
	private static function product() {
		return array(
			'selection' => array(
				'title'  => __( 'Selection', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'show_selected_name' => self::field( 'toggle', __( 'Show the selected option next to the attribute name', 'manpreetdev-variation-swatches' ), 'yes' ),
					'name_separator'     => self::field( 'text', __( 'Separator', 'manpreetdev-variation-swatches' ), ':', array( 'show_if' => array( 'show_selected_name' => 'yes' ) ) ),
					'show_option_label'  => self::field( 'toggle', __( 'Show names under color and image swatches', 'manpreetdev-variation-swatches' ), 'no' ),
					'label_above'        => self::field( 'toggle', __( 'Place attribute names above the swatches', 'manpreetdev-variation-swatches' ), 'yes' ),
					'deselect'           => self::field( 'toggle', __( 'Click a selected swatch again to clear it', 'manpreetdev-variation-swatches' ), 'yes' ),
					'max_visible'        => self::number( __( 'Swatches shown before "more"', 'manpreetdev-variation-swatches' ), '0', 0, 500, array( 'desc' => __( '0 shows every swatch.', 'manpreetdev-variation-swatches' ) ) ),
					'attributes_table'   => self::field( 'toggle', __( 'Show swatches in the Additional information table', 'manpreetdev-variation-swatches' ), 'no', array( 'desc' => __( 'Works for simple and variable products.', 'manpreetdev-variation-swatches' ) ) ),
				),
			),
			'gallery'   => array(
				'title'  => __( 'Product gallery', 'manpreetdev-variation-swatches' ),
				'desc'   => __( 'WooCommerce swaps the image or gallery when a full variation is selected.', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'partial_image' => self::field( 'toggle', __( 'Also change the image on a partial selection', 'manpreetdev-variation-swatches' ), 'yes', array( 'desc' => __( 'For example, picking a color shows that color before a size is chosen. Applies when every matching variation shares one image.', 'manpreetdev-variation-swatches' ) ) ),
				),
			),
			'url'       => array(
				'title'  => __( 'Variation URLs', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'variation_url' => self::field( 'toggle', __( 'Update the page URL with the selection', 'manpreetdev-variation-swatches' ), 'yes', array( 'desc' => __( 'Shared links, refresh and the back and forward buttons restore the selection.', 'manpreetdev-variation-swatches' ) ) ),
					'copy_url'      => self::field( 'toggle', __( 'Show a "copy link" button for the selected variation', 'manpreetdev-variation-swatches' ), 'no' ),
					'copy_url_text' => self::field( 'text', __( 'Button text', 'manpreetdev-variation-swatches' ), __( 'Copy link to this option', 'manpreetdev-variation-swatches' ), array( 'show_if' => array( 'copy_url' => 'yes' ) ) ),
				),
			),
		);
	}

	/**
	 * Shop and archive tab.
	 *
	 * @return array
	 */
	private static function archive() {
		$if_select = array( 'show_if' => array( 'archive_select' => 'yes' ) );
		return array(
			'display' => array(
				'title'  => __( 'Display', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'archive_enabled'    => self::field( 'toggle', __( 'Show swatches in product lists', 'manpreetdev-variation-swatches' ), 'yes' ),
					'archive_contexts'   => self::field(
						'multicheck',
						__( 'Where', 'manpreetdev-variation-swatches' ),
						array( 'shop', 'related', 'up-sells', 'cross-sells', 'other' ),
						array(
							'choices' => array(
								'shop'        => __( 'Shop, category and tag pages', 'manpreetdev-variation-swatches' ),
								'related'     => __( 'Related products', 'manpreetdev-variation-swatches' ),
								'up-sells'    => __( 'Upsells', 'manpreetdev-variation-swatches' ),
								'cross-sells' => __( 'Cross-sells', 'manpreetdev-variation-swatches' ),
								'other'       => __( 'Product shortcodes, blocks and other lists', 'manpreetdev-variation-swatches' ),
							),
						)
					),
					'archive_position'   => self::select(
						__( 'Position', 'manpreetdev-variation-swatches' ),
						'before_button',
						array(
							'before_button' => __( 'Before the button', 'manpreetdev-variation-swatches' ),
							'after_button'  => __( 'After the button', 'manpreetdev-variation-swatches' ),
							'manual'        => __( 'Only where I use the [mdvs_swatches] shortcode', 'manpreetdev-variation-swatches' ),
						)
					),
					'archive_attributes' => self::field(
						'multicheck',
						__( 'Attributes to show', 'manpreetdev-variation-swatches' ),
						array(),
						array(
							'choices' => array( __CLASS__, 'attribute_choices' ),
							'desc'    => __( 'None checked shows every variation attribute that has swatches. Add to cart from the list needs all attributes of a product to be shown.', 'manpreetdev-variation-swatches' ),
						)
					),
					'archive_max'        => self::number( __( 'Maximum visible swatches', 'manpreetdev-variation-swatches' ), '5', 0, 100, array( 'desc' => __( 'Per attribute. 0 shows every swatch.', 'manpreetdev-variation-swatches' ) ) ),
					'archive_more_text'  => self::field( 'text', __( '"More" text', 'manpreetdev-variation-swatches' ), __( '+{count} more', 'manpreetdev-variation-swatches' ) ),
					'archive_more'       => self::select(
						__( '"More" opens', 'manpreetdev-variation-swatches' ),
						'expand',
						array(
							'expand' => __( 'The remaining swatches', 'manpreetdev-variation-swatches' ),
							'link'   => __( 'The product page', 'manpreetdev-variation-swatches' ),
						)
					),
					'archive_width'      => self::px( __( 'Swatch width (px)', 'manpreetdev-variation-swatches' ), '28', 10, 200, '' ),
					'archive_height'     => self::px( __( 'Swatch height (px)', 'manpreetdev-variation-swatches' ), '28', 10, 200, '' ),
					'archive_align'      => self::select( __( 'Alignment', 'manpreetdev-variation-swatches' ), 'center', self::alignments() ),
					'archive_tooltip'    => self::field( 'toggle', __( 'Show tooltips', 'manpreetdev-variation-swatches' ), 'yes' ),
				),
			),
			'actions' => array(
				'title'  => __( 'Selection and cart', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'archive_select'      => self::field( 'toggle', __( 'Select variations in the list', 'manpreetdev-variation-swatches' ), 'yes', array( 'desc' => __( 'Off: each swatch links to the product page with that option selected.', 'manpreetdev-variation-swatches' ) ) ),
					'archive_names'       => self::field( 'toggle', __( 'Show the selected option names', 'manpreetdev-variation-swatches' ), 'yes', $if_select ),
					'archive_cart'        => self::field( 'toggle', __( 'AJAX add to cart for the selected variation', 'manpreetdev-variation-swatches' ), 'yes', $if_select ),
					'archive_button_text' => self::field( 'text', __( 'Button text when a variation is selected', 'manpreetdev-variation-swatches' ), __( 'Add to cart', 'manpreetdev-variation-swatches' ), $if_select ),
				),
			),
		);
	}

	/**
	 * Tooltip tab.
	 *
	 * @return array
	 */
	private static function tooltip() {
		return array(
			'content' => array(
				'title'  => __( 'Content', 'manpreetdev-variation-swatches' ),
				'desc'   => __( 'Tooltips show the custom tooltip text of an option, or its name. They open on hover, on keyboard focus and briefly on tap.', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'tooltip'            => self::field( 'toggle', __( 'Enable tooltips', 'manpreetdev-variation-swatches' ), 'yes' ),
					'tooltip_image'      => self::field( 'toggle', __( 'Show a larger image for image swatches', 'manpreetdev-variation-swatches' ), 'yes', array( 'desc' => __( 'A tooltip image set on an option is always shown.', 'manpreetdev-variation-swatches' ) ) ),
					'tooltip_color'      => self::field( 'toggle', __( 'Show a larger color sample for color swatches', 'manpreetdev-variation-swatches' ), 'no' ),
					'tooltip_price'      => self::field( 'toggle', __( 'Show the variation price', 'manpreetdev-variation-swatches' ), 'no' ),
					'tooltip_image_size' => self::px( __( 'Image and color sample size (px)', 'manpreetdev-variation-swatches' ), '110', 30, 400, '--mdvs-tip-img' ),
				),
			),
			'look'    => array(
				'title'  => __( 'Look and behavior', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'tooltip_bg'           => self::field( 'color', __( 'Background', 'manpreetdev-variation-swatches' ), '#111827', array( 'css' => '--mdvs-tip-bg' ) ),
					'tooltip_text'         => self::field( 'color', __( 'Text', 'manpreetdev-variation-swatches' ), '#ffffff', array( 'css' => '--mdvs-tip-text' ) ),
					'tooltip_border'       => self::field( 'color', __( 'Border', 'manpreetdev-variation-swatches' ), '#111827', array( 'css' => '--mdvs-tip-border' ) ),
					'tooltip_border_width' => self::px( __( 'Border width (px)', 'manpreetdev-variation-swatches' ), '1', 0, 10, '--mdvs-tip-bw' ),
					'tooltip_radius'       => self::px( __( 'Corner radius (px)', 'manpreetdev-variation-swatches' ), '6', 0, 60, '--mdvs-tip-radius' ),
					'tooltip_font_size'    => self::px( __( 'Font size (px)', 'manpreetdev-variation-swatches' ), '13', 8, 40, '--mdvs-tip-fs' ),
					'tooltip_position'     => self::select( __( 'Position', 'manpreetdev-variation-swatches' ), 'top', array_diff_key( self::positions(), array( 'center' => 1 ) ), array( 'desc' => __( 'Moves to the opposite side when there is no room.', 'manpreetdev-variation-swatches' ) ) ),
					'tooltip_animation'    => self::select(
						__( 'Animation', 'manpreetdev-variation-swatches' ),
						'fade',
						array(
							'none'  => __( 'None', 'manpreetdev-variation-swatches' ),
							'fade'  => __( 'Fade', 'manpreetdev-variation-swatches' ),
							'slide' => __( 'Slide', 'manpreetdev-variation-swatches' ),
							'zoom'  => __( 'Zoom', 'manpreetdev-variation-swatches' ),
						)
					),
					'tooltip_delay'        => self::number( __( 'Delay before opening (ms)', 'manpreetdev-variation-swatches' ), '100', 0, 3000, array( 'step' => 50 ) ),
				),
			),
		);
	}

	/**
	 * Stock tab.
	 *
	 * @return array
	 */
	private static function stock() {
		$effects = array(
			'disable' => __( 'Fade and disable', 'manpreetdev-variation-swatches' ),
			'blur'    => __( 'Blur', 'manpreetdev-variation-swatches' ),
			'cross'   => __( 'Cross out', 'manpreetdev-variation-swatches' ),
			'hide'    => __( 'Hide', 'manpreetdev-variation-swatches' ),
		);
		return array(
			'availability' => array(
				'title'  => __( 'Availability', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'unavailable_effect' => self::select( __( 'Options that do not exist for the current selection', 'manpreetdev-variation-swatches' ), 'disable', $effects ),
					'oos_effect'         => self::select( __( 'Out-of-stock options', 'manpreetdev-variation-swatches' ), 'cross', $effects ),
					'oos_clickable'      => self::field( 'toggle', __( 'Let customers select out-of-stock options', 'manpreetdev-variation-swatches' ), 'no', array( 'desc' => __( 'They see the WooCommerce out-of-stock message and cannot add the product to the cart. Not used with "Fade and disable".', 'manpreetdev-variation-swatches' ) ) ),
					'oos_label'          => self::field( 'toggle', __( 'Show an out-of-stock label under the swatch', 'manpreetdev-variation-swatches' ), 'no' ),
					'oos_label_text'     => self::field( 'text', __( 'Label text', 'manpreetdev-variation-swatches' ), __( 'Out of stock', 'manpreetdev-variation-swatches' ), array( 'show_if' => array( 'oos_label' => 'yes' ) ) ),
				),
			),
			'indicator'    => array(
				'title'  => __( 'Stock indicator', 'manpreetdev-variation-swatches' ),
				'desc'   => __( 'Appears under a swatch only when it identifies exactly one variation with managed stock. The WooCommerce "Stock display format" setting is respected, and variations that allow backorders show no quantity.', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'stock_indicator' => self::select(
						__( 'Show remaining stock', 'manpreetdev-variation-swatches' ),
						'none',
						array(
							'none'   => __( 'Never', 'manpreetdev-variation-swatches' ),
							'low'    => __( 'Only when stock is low', 'manpreetdev-variation-swatches' ),
							'always' => __( 'Always', 'manpreetdev-variation-swatches' ),
						)
					),
					'low_stock'       => self::number(
						__( 'Low-stock threshold', 'manpreetdev-variation-swatches' ),
						'',
						1,
						100000,
						array(
							'empty' => true,
							'desc'  => __( 'Leave empty to use the WooCommerce threshold of each product.', 'manpreetdev-variation-swatches' ),
						)
					),
					'stock_text'      => self::field( 'text', __( 'Stock text', 'manpreetdev-variation-swatches' ), __( '{stock} in stock', 'manpreetdev-variation-swatches' ) ),
					'low_stock_text'  => self::field( 'text', __( 'Low-stock text', 'manpreetdev-variation-swatches' ), __( 'Only {stock} left', 'manpreetdev-variation-swatches' ) ),
					'low_stock_color' => self::field( 'color', __( 'Low-stock color', 'manpreetdev-variation-swatches' ), '#b45309', array( 'css' => '--mdvs-low' ) ),
				),
			),
		);
	}

	/**
	 * Advanced tab.
	 *
	 * @return array
	 */
	private static function advanced() {
		return array(
			'performance' => array(
				'title'  => __( 'Performance', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'asset_loading'  => self::select(
						__( 'Load scripts and styles', 'manpreetdev-variation-swatches' ),
						'auto',
						array(
							'auto'   => __( 'Only where swatches can appear', 'manpreetdev-variation-swatches' ),
							'always' => __( 'On every page', 'manpreetdev-variation-swatches' ),
						)
					),
					'ajax_threshold' => self::number( __( 'AJAX variation threshold', 'manpreetdev-variation-swatches' ), '30', 1, 1000, array( 'desc' => __( 'Products with more variations than this load variation details on demand. Swatch availability stays instant either way.', 'manpreetdev-variation-swatches' ) ) ),
				),
			),
			'compat'      => array(
				'title'  => __( 'Compatibility', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'quick_view'      => self::field( 'toggle', __( 'Start swatches in quick-view popups', 'manpreetdev-variation-swatches' ), 'yes', array( 'desc' => __( 'Watches product lists for variation forms added by a theme or quick-view plugin.', 'manpreetdev-variation-swatches' ) ) ),
					'filter_selector' => self::field( 'text', __( 'AJAX filter: page area to refresh', 'manpreetdev-variation-swatches' ), '', array( 'desc' => __( 'CSS selector, for example #main. Leave empty to detect it. If nothing matches, filters reload the page.', 'manpreetdev-variation-swatches' ) ) ),
				),
			),
			'data'        => array(
				'title'  => __( 'Data and debugging', 'manpreetdev-variation-swatches' ),
				'fields' => array(
					'keep_data' => self::field( 'toggle', __( 'Keep settings and swatch designs when the plugin is deleted', 'manpreetdev-variation-swatches' ), 'yes' ),
					'debug_log' => self::field( 'toggle', __( 'Debug log', 'manpreetdev-variation-swatches' ), 'no', array( 'desc' => __( 'Writes to WooCommerce > Status > Logs. Customer data is never logged.', 'manpreetdev-variation-swatches' ) ) ),
				),
			),
		);
	}

	/**
	 * Global attributes as multicheck choices.
	 *
	 * @return array<string,string>
	 */
	public static function attribute_choices() {
		$choices = array();
		foreach ( wc_get_attribute_taxonomies() as $attribute ) {
			$choices[ wc_attribute_taxonomy_name( $attribute->attribute_name ) ] = $attribute->attribute_label;
		}
		return $choices;
	}

	/**
	 * Flat field list, optionally of one tab.
	 *
	 * @param string|null $tab Tab key.
	 * @return array<string,array>
	 */
	public static function fields( $tab = null ) {
		$fields = array();
		foreach ( self::schema() as $key => $definition ) {
			if ( null === $tab || $tab === $key ) {
				foreach ( $definition['sections'] as $section ) {
					$fields += $section['fields'];
				}
			}
		}
		return $fields;
	}

	/**
	 * All settings, defaults included.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		if ( null === self::$values ) {
			$saved        = get_option( self::OPTION, array() );
			self::$values = array_merge( wp_list_pluck( self::fields(), 'default' ), is_array( $saved ) ? $saved : array() );
		}
		return self::$values;
	}

	/**
	 * One setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		return self::all()[ $key ] ?? '';
	}

	/**
	 * Whether a toggle is on.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function on( $key ) {
		return 'yes' === self::get( $key );
	}

	/**
	 * Validate and store settings. Fields that were not submitted keep their value.
	 *
	 * @param array       $raw Unslashed input.
	 * @param string|null $tab Tab that was submitted, or null for a full import.
	 */
	public static function save( array $raw, $tab = null ) {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( self::fields( $tab ) as $key => $field ) {
			if ( array_key_exists( $key, $raw ) ) {
				$saved[ $key ] = self::sanitize( $field, $raw[ $key ] );
			}
		}
		update_option( self::OPTION, $saved, true );
		self::flush();
	}

	/**
	 * Forget the request cache.
	 */
	public static function flush() {
		self::$values = null;
	}

	/**
	 * Sanitize one value against its field. Invalid input falls back to the default, or to blank where blank is allowed.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Unslashed value.
	 * @return mixed
	 */
	public static function sanitize( array $field, $value ) {
		$fallback = empty( $field['empty'] ) ? $field['default'] : '';

		switch ( $field['type'] ) {
			case 'toggle':
				return 'yes' === $value ? 'yes' : 'no';

			case 'select':
				$value = is_scalar( $value ) ? (string) $value : '';
				return array_key_exists( $value, $field['choices'] ) ? $value : $field['default'];

			case 'multicheck':
				$choices = is_callable( $field['choices'] ) ? call_user_func( $field['choices'] ) : $field['choices'];
				return array_values( array_intersect( array_map( 'strval', array_keys( $choices ) ), array_filter( (array) $value, 'is_string' ) ) );

			case 'number':
				return is_scalar( $value ) && is_numeric( $value ) ? (string) (int) min( $field['max'], max( $field['min'], (float) $value ) ) : $fallback;

			case 'color':
				$color = is_string( $value ) ? sanitize_hex_color( trim( $value ) ) : '';
				return $color ? $color : $fallback;

			case 'colors':
				$colors = array_map( 'sanitize_hex_color', array_map( 'trim', array_filter( (array) $value, 'is_string' ) ) );
				return array_slice( array_values( array_filter( $colors ) ), 0, 12 );

			case 'image':
				$id = is_scalar( $value ) ? absint( $value ) : 0;
				return $id && wp_attachment_is_image( $id ) ? $id : 0;

			default:
				return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : $field['default'];
		}
	}

	/**
	 * CSS custom properties for a set of fields.
	 *
	 * @param array $fields Field definitions.
	 * @param array $values Values by key. Blank values are skipped unless the field defines a CSS value for blank.
	 * @return string
	 */
	public static function css_vars( array $fields, array $values ) {
		$css = '';
		foreach ( $fields as $key => $field ) {
			$value = (string) ( ! empty( $field['css'] ) ? ( $values[ $key ] ?? '' ) : '' );
			if ( '' !== $value ) {
				$css .= $field['css'] . ':' . $value . ( $field['unit'] ?? '' ) . ';';
			} elseif ( ! empty( $field['css'] ) && isset( $field['blank'] ) ) {
				$css .= $field['css'] . ':' . $field['blank'] . ';';
			}
		}
		return $css;
	}
}
