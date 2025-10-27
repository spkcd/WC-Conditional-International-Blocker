<?php
/**
 * Rules Class - Country Blocking Logic
 *
 * Handles country detection and blocking rules evaluation.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Rules class.
 *
 * @since 1.0.0
 */
class Rules {

	/**
	 * Session key for storing geolocation country (non-persistent).
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const SESSION_GEO_KEY = 'wc_cib_geo_country';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Hook to clear country cache when customer data changes.
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'clear_country_cache' ) );
		add_action( 'woocommerce_calculated_shipping', array( $this, 'clear_country_cache' ) );
		
		// AJAX add-to-cart handler.
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_restriction_warning_fragment' ), 10, 1 );
		add_action( 'wp_ajax_wc_cib_check_cart_restrictions', array( $this, 'ajax_check_cart_restrictions' ) );
		add_action( 'wp_ajax_nopriv_wc_cib_check_cart_restrictions', array( $this, 'ajax_check_cart_restrictions' ) );
		
		// Store API (Blocks) validation.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_blocks_checkout' ), 10, 2 );
	}

	/**
	 * Get customer's country using detection priority.
	 *
	 * Detection order:
	 * 1. Shipping Address (for physical items)
	 * 2. Billing Address (always checked, preferred for virtual/service items)
	 * 3. Geolocation (session-based, non-persistent for privacy)
	 * 4. Empty string (treated as "unknown" - soft warning, no blocking)
	 *
	 * @since 1.0.0
	 * @param bool $allow_empty If true, returns empty string for unknown. If false, uses store base as fallback.
	 * @return string ISO2 country code (e.g., 'US', 'CA') or empty string if unknown.
	 */
	public function get_customer_country( $allow_empty = true ) {
		$country = '';
		$method  = '';

		// Step 1: Check if cart has only virtual/service items (no shipping needed).
		$all_virtual = $this->is_cart_all_virtual();

		// Step 2: Try shipping country (preferred for physical items).
		if ( ! $all_virtual && WC()->customer ) {
			$country = WC()->customer->get_shipping_country();
			if ( ! empty( $country ) ) {
				$method = 'shipping_address';
			}
		}

		// Step 3: Fallback to billing country (always check, especially for virtual products).
		if ( empty( $country ) && WC()->customer ) {
			$country = WC()->customer->get_billing_country();
			if ( ! empty( $country ) ) {
				$method = $all_virtual ? 'billing_address_virtual' : 'billing_address';
			}
		}

		// Step 4: Fallback to session-based geolocation (non-persistent for privacy).
		if ( empty( $country ) ) {
			$country = $this->get_geolocation_country();
			if ( ! empty( $country ) ) {
				$method = 'geolocation_session';
			}
		}

		// Step 5: If still empty and not allowing empty, use store base as final fallback.
		if ( empty( $country ) && ! $allow_empty ) {
			$country = WC()->countries->get_base_country();
			$method  = 'store_base_fallback';
		}

		$this->maybe_log( sprintf( 'Country detected: %s (method: %s)', $country ?: 'unknown', $method ?: 'none' ) );

		/**
		 * Filters the detected customer country.
		 *
		 * @since 1.0.0
		 * @param string $country ISO2 country code or empty string.
		 * @param string $method  Detection method used.
		 * @param bool   $all_virtual Whether cart contains only virtual items.
		 */
		return apply_filters( 'wc_cib_detected_country', $country, $method, $all_virtual );
	}

	/**
	 * Get geolocation country from session (non-persistent for privacy).
	 *
	 * Geolocation is computed per session and not persisted to database
	 * to respect user privacy and avoid storing IP-based location data.
	 *
	 * @since 1.0.0
	 * @return string ISO2 country code or empty string.
	 */
	private function get_geolocation_country() {
		// Check if WC session is available.
		if ( ! WC()->session ) {
			return '';
		}

		// Try to get from session first.
		$cached = WC()->session->get( self::SESSION_GEO_KEY );
		if ( ! empty( $cached ) ) {
			$this->maybe_log( sprintf( 'Geolocation country from session: %s', $cached ) );
			return $cached;
		}

		// Perform geolocation lookup.
		if ( class_exists( '\WC_Geolocation' ) ) {
			$location = \WC_Geolocation::geolocate_ip();
			$country  = isset( $location['country'] ) ? $location['country'] : '';

			// Store in session (not database) for this session only.
			if ( ! empty( $country ) ) {
				WC()->session->set( self::SESSION_GEO_KEY, $country );
				$this->maybe_log( sprintf( 'Geolocation country computed and stored in session: %s', $country ) );
			}

			return $country;
		}

		return '';
	}

	/**
	 * Check if a country is blocked based on plugin settings.
	 *
	 * Settings precedence:
	 * 1. If "Always block Canada" ON and country is CA → return true
	 * 2. If "Block all except US" ON and country is not US → return true
	 * 3. If country is in "Additional blocked countries" → return true
	 * 4. Otherwise → return false
	 *
	 * Edge case: Empty/unknown country returns false (handled separately with soft warning).
	 *
	 * @since 1.0.0
	 * @param string $country ISO2 country code.
	 * @return bool True if country is blocked.
	 */
	public function is_blocked_country( $country ) {
		// Edge case: No country yet - return false (soft warning shown separately).
		if ( empty( $country ) ) {
			$this->maybe_log( 'Country empty/unknown - not blocking (soft warning will be shown)' );
			return false;
		}

		// Normalize country code to uppercase.
		$country = strtoupper( trim( $country ) );

		// Check 1: Always block Canada (highest priority).
		if ( 'yes' === Settings::get( 'always_block_canada', 'yes' ) ) {
			if ( 'CA' === $country ) {
				$this->maybe_log( 'Country blocked: CA (Always block Canada is ON)' );
				return true;
			}
		}

		// Check 2: Block all except US.
		if ( 'yes' === Settings::get( 'block_all_except_us', 'yes' ) ) {
			if ( 'US' !== $country ) {
				$this->maybe_log( sprintf( 'Country blocked: %s (Block all except US is ON)', $country ) );
				return true;
			} else {
				// US is allowed when this setting is on.
				$this->maybe_log( 'Country allowed: US (Block all except US is ON)' );
				return false;
			}
		}

		// Check 3: Additional blocked countries list.
		$additional_blocked = Settings::get( 'additional_blocked_countries', '' );
		$additional_list    = wc_cib_parse_csv( $additional_blocked );
		$additional_list    = array_map( 'strtoupper', array_map( 'trim', $additional_list ) );

		if ( in_array( $country, $additional_list, true ) ) {
			$this->maybe_log( sprintf( 'Country blocked: %s (in Additional blocked countries list)', $country ) );
			return true;
		}

		// Country is not blocked.
		$this->maybe_log( sprintf( 'Country allowed: %s (no blocking rules matched)', $country ) );

		/**
		 * Filters whether a country is blocked.
		 *
		 * @since 1.0.0
		 * @param bool   $is_blocked Whether country is blocked.
		 * @param string $country    ISO2 country code.
		 */
		return apply_filters( 'wc_cib_is_blocked_country', false, $country );
	}

	/**
	 * Legacy alias for is_blocked_country().
	 *
	 * @since 1.0.0
	 * @param string $country ISO2 country code.
	 * @return bool True if country is blocked.
	 */
	public function is_country_blocked( $country ) {
		return $this->is_blocked_country( $country );
	}

	/**
	 * Get the full list of blocked countries based on settings.
	 *
	 * @since 1.0.0
	 * @return array Array of ISO2 country codes.
	 */
	public function get_blocked_countries_list() {
		$blocked = array();

		// Include Canada if "Always block Canada" is on.
		if ( 'yes' === Settings::get( 'always_block_canada', 'yes' ) ) {
			$blocked[] = 'CA';
		}

		// If "Block all except US" is on, include all countries except US.
		if ( 'yes' === Settings::get( 'block_all_except_us', 'yes' ) ) {
			$all_countries = array_keys( WC()->countries->get_countries() );
			$blocked       = array_merge( $blocked, array_diff( $all_countries, array( 'US' ) ) );
		}

		// Add additional blocked countries.
		$additional_blocked = Settings::get( 'additional_blocked_countries', '' );
		$additional_list    = wc_cib_parse_csv( $additional_blocked );
		$additional_list    = array_map( 'strtoupper', array_map( 'trim', $additional_list ) );
		$blocked            = array_merge( $blocked, $additional_list );

		// Remove duplicates and return.
		return array_unique( array_filter( $blocked ) );
	}

	/**
	 * Check if customer's country is unknown (no address, no geolocation).
	 *
	 * @since 1.0.0
	 * @return bool True if country is unknown.
	 */
	public function is_country_unknown() {
		$country = $this->get_customer_country( true );
		return empty( $country );
	}

	/**
	 * Get soft warning message for unknown country.
	 *
	 * Shown when country is not yet determined - informs customer without blocking.
	 *
	 * @since 1.0.0
	 * @return string Warning message.
	 */
	public function get_soft_warning_message() {
		$message = Settings::get(
			'unknown_country_message',
			__( 'Restrictions may apply based on your country. Please ensure your shipping/billing address is correct.', 'wc-conditional-intl-blocker' )
		);

		/**
		 * Filters the soft warning message for unknown country.
		 *
		 * @since 1.0.0
		 * @param string $message Warning message.
		 */
		return apply_filters( 'wc_cib_soft_warning_message', $message );
	}

	/**
	 * Check if cart contains any restricted products.
	 *
	 * Handles mixed carts with coupons, fees, subscriptions, deposits.
	 * Returns true if ANY restricted items are present.
	 *
	 * @since 1.0.0
	 * @return bool True if cart has restricted products.
	 */
	public function cart_has_restricted_products() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return false;
		}

		$targets = Plugin::instance()->targets;

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product = $cart_item['data'];
			
			if ( $targets->product_matches_targets( $product ) ) {
				$this->maybe_log( sprintf( 'Cart contains restricted product: %s (ID: %d)', $product->get_name(), $product->get_id() ) );
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if checkout should be blocked.
	 *
	 * Combines country blocking and product restriction checks.
	 * Handles mixed carts, virtual products, unknown countries.
	 *
	 * @since 1.0.0
	 * @return array Array with 'blocked' (bool) and 'message' (string).
	 */
	public function should_block_checkout() {
		$result = array(
			'blocked' => false,
			'message' => '',
			'type'    => '', // 'unknown', 'blocked', 'no_restricted_products'
		);

		// Check if cart has restricted products first.
		if ( ! $this->cart_has_restricted_products() ) {
			$result['type'] = 'no_restricted_products';
			$this->maybe_log( 'Checkout allowed: No restricted products in cart' );
			return $result;
		}

		// Get customer country.
		$country = $this->get_customer_country( true );

		// If country is unknown, show soft warning but don't block.
		if ( empty( $country ) ) {
			$result['blocked'] = false;
			$result['type']    = 'unknown';
			$result['message'] = $this->get_soft_warning_message();
			$this->maybe_log( 'Checkout allowed with soft warning: Country unknown' );
			return $result;
		}

		// Check if country is blocked.
		if ( $this->is_blocked_country( $country ) ) {
			$result['blocked'] = true;
			$result['type']    = 'blocked';
			$result['message'] = $this->get_blocking_message( $country );
			$this->maybe_log( sprintf( 'Checkout blocked: Country %s is blocked and cart has restricted products', $country ) );
			return $result;
		}

		// Country is allowed.
		$this->maybe_log( sprintf( 'Checkout allowed: Country %s is not blocked', $country ) );
		return $result;
	}

	/**
	 * Get blocking message for a specific country.
	 *
	 * @since 1.0.0
	 * @param string $country ISO2 country code.
	 * @return string Blocking message.
	 */
	public function get_blocking_message( $country ) {
		$country_name = WC()->countries->countries[ $country ] ?? $country;
		
		$message = Settings::get(
			'blocked_country_message',
			sprintf(
				/* translators: %s: Country name */
				__( 'Sorry, one or more products in your cart cannot be shipped to %s.', 'wc-conditional-intl-blocker' ),
				$country_name
			)
		);

		/**
		 * Filters the blocking message.
		 *
		 * @since 1.0.0
		 * @param string $message Blocking message.
		 * @param string $country ISO2 country code.
		 */
		return apply_filters( 'wc_cib_blocking_message', $message, $country );
	}

	/**
	 * Check if cart contains only virtual/service items (no shipping needed).
	 *
	 * Virtual/service products use billing country instead of shipping country.
	 *
	 * @since 1.0.0
	 * @return bool True if all items are virtual.
	 */
	private function is_cart_all_virtual() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$product = $cart_item['data'];
			
			// Check if product requires shipping.
			if ( ! $product->is_virtual() && ! $product->is_downloadable() ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Add restriction warning fragment for AJAX add-to-cart responses.
	 *
	 * Returns a JSON warning field for themes to display as toast/notification.
	 *
	 * @since 1.0.0
	 * @param array $fragments Cart fragments.
	 * @return array Modified fragments.
	 */
	public function add_restriction_warning_fragment( $fragments ) {
		$warning = '';
		
		// Check if there are restrictions.
		$check = $this->should_block_checkout();
		
		if ( ! empty( $check['message'] ) ) {
			$warning = $check['message'];
		}

		// Add to fragments for AJAX responses.
		$fragments['wc_cib_restriction_warning'] = $warning;
		$fragments['wc_cib_restriction_blocked'] = $check['blocked'] ? 'yes' : 'no';
		$fragments['wc_cib_restriction_type']    = $check['type'];

		return $fragments;
	}

	/**
	 * AJAX handler to check cart restrictions.
	 *
	 * Returns JSON response with restriction status for AJAX add-to-cart.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_check_cart_restrictions() {
		check_ajax_referer( 'wc-cib-check-restrictions', 'nonce' );

		$check = $this->should_block_checkout();

		wp_send_json_success(
			array(
				'blocked' => $check['blocked'],
				'message' => $check['message'],
				'type'    => $check['type'],
			)
		);
	}

	/**
	 * Validate checkout for WooCommerce Blocks (Store API).
	 *
	 * Intercepts Store API validation to block checkout in Blocks-based checkout.
	 * HPOS compatible.
	 *
	 * @since 1.0.0
	 * @param \WC_Order        $order   Order object.
	 * @param \WP_REST_Request $request REST request object.
	 * @return void
	 * @throws \Exception If checkout should be blocked.
	 */
	public function validate_blocks_checkout( $order, $request ) {
		$check = $this->should_block_checkout();

		// If blocked, throw exception to prevent order creation.
		if ( $check['blocked'] ) {
			throw new \Exception( esc_html( $check['message'] ) );
		}
	}

	/**
	 * Clear country detection cache.
	 *
	 * Clears session-based geolocation data when customer updates their address.
	 * Respects privacy by not persisting IP-based location.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function clear_country_cache() {
		// Clear session geolocation data.
		if ( WC()->session ) {
			WC()->session->set( self::SESSION_GEO_KEY, null );
			$this->maybe_log( 'Session geolocation cache cleared' );
		}
	}

	/**
	 * Log debug message if debug mode is enabled.
	 *
	 * @since 1.0.0
	 * @param string $message Message to log.
	 * @return void
	 */
	private function maybe_log( $message ) {
		if ( 'yes' === Settings::get( 'enable_debug_mode', 'no' ) && function_exists( 'wc_get_logger' ) ) {
			$logger = wc_get_logger();
			$logger->debug( '[WC CIB Rules] ' . $message, array( 'source' => 'wc-conditional-intl-blocker' ) );
		}
	}
}