<?php
/**
 * Helper Functions
 *
 * Global utility functions for the plugin.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Parse CSV string into array.
 *
 * @since 1.0.0
 * @param string $csv CSV string.
 * @return array Parsed array, trimmed and filtered.
 */
function wc_cib_parse_csv( $csv ) {
	if ( empty( $csv ) ) {
		return array();
	}

	// Split by comma.
	$items = explode( ',', $csv );

	// Trim and filter empty values.
	$items = array_map( 'trim', $items );
	$items = array_filter( $items );

	return array_values( $items );
}

/**
 * Sanitize text field for display.
 *
 * @since 1.0.0
 * @param string $text Text to sanitize.
 * @return string Sanitized text.
 */
function wc_cib_sanitize_text( $text ) {
	return sanitize_text_field( $text );
}

/**
 * Escape notice HTML for safe output.
 *
 * @since 1.0.0
 * @param string $html HTML to escape.
 * @return string Escaped HTML.
 */
function wc_cib_esc_notice( $html ) {
	return wp_kses_post( $html );
}

/**
 * Clear all plugin caches.
 *
 * @since 1.0.0
 * @return void
 */
function wc_cib_clear_all_caches() {
	global $wpdb;

	// Clear country detection caches.
	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		WHERE option_name LIKE '_transient_wc_cib_country_%'
		OR option_name LIKE '_transient_timeout_wc_cib_country_%'"
	);

	// Clear product restriction caches.
	$wpdb->query(
		"DELETE FROM {$wpdb->options}
		WHERE option_name LIKE '_transient_wc_cib_restricted_product_%'
		OR option_name LIKE '_transient_timeout_wc_cib_restricted_product_%'"
	);

	// Clear object cache if persistent caching is enabled.
	wp_cache_flush();

	/**
	 * Fires after all plugin caches have been cleared.
	 *
	 * @since 1.0.0
	 */
	do_action( 'wc_cib_caches_cleared' );
}

/**
 * Get plugin version.
 *
 * @since 1.0.0
 * @return string Plugin version.
 */
function wc_cib_get_version() {
	return WC_CIB_VERSION;
}

/**
 * Check if debug mode is enabled.
 *
 * @since 1.0.0
 * @return bool True if debug mode is enabled.
 */
function wc_cib_is_debug_mode() {
	return 'yes' === Settings::get( 'enable_debug_mode', 'no' );
}

/**
 * Log a debug message.
 *
 * @since 1.0.0
 * @param string $message Message to log.
 * @param string $level   Log level (debug, info, warning, error).
 * @return void
 */
function wc_cib_log( $message, $level = 'debug' ) {
	if ( ! wc_cib_is_debug_mode() ) {
		return;
	}

	if ( ! function_exists( 'wc_get_logger' ) ) {
		return;
	}

	$logger  = wc_get_logger();
	$context = array( 'source' => 'wc-conditional-intl-blocker' );

	switch ( $level ) {
		case 'info':
			$logger->info( $message, $context );
			break;
		case 'warning':
			$logger->warning( $message, $context );
			break;
		case 'error':
			$logger->error( $message, $context );
			break;
		default:
			$logger->debug( $message, $context );
			break;
	}
}

/**
 * Get country name from ISO2 code.
 *
 * @since 1.0.0
 * @param string $country_code ISO2 country code.
 * @return string Country name or code if not found.
 */
function wc_cib_get_country_name( $country_code ) {
	$countries = WC()->countries->get_countries();

	return isset( $countries[ $country_code ] ) ? $countries[ $country_code ] : $country_code;
}

/**
 * Format restricted items list for display.
 *
 * @since 1.0.0
 * @param array $items Restricted items array.
 * @return string Formatted HTML list.
 */
function wc_cib_format_restricted_items( $items ) {
	if ( empty( $items ) ) {
		return '';
	}

	$output = '<ul class="wc-cib-restricted-items">';
	foreach ( $items as $item ) {
		$output .= sprintf(
			'<li>%s <span class="wc-cib-item-qty">(x%d)</span></li>',
			esc_html( $item['name'] ),
			absint( $item['quantity'] )
		);
	}
	$output .= '</ul>';

	return $output;
}

/**
 * Check if current page is a WooCommerce page.
 *
 * @since 1.0.0
 * @return bool True if WooCommerce page.
 */
function wc_cib_is_wc_page() {
	return function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
}

/**
 * Get plugin settings URL.
 *
 * @since 1.0.0
 * @return string Settings page URL.
 */
function wc_cib_get_settings_url() {
	return admin_url( 'admin.php?page=wc-settings&tab=conditional_blocker' );
}

/**
 * Get default settings array.
 *
 * @since 1.0.0
 * @return array Default settings.
 */
function wc_cib_get_default_settings() {
	return Settings::get_defaults();
}

/**
 * Check if plugin is fully configured.
 *
 * @since 1.0.0
 * @return bool True if configured.
 */
function wc_cib_is_configured() {
	$settings = Settings::get_all();

	// Check if target categories or SKUs are set.
	$has_categories = ! empty( $settings['target_categories'] );
	$has_skus       = ! empty( $settings['target_skus'] );

	return $has_categories || $has_skus;
}