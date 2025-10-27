<?php
/**
 * Checker Class - Cart Inspection & Decision Engine
 *
 * Core logic for cart validation and checkout blocking.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Checker class.
 *
 * @since 1.0.0
 */
class Checker {

	/**
	 * Rules instance.
	 *
	 * @since 1.0.0
	 * @var Rules
	 */
	private $rules;

	/**
	 * Targets instance.
	 *
	 * @since 1.0.0
	 * @var Targets
	 */
	private $targets;

	/**
	 * Cached evaluation result to ensure idempotency within a request.
	 *
	 * @since 1.0.0
	 * @var array|null
	 */
	private $cached_evaluation = null;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 * @param Rules   $rules   Rules instance.
	 * @param Targets $targets Targets instance.
	 */
	public function __construct( $rules, $targets ) {
		$this->rules   = $rules;
		$this->targets = $targets;

		$this->init_hooks();
	}

	/**
	 * Initialize hooks for cart validation and checkout blocking.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_hooks() {
		// Lightweight precheck on cart calculation.
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'precheck_cart' ), 10, 1 );

		// Cart validation - add notices.
		add_action( 'woocommerce_check_cart_items', array( $this, 'validate_cart' ) );

		// Checkout validation.
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );

		// Block checkout process (hard fail).
		add_action( 'woocommerce_checkout_process', array( $this, 'block_checkout_if_restricted' ) );

		// Mini-cart fragments - add warning tag if needed.
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_minicart_warning_fragment' ), 10, 1 );

		// Clear evaluation cache on cart changes.
		add_action( 'woocommerce_cart_item_removed', array( $this, 'clear_evaluation_cache' ) );
		add_action( 'woocommerce_cart_item_restored', array( $this, 'clear_evaluation_cache' ) );
		add_action( 'woocommerce_add_to_cart', array( $this, 'clear_evaluation_cache' ) );
		add_action( 'woocommerce_cart_emptied', array( $this, 'clear_evaluation_cache' ) );
	}

	/**
	 * Evaluate cart for restrictions (idempotent method).
	 *
	 * This is the main decision engine that determines if a cart should be blocked
	 * based on the customer's country and restricted items.
	 *
	 * @since 1.0.0
	 * @param \WC_Cart|null $cart    Optional. Cart object. Defaults to WC()->cart.
	 * @param string|null   $country Optional. Customer country. Defaults to auto-detection.
	 * @return array {
	 *     Result object with blocking status and details.
	 *
	 *     @type string $status           'block' or 'ok'.
	 *     @type array  $restricted_lines Array of restricted cart items with details.
	 *     @type string $country          Customer's effective country code.
	 *     @type bool   $is_blocked_country Whether the country is blocked.
	 * }
	 */
	public function evaluate_cart( $cart = null, $country = null ) {
		// Return cached result if available for performance.
		if ( null !== $this->cached_evaluation && null === $cart && null === $country ) {
			return $this->cached_evaluation;
		}

		// Default to WooCommerce cart.
		if ( null === $cart ) {
			if ( ! WC()->cart ) {
				return array(
					'status'             => 'ok',
					'restricted_lines'   => array(),
					'country'            => '',
					'is_blocked_country' => false,
				);
			}
			$cart = WC()->cart;
		}

		// Resolve effective country.
		if ( null === $country ) {
			$country = $this->get_effective_country();
		}

		// Check if country is blocked.
		$is_blocked_country = $this->is_blocked_country( $country );

		// Initialize result.
		$result = array(
			'status'             => 'ok',
			'restricted_lines'   => array(),
			'country'            => $country,
			'is_blocked_country' => $is_blocked_country,
		);

		// If country is not blocked, return early.
		if ( ! $is_blocked_country ) {
			$this->cached_evaluation = $result;
			return $result;
		}

		// Check if cart is empty.
		if ( $cart->is_empty() ) {
			$this->cached_evaluation = $result;
			return $result;
		}

		// Scan cart for restricted items.
		$restricted_lines = $this->find_restricted_cart_items( $cart );

		// If restricted items found, set status to 'block'.
		if ( ! empty( $restricted_lines ) ) {
			$result['status']           = 'block';
			$result['restricted_lines'] = $restricted_lines;

			$this->maybe_log( sprintf(
				'Cart blocked: %s with %d restricted items',
				$country,
				count( $restricted_lines )
			) );
		}

		// Cache the result.
		$this->cached_evaluation = $result;

		/**
		 * Filters the cart evaluation result.
		 *
		 * @since 1.0.0
		 * @param array    $result  Evaluation result.
		 * @param \WC_Cart $cart    Cart object.
		 * @param string   $country Customer country.
		 */
		return apply_filters( 'wc_cib_cart_evaluation', $result, $cart, $country );
	}

	/**
	 * Get effective customer country with priority resolution.
	 *
	 * Priority order:
	 * 1. Shipping country (if present)
	 * 2. Billing country (if present)
	 * 3. Geolocation via WC_Geolocation::geolocate_ip() (respects privacy modes)
	 * 4. Store base country (fallback)
	 *
	 * @since 1.0.0
	 * @return string ISO2 country code (e.g., 'US', 'CA').
	 */
	public function get_effective_country() {
		return $this->rules->get_customer_country();
	}

	/**
	 * Check if a country is blocked based on settings.
	 *
	 * @since 1.0.0
	 * @param string $country ISO2 country code.
	 * @return bool True if country is blocked.
	 */
	public function is_blocked_country( $country ) {
		if ( empty( $country ) ) {
			return true;
		}

		// Check 1: Always block Canada.
		if ( 'yes' === Settings::get( 'always_block_canada', 'yes' ) && 'CA' === $country ) {
			return true;
		}

		// Check 2: Block all except US.
		if ( 'yes' === Settings::get( 'block_all_except_us', 'yes' ) ) {
			return 'US' !== $country;
		}

		// Check 3: Additional blocked countries.
		$additional = Settings::get( 'additional_blocked_countries', array() );
		if ( in_array( $country, $additional, true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Find restricted items in the cart.
	 *
	 * Scans cart lines and matches products whose:
	 * - Category is in configured target categories, OR
	 * - SKU is in configured target SKUs (case-insensitive)
	 *
	 * @since 1.0.0
	 * @param \WC_Cart $cart Cart object.
	 * @return array Array of restricted cart items with details.
	 */
	private function find_restricted_cart_items( $cart ) {
		$restricted_lines = array();

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			$product    = $cart_item['data'];
			$product_id = $cart_item['product_id'];
			$variation_id = $cart_item['variation_id'] ?? 0;

			// Check if product is restricted (checks both parent and variation).
			if ( $this->is_product_restricted( $product, $product_id, $variation_id ) ) {
				$restricted_lines[] = array(
					'key'          => $cart_item_key,
					'product_id'   => $product_id,
					'variation_id' => $variation_id,
					'name'         => $product->get_name(),
					'quantity'     => $cart_item['quantity'],
					'product'      => $product,
				);
			}
		}

		return $restricted_lines;
	}

	/**
	 * Check if a product is restricted.
	 *
	 * Checks both category and SKU targeting for parent and variation products.
	 *
	 * @since 1.0.0
	 * @param \WC_Product $product      Product object.
	 * @param int         $product_id   Parent product ID.
	 * @param int         $variation_id Variation ID (0 if not a variation).
	 * @return bool True if product is restricted.
	 */
	private function is_product_restricted( $product, $product_id, $variation_id ) {
		// Check category match (checks parent product categories).
		if ( $this->is_product_in_target_categories( $product, $product_id ) ) {
			return true;
		}

		// Check SKU match (checks both product and parent SKU).
		if ( $this->is_product_sku_targeted( $product ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if product is in any target category.
	 *
	 * @since 1.0.0
	 * @param \WC_Product $product    Product object.
	 * @param int         $product_id Parent product ID.
	 * @return bool True if product is in target category.
	 */
	private function is_product_in_target_categories( $product, $product_id ) {
		$target_categories = $this->get_target_category_ids();
		if ( empty( $target_categories ) ) {
			return false;
		}

		// Get product categories (always from parent product).
		$product_to_check = $product;
		if ( $product->is_type( 'variation' ) ) {
			$parent_id        = $product->get_parent_id();
			$product_to_check = wc_get_product( $parent_id );
		}

		if ( ! $product_to_check ) {
			return false;
		}

		$product_category_ids = $product_to_check->get_category_ids();

		// Check if any product category matches target categories.
		return ! empty( array_intersect( $target_category_ids, $product_category_ids ) );
	}

	/**
	 * Check if product SKU is in target SKU list (case-insensitive).
	 *
	 * @since 1.0.0
	 * @param \WC_Product $product Product object.
	 * @return bool True if SKU is targeted.
	 */
	private function is_product_sku_targeted( $product ) {
		$target_skus = $this->get_target_skus();
		if ( empty( $target_skus ) ) {
			return false;
		}

		// Normalize target SKUs to uppercase for comparison.
		$target_skus = array_map( 'strtoupper', $target_skus );

		// Check product SKU.
		$product_sku = strtoupper( $product->get_sku() );
		if ( ! empty( $product_sku ) && in_array( $product_sku, $target_skus, true ) ) {
			return true;
		}

		// For variations, also check parent SKU.
		if ( $product->is_type( 'variation' ) ) {
			$parent_id  = $product->get_parent_id();
			$parent     = wc_get_product( $parent_id );
			$parent_sku = $parent ? strtoupper( $parent->get_sku() ) : '';

			if ( ! empty( $parent_sku ) && in_array( $parent_sku, $target_skus, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get target category IDs from settings.
	 *
	 * Resolves category slugs/names to term IDs.
	 *
	 * @since 1.0.0
	 * @return array Array of category term IDs.
	 */
	private function get_target_category_ids() {
		static $cached_ids = null;

		if ( null !== $cached_ids ) {
			return $cached_ids;
		}

		$categories_input = Settings::get( 'target_categories', 'service,epus' );
		if ( empty( $categories_input ) ) {
			$cached_ids = array();
			return $cached_ids;
		}

		$category_slugs = wc_cib_parse_csv( $categories_input );
		$term_ids       = array();

		foreach ( $category_slugs as $slug ) {
			// Try to get term by slug first.
			$term = get_term_by( 'slug', $slug, 'product_cat' );

			// If not found, try by name.
			if ( ! $term ) {
				$term = get_term_by( 'name', $slug, 'product_cat' );
			}

			if ( $term && ! is_wp_error( $term ) ) {
				$term_ids[] = $term->term_id;
			}
		}

		$cached_ids = array_unique( array_filter( $term_ids ) );
		return $cached_ids;
	}

	/**
	 * Get target SKUs from settings.
	 *
	 * @since 1.0.0
	 * @return array Array of SKUs.
	 */
	private function get_target_skus() {
		static $cached_skus = null;

		if ( null !== $cached_skus ) {
			return $cached_skus;
		}

		$skus_input = Settings::get( 'target_skus', '' );
		if ( empty( $skus_input ) ) {
			$cached_skus = array();
			return $cached_skus;
		}

		$cached_skus = wc_cib_parse_csv( $skus_input );
		return $cached_skus;
	}

	/**
	 * Get restricted cart items with details for UX.
	 *
	 * Returns product names, thumbnails, and remove links.
	 *
	 * @since 1.0.0
	 * @return array Array of restricted items with UX details.
	 */
	public function get_restricted_cart_items_details() {
		$evaluation = $this->evaluate_cart();

		if ( 'ok' === $evaluation['status'] ) {
			return array();
		}

		$details = array();

		foreach ( $evaluation['restricted_lines'] as $item ) {
			$product = $item['product'];

			$details[] = array(
				'key'         => $item['key'],
				'product_id'  => $item['product_id'],
				'name'        => $product->get_name(),
				'quantity'    => $item['quantity'],
				'thumbnail'   => $product->get_image( 'thumbnail' ),
				'permalink'   => $product->get_permalink(),
				'remove_link' => wc_get_cart_remove_url( $item['key'] ),
				'price'       => $product->get_price_html(),
			);
		}

		return $details;
	}

	/**
	 * Clear evaluation cache.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function clear_evaluation_cache() {
		$this->cached_evaluation = null;
		$this->maybe_log( 'Evaluation cache cleared' );
	}

	/**
	 * Lightweight precheck on cart calculation.
	 *
	 * @since 1.0.0
	 * @param \WC_Cart $cart Cart object.
	 * @return void
	 */
	public function precheck_cart( $cart ) {
		// Clear cache to ensure fresh evaluation.
		$this->clear_evaluation_cache();

		// Run evaluation but don't display notices yet.
		$evaluation = $this->evaluate_cart( $cart );

		if ( 'block' === $evaluation['status'] ) {
			$this->maybe_log( sprintf(
				'Precheck: Cart has %d restricted items for country %s',
				count( $evaluation['restricted_lines'] ),
				$evaluation['country']
			) );
		}
	}

	/**
	 * Validate cart for restrictions.
	 * Called on cart page and cart updates.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function validate_cart() {
		$evaluation = $this->evaluate_cart();

		if ( 'block' === $evaluation['status'] && is_cart() ) {
			// Notices are handled by the Notices class.
			$this->maybe_log( sprintf(
				'Cart validation: blocked for %s with %d restricted items',
				$evaluation['country'],
				count( $evaluation['restricted_lines'] )
			) );
		}
	}

	/**
	 * Validate checkout.
	 *
	 * @since 1.0.0
	 * @param array     $data   Posted checkout data.
	 * @param \WP_Error $errors Validation errors object.
	 * @return void
	 */
	public function validate_checkout( $data, $errors ) {
		$evaluation = $this->evaluate_cart();

		if ( 'block' === $evaluation['status'] ) {
			$message = Settings::get( 'msg_checkout_error' );
			$errors->add( 'wc_cib_restriction', $message );

			$this->maybe_log( sprintf(
				'Checkout validation failed: %s with %d restricted items',
				$evaluation['country'],
				count( $evaluation['restricted_lines'] )
			) );

			/**
			 * Fires when a restriction is triggered.
			 *
			 * @since 1.0.0
			 * @param string $country           Country code.
			 * @param array  $restricted_lines  Restricted cart items.
			 * @param string $context           Context ('checkout').
			 */
			do_action( 'wc_cib_restriction_triggered', $evaluation['country'], $evaluation['restricted_lines'], 'checkout' );
		}
	}

	/**
	 * Block checkout process if restrictions apply (hard fail).
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function block_checkout_if_restricted() {
		$evaluation = $this->evaluate_cart();

		if ( 'block' === $evaluation['status'] ) {
			$message = Settings::get( 'msg_checkout_error' );
			wc_add_notice( $message, 'error' );

			$this->maybe_log( 'Checkout blocked at process stage' );
		}
	}

	/**
	 * Add mini-cart warning fragment if needed.
	 *
	 * @since 1.0.0
	 * @param array $fragments Cart fragments.
	 * @return array Modified fragments.
	 */
	public function add_minicart_warning_fragment( $fragments ) {
		$evaluation = $this->evaluate_cart();

		// Generate warning HTML if cart is blocked.
		$warning_html = '';
		if ( 'block' === $evaluation['status'] ) {
			$warning_html = sprintf(
				'<div class="wc-cib-minicart-warning" style="background: #f8d7da; color: #721c24; padding: 10px; margin: 10px 0; border-radius: 4px; font-size: 12px; line-height: 1.4;">
					<strong>%s</strong><br>%s
				</div>',
				esc_html__( 'Checkout Restricted', 'wc-conditional-intl-blocker' ),
				esc_html( sprintf(
					/* translators: %d: number of restricted items */
					_n(
						'%d item in your cart cannot be purchased from your location.',
						'%d items in your cart cannot be purchased from your location.',
						count( $evaluation['restricted_lines'] ),
						'wc-conditional-intl-blocker'
					),
					count( $evaluation['restricted_lines'] )
				) )
			);
		}

		$fragments['.wc-cib-minicart-warning'] = $warning_html;

		return $fragments;
	}

	/**
	 * Get cart validation result (legacy method for backward compatibility).
	 *
	 * @since 1.0.0
	 * @deprecated Use evaluate_cart() instead.
	 * @return array Validation result with keys: blocked, restricted_items, country.
	 */
	public function get_cart_validation_result() {
		$evaluation = $this->evaluate_cart();

		// Convert to legacy format.
		return array(
			'blocked'          => 'block' === $evaluation['status'],
			'restricted_items' => $evaluation['restricted_lines'],
			'country'          => $evaluation['country'],
			'country_blocked'  => $evaluation['is_blocked_country'],
		);
	}

	/**
	 * Check if cart is currently blocked.
	 *
	 * @since 1.0.0
	 * @return bool True if cart is blocked.
	 */
	public function is_cart_blocked() {
		$evaluation = $this->evaluate_cart();
		return 'block' === $evaluation['status'];
	}

	/**
	 * Get list of restricted items in cart.
	 *
	 * @since 1.0.0
	 * @return array Array of restricted items.
	 */
	public function get_restricted_items() {
		$evaluation = $this->evaluate_cart();
		return $evaluation['restricted_lines'];
	}

	/**
	 * Check if a specific product is restricted for current customer.
	 *
	 * @since 1.0.0
	 * @param int|\WC_Product $product Product ID or object.
	 * @return bool True if restricted for current customer.
	 */
	public function is_product_restricted_for_customer( $product ) {
		$country = $this->get_effective_country();

		if ( ! $this->is_blocked_country( $country ) ) {
			return false;
		}

		$product_obj = wc_get_product( $product );
		if ( ! $product_obj ) {
			return false;
		}

		$product_id   = $product_obj->get_id();
		$variation_id = $product_obj->is_type( 'variation' ) ? $product_obj->get_id() : 0;

		return $this->is_product_restricted( $product_obj, $product_id, $variation_id );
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
			$logger->debug( '[WC CIB Checker] ' . $message, array( 'source' => 'wc-conditional-intl-blocker' ) );
		}
	}
}