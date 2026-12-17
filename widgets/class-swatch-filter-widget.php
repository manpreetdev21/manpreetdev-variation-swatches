<?php
/**
 * Swatch filter widget.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Widget around Product_Filter.
 */
class Swatch_Filter_Widget extends \WC_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		$yes_no = array(
			'yes' => __( 'Yes', 'manpreetdev-variation-swatches' ),
			'no'  => __( 'No', 'manpreetdev-variation-swatches' ),
		);

		$this->widget_cssclass    = 'woocommerce mdvs-filter-widget';
		$this->widget_description = __( 'Filter products by attribute with color, image and label swatches.', 'manpreetdev-variation-swatches' );
		$this->widget_id          = 'mdvs_swatch_filter';
		$this->widget_name        = __( 'Swatch Product Filter', 'manpreetdev-variation-swatches' );
		$this->settings           = array(
			'title'      => array(
				'type'  => 'text',
				'std'   => __( 'Filter by', 'manpreetdev-variation-swatches' ),
				'label' => __( 'Title', 'manpreetdev-variation-swatches' ),
			),
			'attribute'  => array(
				'type'    => 'select',
				'std'     => '',
				'label'   => __( 'Attribute', 'manpreetdev-variation-swatches' ),
				'options' => Settings::attribute_choices(),
			),
			'query_type' => array(
				'type'    => 'select',
				'std'     => 'and',
				'label'   => __( 'When several options are active', 'manpreetdev-variation-swatches' ),
				'options' => array(
					'and' => __( 'Products must have all of them (AND)', 'manpreetdev-variation-swatches' ),
					'or'  => __( 'Products may have any of them (OR)', 'manpreetdev-variation-swatches' ),
				),
			),
			'ajax'       => array(
				'type'    => 'select',
				'std'     => 'yes',
				'label'   => __( 'Update products without reloading the page', 'manpreetdev-variation-swatches' ),
				'options' => $yes_no,
			),
			'counts'     => array(
				'type'    => 'select',
				'std'     => 'no',
				'label'   => __( 'Show product counts', 'manpreetdev-variation-swatches' ),
				'options' => $yes_no,
			),
			'labels'     => array(
				'type'    => 'select',
				'std'     => 'no',
				'label'   => __( 'Show names under color and image swatches', 'manpreetdev-variation-swatches' ),
				'options' => $yes_no,
			),
		);
		parent::__construct();
	}

	/**
	 * Print the widget.
	 *
	 * @param array $args     Sidebar arguments.
	 * @param array $instance Saved options.
	 */
	public function widget( $args, $instance ) {
		$options   = array_merge( $instance, array( 'title' => '' ) );
		$attribute = $options['attribute'] ?? '';
		if ( '' === $attribute ) {
			// WC_Widget shows the first choice when nothing was saved.
			$options['attribute'] = (string) array_key_first( Settings::attribute_choices() );
		}
		$html = Product_Filter::render( $options );
		if ( '' === $html ) {
			return;
		}
		$this->widget_start( $args, $instance );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped templates.
		$this->widget_end( $args );
	}
}
