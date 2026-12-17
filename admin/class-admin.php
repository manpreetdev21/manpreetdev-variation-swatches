<?php
/**
 * WooCommerce > Variation Swatches screen.
 *
 * @package ManpreetDev\VariationSwatches
 */

namespace ManpreetDev\VariationSwatches;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen, form handling and assets.
 */
final class Admin {

	const PAGE = 'mdvs';

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Result of a check run in this request: array( check key, issues ).
	 *
	 * @var array
	 */
	private static $report = array();

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MDVS_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add the menu item.
	 */
	public static function menu() {
		self::$hook = (string) add_submenu_page( 'woocommerce', __( 'Variation Swatches', 'manpreetdev-variation-swatches' ), __( 'Variation Swatches', 'manpreetdev-variation-swatches' ), 'manage_woocommerce', self::PAGE, array( __CLASS__, 'render' ) );
		add_action( 'load-' . self::$hook, array( __CLASS__, 'handle' ) );
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::url( 'general' ) ), esc_html__( 'Settings', 'manpreetdev-variation-swatches' ) ) );
		return $links;
	}

	/**
	 * Tabs in display order.
	 *
	 * @return array<string,string>
	 */
	public static function tabs() {
		return array( 'dashboard' => __( 'Dashboard', 'manpreetdev-variation-swatches' ) )
			+ wp_list_pluck( Settings::schema(), 'title' )
			+ array(
				'tools'         => __( 'Tools', 'manpreetdev-variation-swatches' ),
				'documentation' => __( 'Documentation', 'manpreetdev-variation-swatches' ),
			);
	}

	/**
	 * URL of a tab.
	 *
	 * @param string $tab  Tab key.
	 * @param array  $args Extra query arguments.
	 * @return string
	 */
	public static function url( $tab, array $args = array() ) {
		return add_query_arg(
			array(
				'page' => self::PAGE,
				'tab'  => $tab,
			) + $args,
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Current tab.
	 *
	 * @return string
	 */
	private static function tab() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Navigation only.
		return array_key_exists( $tab, self::tabs() ) ? $tab : 'dashboard';
	}

	/**
	 * Load admin assets only on the screens that use them.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		$screen  = get_current_screen();
		$is_page = $hook === self::$hook;
		$is_attr = 'product_page_product_attributes' === $hook || ( $screen && str_starts_with( (string) $screen->taxonomy, 'pa_' ) );
		$is_prod = $screen && 'product' === $screen->id;
		if ( ! $is_page && ! $is_attr && ! $is_prod ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'mdvs-swatches', MDVS_URL . 'assets/css/swatches.css', array(), MDVS_VERSION );
		wp_add_inline_style( 'mdvs-swatches', Frontend::css() );
		wp_enqueue_style( 'mdvs-admin', MDVS_URL . 'assets/css/admin.css', array(), MDVS_VERSION );
		wp_enqueue_script( 'mdvs-admin', MDVS_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), MDVS_VERSION, true );
		wp_localize_script(
			'mdvs-admin',
			'MDVS_ADMIN',
			array(
				'index'        => $is_page ? self::search_index() : array(),
				/* translators: 1: setting name, 2: color code. */
				'colorValue'   => __( '%1$s: %2$s', 'manpreetdev-variation-swatches' ),
				'noColor'      => __( 'None', 'manpreetdev-variation-swatches' ),
				'copied'       => __( 'Copied', 'manpreetdev-variation-swatches' ),
				'chooseImage'  => __( 'Choose a swatch image', 'manpreetdev-variation-swatches' ),
				'useImage'     => __( 'Use this image', 'manpreetdev-variation-swatches' ),
				'remove'       => __( 'Remove', 'manpreetdev-variation-swatches' ),
				'color'        => __( 'Color', 'manpreetdev-variation-swatches' ),
				'confirmReset' => __( 'Reset the selected plugin data? This cannot be undone.', 'manpreetdev-variation-swatches' ),
				'saveFirst'    => __( 'Attributes changed. Update the product to see them here.', 'manpreetdev-variation-swatches' ),
			)
		);
	}

	/**
	 * Every setting with its place, for the settings search.
	 *
	 * @return array<int,array{0:string,1:string,2:string}> Label, location and URL.
	 */
	private static function search_index() {
		$index = array();
		foreach ( Settings::schema() as $tab => $screen ) {
			foreach ( $screen['sections'] as $section ) {
				foreach ( $section['fields'] as $key => $field ) {
					$index[] = array( $field['label'], $screen['title'] . ' › ' . $section['title'], self::url( $tab ) . '#mdvs-' . $key . '-row' );
				}
			}
		}
		return $index;
	}

	/**
	 * Dashicon of each tab.
	 *
	 * @return array<string,string>
	 */
	private static function icons() {
		return array(
			'dashboard'     => 'dashboard',
			'general'       => 'admin-settings',
			'design'        => 'art',
			'product'       => 'products',
			'archive'       => 'grid-view',
			'tooltip'       => 'testimonial',
			'stock'         => 'archive',
			'advanced'      => 'admin-generic',
			'tools'         => 'admin-tools',
			'documentation' => 'book',
		);
	}

	/**
	 * Print the navigation: search, tabs and the sections of the current tab.
	 *
	 * @param string $current Current tab.
	 */
	private static function navigation( $current ) {
		?>
		<div class="mdvs-rail">
			<div class="mdvs-search" role="search">
				<label class="screen-reader-text" for="mdvs-search"><?php esc_html_e( 'Find a setting', 'manpreetdev-variation-swatches' ); ?></label>
				<input type="search" id="mdvs-search" placeholder="<?php esc_attr_e( 'Find a setting', 'manpreetdev-variation-swatches' ); ?>" autocomplete="off">
				<div class="mdvs-results" hidden>
					<ul></ul>
					<p role="status"><?php esc_html_e( 'No setting matches. Try another word.', 'manpreetdev-variation-swatches' ); ?></p>
				</div>
			</div>
			<nav class="mdvs-tabs" aria-label="<?php esc_attr_e( 'Variation Swatches sections', 'manpreetdev-variation-swatches' ); ?>">
				<ul>
					<?php foreach ( self::tabs() as $key => $title ) : ?>
						<li>
							<a class="mdvs-tab<?php echo $key === $current ? ' is-active' : ''; ?>" href="<?php echo esc_url( self::url( $key ) ); ?>"<?php echo $key === $current ? ' aria-current="page"' : ''; ?>><span class="dashicons dashicons-<?php echo esc_attr( self::icons()[ $key ] ); ?>" aria-hidden="true"></span><?php echo esc_html( $title ); ?></a>
							<?php if ( $key === $current && count( Settings::schema()[ $key ]['sections'] ?? array() ) > 1 ) : ?>
								<ul class="mdvs-sections">
									<?php foreach ( Settings::schema()[ $key ]['sections'] as $id => $section ) : ?>
										<li><a href="#mdvs-section-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $section['title'] ); ?></a></li>
									<?php endforeach; ?>
								</ul>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			</nav>
		</div>
		<?php
	}

	/**
	 * Process a submitted form. Runs before any output.
	 */
	public static function handle() {
		if ( empty( $_POST['mdvs_action'] ) ) {
			return;
		}
		check_admin_referer( 'mdvs_admin', 'mdvs_nonce' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'manpreetdev-variation-swatches' ), 403 );
		}

		$action = sanitize_key( wp_unslash( $_POST['mdvs_action'] ) );
		if ( in_array( $action, array( 'export', 'import', 'reset' ), true ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Only administrators can export, import or reset settings.', 'manpreetdev-variation-swatches' ), 403 );
		}

		switch ( $action ) {
			case 'save':
				$tab = self::tab();
				if ( isset( Settings::schema()[ $tab ] ) && isset( $_POST['mdvs'] ) && is_array( $_POST['mdvs'] ) ) {
					Settings::save( wp_unslash( $_POST['mdvs'] ), $tab ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized per field in Settings::save().
				}
				self::done( $tab, __( 'Settings saved.', 'manpreetdev-variation-swatches' ) );
				break;

			case 'inherit':
				Attribute_Manager::use_global_design( isset( $_POST['attribute'] ) ? absint( $_POST['attribute'] ) : 0 );
				self::done( 'design', __( 'The attribute now uses this design.', 'manpreetdev-variation-swatches' ) );
				break;

			case 'clear':
				/* translators: %d: number of cache entries. */
				self::done( 'tools', sprintf( __( 'Plugin caches cleared (%d entries).', 'manpreetdev-variation-swatches' ), Installer::clear_transients() ) );
				break;

			case 'rebuild':
				/* translators: %d: number of removed entries. */
				self::done( 'tools', sprintf( __( 'Attribute configuration refreshed. Leftovers of deleted attributes removed: %d.', 'manpreetdev-variation-swatches' ), Tools::rebuild_attributes() ) );
				break;

			case 'check':
				$check        = isset( $_POST['check'] ) ? sanitize_key( wp_unslash( $_POST['check'] ) ) : '';
				$check        = in_array( $check, array( 'attributes', 'images', 'colors' ), true ) ? $check : 'attributes';
				self::$report = array( $check, Tools::check( $check ) );
				break;

			case 'export':
				nocache_headers();
				header( 'Content-Type: application/json; charset=utf-8' );
				header( 'Content-Disposition: attachment; filename=variation-swatches-' . gmdate( 'Y-m-d' ) . '.json' );
				echo wp_json_encode( Tools::export(), JSON_PRETTY_PRINT );
				exit;

			case 'import':
				self::import();
				break;

			case 'reset':
				Installer::delete_data( isset( $_POST['designs'] ) );
				Settings::flush();
				Installer::clear_transients();
				self::done( 'tools', __( 'Plugin settings reset. Products, variations and attributes were not changed.', 'manpreetdev-variation-swatches' ) );
				break;
		}
	}

	/**
	 * Read and import the uploaded file. Nonce and capability were checked in handle().
	 */
	private static function import() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- See above; the path comes from PHP and is verified with is_uploaded_file().
		$path = isset( $_FILES['file']['tmp_name'] ) ? (string) $_FILES['file']['tmp_name'] : '';
		$size = isset( $_FILES['file']['size'] ) ? (int) $_FILES['file']['size'] : 0;
		// phpcs:enable
		if ( '' === $path || ! is_uploaded_file( $path ) || $size <= 0 || $size > 2 * MB_IN_BYTES ) {
			self::done( 'tools', __( 'Choose a JSON file of up to 2 MB.', 'manpreetdev-variation-swatches' ), 'error' );
		}
		$result = Tools::import( (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local uploaded file.
		if ( is_wp_error( $result ) ) {
			self::done( 'tools', $result->get_error_message(), 'error' );
		}
		/* translators: 1: number of attributes, 2: number of terms. */
		self::done( 'tools', sprintf( __( 'Settings imported. Attributes updated: %1$d. Terms updated: %2$d.', 'manpreetdev-variation-swatches' ), $result[0], $result[1] ) );
	}

	/**
	 * Redirect with a notice.
	 *
	 * @param string $tab     Tab.
	 * @param string $message Message.
	 * @param string $type    "success" or "error".
	 */
	private static function done( $tab, $message, $type = 'success' ) {
		set_transient( 'mdvs_notice_' . get_current_user_id(), array( $message, $type ), MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url( $tab ) );
		exit;
	}

	/**
	 * Print the screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tab    = self::tab();
		$report = self::$report;
		$notice = get_transient( 'mdvs_notice_' . get_current_user_id() );
		delete_transient( 'mdvs_notice_' . get_current_user_id() );

		echo '<div class="wrap mdvs-admin"><h1>' . esc_html__( 'Variation Swatches', 'manpreetdev-variation-swatches' ) . ' <span class="mdvs-version">' . esc_html( MDVS_VERSION ) . '</span></h1><hr class="wp-header-end">';
		if ( is_array( $notice ) ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', 'error' === $notice[1] ? 'error' : 'success', esc_html( $notice[0] ) );
		}
		if ( Plugin::conflicts() ) {
			/* translators: %s: plugin names. */
			printf( '<div class="notice notice-warning"><p>%s</p></div>', esc_html( sprintf( __( 'Another swatch plugin is active: %s. Both replace the same dropdowns, so deactivate one of them.', 'manpreetdev-variation-swatches' ), implode( ', ', Plugin::conflicts() ) ) ) );
		}

		echo '<div class="mdvs-shell">';
		self::navigation( $tab );
		echo '<div class="mdvs-page"><h2 class="mdvs-title">' . esc_html( self::tabs()[ $tab ] ) . '</h2>';
		require MDVS_PATH . 'admin/views/' . ( isset( Settings::schema()[ $tab ] ) ? 'settings' : $tab ) . '.php';
		echo '</div></div></div>';
	}
}
