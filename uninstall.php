<?php
/**
 * Uninstall script for WC Conditional International Blocker.
 *
 * Removes all plugin data when the plugin is deleted via WordPress admin.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete plugin options.
 */
delete_option( 'wc_intl_blocker_settings' );
delete_option( 'wc_cib_version' );

/**
 * Delete transient caches.
 *
 * Note: User-specific country caches (wc_cib_country_{user_id}) and
 * product-specific restriction caches (wc_cib_restricted_product_{product_id})
 * will expire naturally. For complete cleanup, we'll query and delete them.
 */
global $wpdb;

// Delete all country detection transients.
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	WHERE option_name LIKE '_transient_wc_cib_country_%'
	OR option_name LIKE '_transient_timeout_wc_cib_country_%'"
);

// Delete all product restriction transients.
$wpdb->query(
	"DELETE FROM {$wpdb->options}
	WHERE option_name LIKE '_transient_wc_cib_restricted_product_%'
	OR option_name LIKE '_transient_timeout_wc_cib_restricted_product_%'"
);

// Clean up any orphaned cache entries.
wp_cache_flush();

/**
 * For multisite installations, delete options from all sites.
 */
if ( is_multisite() ) {
	$sites = get_sites( array( 'number' => 0 ) );

	foreach ( $sites as $site ) {
		switch_to_blog( $site->blog_id );

		delete_option( 'wc_intl_blocker_settings' );
		delete_option( 'wc_cib_version' );

		// Delete transients for this site.
		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			WHERE option_name LIKE '_transient_wc_cib_country_%'
			OR option_name LIKE '_transient_timeout_wc_cib_country_%'
			OR option_name LIKE '_transient_wc_cib_restricted_product_%'
			OR option_name LIKE '_transient_timeout_wc_cib_restricted_product_%'"
		);

		restore_current_blog();
	}
}