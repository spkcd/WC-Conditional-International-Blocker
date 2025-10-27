<?php
/**
 * Main Plugin Class - Bootstrap and Loader
 *
 * Handles plugin initialization, module loading, and hook registration.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Main Plugin class.
 *
 * @since 1.0.0
 */
class Plugin {

	/**
	 * Plugin instance.
	 *
	 * @since 1.0.0
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings instance.
	 *
	 * @since 1.0.0
	 * @var Settings
	 */
	public $settings;

	/**
	 * Rules instance.
	 *
	 * @since 1.0.0
	 * @var Rules
	 */
	public $rules;

	/**
	 * Targets instance.
	 *
	 * @since 1.0.0
	 * @var Targets
	 */
	public $targets;

	/**
	 * Checker instance.
	 *
	 * @since 1.0.0
	 * @var Checker
	 */
	public $checker;

	/**
	 * Notices instance.
	 *
	 * @since 1.0.0
	 * @var Notices
	 */
	public $notices;

	/**
	 * Compatibility instance.
	 *
	 * @since 1.0.0
	 * @var Compat
	 */
	public $compat;

	/**
	 * Get plugin instance (Singleton pattern).
	 *
	 * @since 1.0.0
	 * @return Plugin
	 */
	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor - Private to enforce singleton.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
		$this->load_modules();

		/**
		 * Fires after the plugin has been fully initialized.
		 *
		 * @since 1.0.0
		 * @param Plugin $plugin The plugin instance.
		 */
		do_action( 'wc_cib_loaded', $this );
	}

	/**
	 * Include required files.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function includes() {
		require_once WC_CIB_INCLUDES_DIR . 'class-settings.php';
		require_once WC_CIB_INCLUDES_DIR . 'class-rules.php';
		require_once WC_CIB_INCLUDES_DIR . 'class-targets.php';
		require_once WC_CIB_INCLUDES_DIR . 'class-checker.php';
		require_once WC_CIB_INCLUDES_DIR . 'class-notices.php';
		require_once WC_CIB_INCLUDES_DIR . 'class-compat.php';
	}

	/**
	 * Initialize hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_hooks() {
		// Enqueue assets.
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_enqueue_scripts' ) );

		// Add plugin action links.
		add_filter( 'plugin_action_links_' . WC_CIB_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
	}

	/**
	 * Load and initialize all plugin modules.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function load_modules() {
		// Initialize settings (must be first - other modules depend on it).
		$this->settings = new Settings();

		// Initialize country rules engine.
		$this->rules = new Rules();

		// Initialize product targeting resolver.
		$this->targets = new Targets();

		// Initialize cart checker (decision engine).
		$this->checker = new Checker( $this->rules, $this->targets );

		// Initialize user-facing notices.
		$this->notices = new Notices( $this->checker );

		// Initialize compatibility layer (HPOS, Blocks, etc.).
		$this->compat = new Compat( $this->checker );
	}

	/**
	 * Enqueue admin scripts and styles.
	 *
	 * Note: Settings page assets are handled by Settings class.
	 * This method is kept for potential future admin area enhancements.
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function admin_enqueue_scripts( $hook ) {
		// Settings page assets are handled by Settings class.
		// Future admin enhancements can be added here.
	}

	/**
	 * Enqueue frontend scripts and styles.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function frontend_enqueue_scripts() {
		// Only load on WooCommerce pages.
		if ( ! is_woocommerce() && ! is_cart() && ! is_checkout() && ! is_product() ) {
			return;
		}

		// Enqueue CSS.
		wp_enqueue_style(
			'wc-cib-frontend',
			WC_CIB_PLUGIN_URL . 'assets/frontend.css',
			array(),
			WC_CIB_VERSION
		);

		// Enqueue JavaScript.
		wp_enqueue_script(
			'wc-cib-frontend',
			WC_CIB_PLUGIN_URL . 'assets/frontend.js',
			array( 'jquery' ),
			WC_CIB_VERSION,
			true
		);

		// Localize script with settings.
		wp_localize_script(
			'wc-cib-frontend',
			'wcCibFrontend',
			array(
				'confirmBulkRemove'     => apply_filters( 'wc_cib_confirm_bulk_remove', false ),
				'confirmBulkRemoveText' => apply_filters(
					'wc_cib_confirm_bulk_remove_text',
					__( 'Are you sure you want to remove all restricted items from your cart?', 'wc-conditional-intl-blocker' )
				),
			)
		);
	}

	/**
	 * Add plugin action links on plugins page.
	 *
	 * @since 1.0.0
	 * @param array $links Existing action links.
	 * @return array Modified action links.
	 */
	public function plugin_action_links( $links ) {
		$settings_url = admin_url( 'admin.php?page=wc-intl-blocker-settings' );

		$plugin_links = array(
			'settings' => '<a href="' . esc_url( $settings_url ) . '">' . __( 'Settings', 'wc-conditional-intl-blocker' ) . '</a>',
			'docs'     => '<a href="https://github.com/yourusername/wc-conditional-intl-blocker" target="_blank">' . __( 'Docs', 'wc-conditional-intl-blocker' ) . '</a>',
		);

		return array_merge( $plugin_links, $links );
	}

	/**
	 * Prevent cloning of the instance.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserializing of the instance.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton' );
	}
}