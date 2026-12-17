<?php
/**
 * Swatch fields on Products > Attributes and on the term screens of each attribute.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Attribute and term forms.
 */
final class Attribute_Admin {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_after_add_attribute_fields', array( __CLASS__, 'add_attribute' ) );
		add_action( 'woocommerce_after_edit_attribute_fields', array( __CLASS__, 'edit_attribute' ) );
		add_action( 'woocommerce_attribute_added', array( __CLASS__, 'save_attribute' ) );
		add_action( 'woocommerce_attribute_updated', array( __CLASS__, 'save_attribute' ) );

		add_action( 'admin_init', array( __CLASS__, 'term_hooks' ) );
		add_action( 'created_term', array( __CLASS__, 'save_term' ), 10, 3 );
		add_action( 'edited_term', array( __CLASS__, 'save_term' ), 10, 3 );
	}

	/**
	 * Fields on the add form.
	 */
	public static function add_attribute() {
		echo '<div class="mdvs-form-box">';
		self::heading( false );
		wp_nonce_field( 'mdvs_attribute', 'mdvs_attribute_nonce', false );
		foreach ( Attribute_Manager::fields() as $key => $field ) {
			self::field( $key, $field, $field['default'], 'mdvs_attribute', false );
		}
		echo '</div>';
	}

	/**
	 * Fields on the edit form.
	 */
	public static function edit_attribute() {
		$id     = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads which attribute is being edited.
		$values = Attribute_Manager::get( $id );
		self::heading( true );
		foreach ( Attribute_Manager::fields() as $key => $field ) {
			self::field( $key, $field, $values[ $key ], 'mdvs_attribute', true );
		}
		echo '<tr hidden><td>';
		wp_nonce_field( 'mdvs_attribute', 'mdvs_attribute_nonce', false );
		echo '</td></tr>';
	}

	/**
	 * Section heading.
	 *
	 * @param bool $table Edit forms are tables.
	 */
	private static function heading( $table ) {
		$text = esc_html__( 'Variation swatches', 'manpreetdev-variation-swatches' );
		echo $table ? '<tr class="mdvs-heading"><th colspan="2"><h2>' . $text . '</h2></th></tr>' : '<h3>' . $text . '</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
	}

	/**
	 * One field in the markup of the surrounding WordPress form.
	 *
	 * @param string $key   Field key.
	 * @param array  $field Field definition.
	 * @param mixed  $value Value.
	 * @param string $base  Input name prefix.
	 * @param bool   $table Edit forms are tables.
	 */
	private static function field( $key, array $field, $value, $base, $table ) {
		$id = 'mdvs-' . $key;
		printf( $table ? '<tr class="form-field mdvs-form-field" data-field="%s"%s><th scope="row">' : '<div class="form-field mdvs-form-field" data-field="%s"%s>', esc_attr( $key ), Fields::show_if( $field ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in show_if().
		Fields::label( $id, $field );
		echo $table ? '</th><td>' : '';
		Fields::control( "{$base}[{$key}]", $id, $field, $value );
		echo $table ? '</td></tr>' : '</div>';
	}

	/**
	 * Save attribute settings. Attributes created by imports or the REST API have no form data and are skipped.
	 *
	 * @param int $attribute_id Attribute ID.
	 */
	public static function save_attribute( $attribute_id ) {
		if ( ! isset( $_POST['mdvs_attribute'], $_POST['mdvs_attribute_nonce'] ) || ! is_array( $_POST['mdvs_attribute'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mdvs_attribute_nonce'] ) ), 'mdvs_attribute' )
			|| ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		Attribute_Manager::save( (int) $attribute_id, wp_unslash( $_POST['mdvs_attribute'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field in save().
	}

	/**
	 * Add fields and a list column to every attribute taxonomy.
	 */
	public static function term_hooks() {
		foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
			add_action( "{$taxonomy}_add_form_fields", array( __CLASS__, 'add_term' ), 20 );
			add_action( "{$taxonomy}_edit_form_fields", array( __CLASS__, 'edit_term' ), 20, 2 );
			add_filter( "manage_edit-{$taxonomy}_columns", array( __CLASS__, 'column' ) );
			add_filter( "manage_{$taxonomy}_custom_column", array( __CLASS__, 'column_content' ), 10, 3 );
		}
	}

	/**
	 * Effective swatch type of an attribute taxonomy.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @return string
	 */
	private static function type( $taxonomy ) {
		$type = Attribute_Manager::get( wc_attribute_taxonomy_id_by_name( $taxonomy ) )['type'];
		return $type ? $type : Settings::get( 'default_type' );
	}

	/**
	 * Term fields that matter for the swatch type.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param array  $values   Values.
	 * @param bool   $table    Edit forms are tables.
	 */
	private static function term_fields( $taxonomy, array $values, $table ) {
		$type = self::type( $taxonomy );
		self::heading( $table );
		$note = sprintf(
			/* translators: 1: swatch type, 2: link to the attribute settings. */
			esc_html__( 'Swatch type: %1$s. %2$s', 'manpreetdev-variation-swatches' ),
			esc_html( Settings::types()[ $type ] ),
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=product&page=product_attributes&edit=' . wc_attribute_taxonomy_id_by_name( $taxonomy ) ) ) . '">' . esc_html__( 'Change type', 'manpreetdev-variation-swatches' ) . '</a>'
		);
		$note = '<div class="mdvs-term-note"><span class="mdvs-term-preview" data-type="' . esc_attr( $type ) . '" aria-hidden="true"></span><p>' . $note . '</p></div>';
		echo $table ? '<tr><td colspan="2" class="mdvs-note-cell">' . $note . '</td></tr>' : $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		foreach ( Term_Meta::fields() as $key => $field ) {
			if ( empty( $field['types'] ) || in_array( $type, $field['types'], true ) ) {
				self::field( $key, $field, $values[ $key ], 'mdvs_term', $table );
			}
		}
	}

	/**
	 * Fields on the add-term form.
	 *
	 * @param string $taxonomy Taxonomy.
	 */
	public static function add_term( $taxonomy ) {
		echo '<div class="mdvs-form-box">';
		self::term_fields( $taxonomy, Term_Meta::blank(), false );
		wp_nonce_field( 'mdvs_term', 'mdvs_term_nonce', false );
		echo '</div>';
	}

	/**
	 * Fields on the edit-term form.
	 *
	 * @param \WP_Term $term     Term.
	 * @param string   $taxonomy Taxonomy.
	 */
	public static function edit_term( $term, $taxonomy ) {
		self::term_fields( $taxonomy, Term_Meta::get( $term->term_id ), true );
		echo '<tr hidden><td>';
		wp_nonce_field( 'mdvs_term', 'mdvs_term_nonce', false );
		echo '</td></tr>';
	}

	/**
	 * Save a term design. Fields that the current swatch type hides keep their stored value.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 */
	public static function save_term( $term_id, $tt_id, $taxonomy ) {
		if ( ! str_starts_with( $taxonomy, 'pa_' ) || ! isset( $_POST['mdvs_term'], $_POST['mdvs_term_nonce'] ) || ! is_array( $_POST['mdvs_term'] )
			|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['mdvs_term_nonce'] ) ), 'mdvs_term' )
			|| ! current_user_can( 'edit_product_terms' ) ) {
			return;
		}
		$stored = get_term_meta( $term_id, Term_Meta::KEY, true );
		Term_Meta::save( $term_id, wp_unslash( $_POST['mdvs_term'] ) + ( is_array( $stored ) ? $stored : array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field in save().
	}

	/**
	 * Swatch column on the term list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function column( $columns ) {
		$first = array_slice( $columns, 0, 1, true );
		return $first + array( 'mdvs' => __( 'Swatch', 'manpreetdev-variation-swatches' ) ) + $columns;
	}

	/**
	 * Swatch column content.
	 *
	 * @param string $content Content.
	 * @param string $column  Column.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public static function column_content( $content, $column, $term_id ) {
		if ( 'mdvs' !== $column ) {
			return $content;
		}
		$term = get_term( $term_id );
		$chip = $term instanceof \WP_Term ? Product_Page::chip( Term_Meta::get( $term_id ), self::type( $term->taxonomy ) ) : '';
		return '' !== $chip ? $chip : '<span aria-hidden="true">—</span>';
	}
}
