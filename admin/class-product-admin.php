<?php
/**
 * "Variation Swatches" tab in the product data box.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

use WC_Product;

defined( 'ABSPATH' ) || exit;

/**
 * Product edit screen.
 */
final class Product_Admin {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	/**
	 * Add the tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['mdvs'] = array(
			'label'    => __( 'Variation Swatches', 'manpreetdev-variation-swatches' ),
			'target'   => 'mdvs_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Print the panel.
	 *
	 * Controls use data-name and are sent as one JSON field, because a product with many options would
	 * otherwise exceed the PHP max_input_vars limit and lose other product data.
	 */
	public static function panel() {
		global $product_object;
		if ( ! $product_object instanceof WC_Product ) {
			return;
		}
		$saved = Product_Settings::get( $product_object );
		?>
		<div id="mdvs_product_data" class="panel woocommerce_options_panel hidden">
			<input type="hidden" name="mdvs_product" value="">
			<div class="mdvs-product-body">
				<div class="mdvs-row">
					<label class="mdvs-label" for="mdvs-enabled"><?php esc_html_e( 'Use swatches for this product', 'manpreetdev-variation-swatches' ); ?></label>
					<div class="mdvs-control">
						<?php Fields::control( 'mdvs[enabled]', 'mdvs-enabled', Settings::field( 'toggle', '', 'yes' ), 'yes' === $product_object->get_meta( Product_Settings::DISABLED ) ? 'no' : 'yes', 'data-name' ); ?>
					</div>
				</div>
				<details class="mdvs-box-details">
					<summary><?php esc_html_e( 'All attributes of this product', 'manpreetdev-variation-swatches' ); ?></summary>
					<?php Fields::rows( Product_Settings::fields(), $saved, 'mdvs', 'mdvs-all', 'data-name' ); ?>
				</details>
				<?php
				$index = 0;
				foreach ( $product_object->get_attributes() as $attribute ) {
					if ( $attribute instanceof \WC_Product_Attribute ) {
						self::attribute( $index++, $product_object, $attribute, $saved['attributes'][ sanitize_title( $attribute->get_name() ) ] ?? array() );
					}
				}
				if ( ! $index ) {
					echo '<p>' . esc_html__( 'Add attributes to this product and save it to customize their swatches.', 'manpreetdev-variation-swatches' ) . '</p>';
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings of one attribute and its options.
	 *
	 * @param int                   $index     Row number.
	 * @param WC_Product            $product   Product.
	 * @param \WC_Product_Attribute $attribute Attribute.
	 * @param array                 $saved     Saved overrides.
	 */
	private static function attribute( $index, WC_Product $product, $attribute, array $saved ) {
		$name    = $attribute->get_name();
		$type    = Product_Settings::resolve( $product, $name )['type'];
		$base    = "mdvs[attributes][$index]";
		$options = array();
		if ( $attribute->is_taxonomy() ) {
			foreach ( (array) $attribute->get_terms() as $term ) {
				$options[ $term->slug ] = array( $term->name, Term_Meta::get( $term->term_id ) );
			}
		} else {
			foreach ( $attribute->get_options() as $option ) {
				$options[ $option ] = array( $option, Term_Meta::blank() );
			}
		}
		?>
		<details class="mdvs-box-details">
			<summary>
				<?php echo esc_html( wc_attribute_label( $name, $product ) ); ?>
				<span class="mdvs-tag"><?php echo esc_html( Settings::types()[ $type ] ); ?></span>
				<?php if ( $saved ) : ?>
					<span class="mdvs-tag is-changed"><?php esc_html_e( 'Customized', 'manpreetdev-variation-swatches' ); ?></span>
				<?php endif; ?>
			</summary>
			<input type="hidden" data-name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $name ); ?>">
			<?php Fields::rows( Product_Settings::attribute_fields(), $saved, $base, "mdvs-a$index", 'data-name' ); ?>
			<h4><?php esc_html_e( 'Options', 'manpreetdev-variation-swatches' ); ?></h4>
			<?php
			$row = 0;
			foreach ( $options as $value => $option ) {
				$values = $saved['terms'][ $value ] ?? array();
				$chip   = Product_Page::chip( array_merge( $option[1], $values ), $type );
				printf( '<details class="mdvs-option"><summary>%s%s%s</summary>', $chip, esc_html( $option[0] ), $values ? ' <span class="mdvs-tag is-changed">' . esc_html__( 'Customized', 'manpreetdev-variation-swatches' ) . '</span>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chip() escapes its output.
				printf( '<input type="hidden" data-name="%s[terms][%d][value]" value="%s">', esc_attr( $base ), (int) $row, esc_attr( $value ) );
				Fields::rows( Product_Settings::term_fields(), $values, "{$base}[terms][$row]", "mdvs-a$index-t$row", 'data-name' );
				echo '</details>';
				++$row;
			}
			?>
		</details>
		<?php
	}

	/**
	 * Save the panel. WooCommerce has verified its nonce and the edit capability before this action.
	 *
	 * @param WC_Product $product Product about to be saved.
	 */
	public static function save( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- See above; values are sanitized per field.
		$json = isset( $_POST['mdvs_product'] ) && is_string( $_POST['mdvs_product'] ) ? wp_unslash( $_POST['mdvs_product'] ) : '';
		$raw  = '' !== $json ? json_decode( $json, true ) : null;
		if ( ! is_array( $raw ) ) {
			return; // Empty without JavaScript: keep what is stored.
		}

		if ( 'no' === ( $raw['enabled'] ?? 'yes' ) ) {
			$product->update_meta_data( Product_Settings::DISABLED, 'yes' );
		} else {
			$product->delete_meta_data( Product_Settings::DISABLED );
		}

		$data = Product_Settings::sanitize( $raw );
		if ( $data ) {
			$product->update_meta_data( Product_Settings::KEY, $data );
		} else {
			$product->delete_meta_data( Product_Settings::KEY );
		}
	}
}
