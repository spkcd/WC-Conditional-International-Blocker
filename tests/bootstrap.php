<?php
/**
 * PHPUnit Bootstrap for WC Conditional International Blocker
 *
 * @package WCIntlBlocker
 */

// Composer autoloader must be loaded before WP_PHPUNIT__DIR will be available.
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// Give access to tests_add_filter() function.
require_once getenv( 'WP_PHPUNIT__DIR' ) . '/includes/functions.php';

/**
 * Manually load the plugin being tested.
 */
function _manually_load_plugin() {
	// Load WooCommerce first.
	require_once dirname( __DIR__ ) . '/vendor/woocommerce/woocommerce/woocommerce.php';
	
	// Load our plugin.
	require dirname( __DIR__ ) . '/wc-conditional-intl-blocker.php';
}

tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start up the WP testing environment.
require getenv( 'WP_PHPUNIT__DIR' ) . '/includes/bootstrap.php';

// Include test case base classes.
require __DIR__ . '/framework/class-wc-intl-blocker-test-case.php';
require __DIR__ . '/framework/class-test-data-factory.php';