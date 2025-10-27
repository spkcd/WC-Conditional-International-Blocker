<?php
/**
 * WooCommerce Blocks Integration
 *
 * Provides compatibility with WooCommerce Cart and Checkout blocks.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks Integration class.
 *
 * @since 1.0.0
 */
class Blocks_Integration implements IntegrationInterface {

	/**
	 * Get the name/ID of the integration.
	 *
	 * @since 1.0.0
	 * @return string Integration name.
	 */
	public function get_name() {
		return 'wc-conditional-intl-blocker';
	}

	/**
	 * Initialize the integration.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function initialize() {
		// Register any block-specific scripts or styles here if needed.
		// For now, our validation hooks work with blocks out of the box.
	}

	/**
	 * Get script handles to enqueue.
	 *
	 * @since 1.0.0
	 * @return array Script handles.
	 */
	public function get_script_handles() {
		return array();
	}

	/**
	 * Get editor script handles to enqueue.
	 *
	 * @since 1.0.0
	 * @return array Editor script handles.
	 */
	public function get_editor_script_handles() {
		return array();
	}

	/**
	 * Get data passed to scripts.
	 *
	 * @since 1.0.0
	 * @return array Script data.
	 */
	public function get_script_data() {
		$checker = Plugin::instance()->checker;

		return array(
			'isCartBlocked'    => $checker->is_cart_blocked(),
			'restrictedItems'  => $checker->get_restricted_items(),
			'errorMessage'     => Settings::get( 'msg_checkout_error' ),
		);
	}
}