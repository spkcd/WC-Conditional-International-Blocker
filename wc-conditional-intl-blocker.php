<?php
/**
 * Plugin Name: WC Conditional International Blocker
 * Plugin URI: https://github.com/yourusername/wc-conditional-intl-blocker
 * Description: Block checkout for restricted products when customer's country is not US or is CA. Fully HPOS-compatible.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: wc-conditional-intl-blocker
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 8.0
 * WC tested up to: 9.0
 *
 * @package WCIntlBlocker
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

// Define plugin constants.
define( 'WC_CIB_VERSION', '1.0.0' );
define( 'WC_CIB_PLUGIN_FILE', __FILE__ );
define( 'WC_CIB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'WC_CIB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WC_CIB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WC_CIB_INCLUDES_DIR', WC_CIB_PLUGIN_DIR . 'includes/' );

/**
 * Check if WooCommerce is active before initializing plugin.
 *
 * @since 1.0.0
 * @return void
 */
function wc_cib_init() {
	// Check if WooCommerce is active.
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', __NAMESPACE__ . '\wc_cib_wc_missing_notice' );
		return;
	}

	// Load plugin classes.
	require_once WC_CIB_INCLUDES_DIR . 'helpers.php';
	require_once WC_CIB_INCLUDES_DIR . 'class-plugin.php';

	// Initialize the plugin.
	Plugin::instance();
}
add_action( 'plugins_loaded', __NAMESPACE__ . '\wc_cib_init', 20 );

/**
 * Display admin notice if WooCommerce is not active.
 *
 * @since 1.0.0
 * @return void
 */
function wc_cib_wc_missing_notice() {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			echo wp_kses_post(
				sprintf(
					/* translators: %s: WooCommerce plugin link */
					__( '<strong>WC Conditional International Blocker</strong> requires WooCommerce to be installed and active. Please install %s first.', 'wc-conditional-intl-blocker' ),
					'<a href="' . esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ) . '">WooCommerce</a>'
				)
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Declare HPOS compatibility.
 *
 * @since 1.0.0
 * @return void
 */
function wc_cib_declare_hpos_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', __NAMESPACE__ . '\wc_cib_declare_hpos_compatibility' );

/**
 * Load plugin text domain for translations.
 *
 * @since 1.0.0
 * @return void
 */
function wc_cib_load_textdomain() {
	load_plugin_textdomain(
		'wc-conditional-intl-blocker',
		false,
		dirname( WC_CIB_PLUGIN_BASENAME ) . '/languages'
	);
}
add_action( 'init', __NAMESPACE__ . '\wc_cib_load_textdomain' );