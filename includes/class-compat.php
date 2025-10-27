<?php
/**
 * Compatibility Class - HPOS, Blocks, Fragments, Mini-Cart, Store API
 *
 * Handles compatibility with WooCommerce features and extensions:
 * - WooCommerce Blocks (Cart & Checkout blocks)
 * - Store API validation for headless/decoupled themes
 * - Mini-cart fragment updates
 * - REST API endpoint for evaluation status
 * - HPOS compatibility helpers
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Compat class.
 *
 * @since 1.0.0
 */
class Compat {

	/**
	 * Checker instance.
	 *
	 * @since 1.0.0
	 * @var Checker
	 */
	private $checker;

	/**
	 * Rules instance.
	 *
	 * @since 1.0.0
	 * @var Rules
	 */
	private $rules;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 * @param Checker $checker Checker instance.
	 */
	public function __construct( $checker ) {
		$this->checker = $checker;
		$this->rules   = Plugin::instance()->rules;

		$this->init_hooks();
	}

	/**
	 * Initialize compatibility hooks.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_hooks() {
		// AJAX cart fragments for mini-cart updates.
		add_filter( 'woocommerce_add_to_cart_fragments', array( $this, 'add_cart_fragments' ), 10 );

		// WooCommerce Blocks compatibility.
		add_action( 'woocommerce_blocks_loaded', array( $this, 'register_blocks_integration' ) );

		// Store API validation hooks (for WooCommerce Blocks checkout/cart).
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_store_api_checkout' ), 10, 2 );
		add_filter( 'woocommerce_store_api_product_quantity_limit', array( $this, 'store_api_validate_cart_item' ), 10, 3 );

		// REST API order validation.
		add_filter( 'woocommerce_rest_pre_insert_shop_order_object', array( $this, 'validate_rest_api_order' ), 10, 2 );

		// Register REST API endpoint for headless themes.
		add_action( 'rest_api_init', array( $this, 'register_rest_endpoint' ) );

		// HPOS compatibility is declared in main plugin file via before_woocommerce_init.
	}

	/**
	 * Add cart fragments for AJAX updates (mini-cart).
	 *
	 * Provides real-time updates to mini-cart when products are added/removed.
	 *
	 * @since 1.0.0
	 * @param array $fragments Cart fragments.
	 * @return array Modified fragments.
	 */
	public function add_cart_fragments( $fragments ) {
		$evaluation = $this->checker->evaluate_cart();
		$is_blocked = 'block' === $evaluation['status'];

		// Add restriction status to fragments (for JavaScript).
		$fragments['wc_cib_cart_blocked'] = $is_blocked;
		$fragments['wc_cib_country']      = $evaluation['country'];
		$fragments['wc_cib_restricted_count'] = count( $evaluation['restricted_lines'] );

		// Add mini-cart notice fragment with enhanced markup.
		ob_start();
		if ( $is_blocked ) {
			$message = Settings::get( 'msg_minicart_notice', __( 'Some items in your cart cannot be purchased from your location.', 'wc-conditional-intl-blocker' ) );
			$restricted_count = count( $evaluation['restricted_lines'] );
			?>
			<div class="wc-cib-minicart-fragment woocommerce-warning" role="alert" aria-live="polite">
				<strong><?php esc_html_e( 'Checkout Restricted', 'wc-conditional-intl-blocker' ); ?></strong>
				<p><?php echo wp_kses_post( $message ); ?></p>
				<?php if ( $restricted_count > 0 ) : ?>
					<small>
						<?php
						echo esc_html( sprintf(
							/* translators: %d: number of restricted items */
							_n(
								'%d restricted item in cart.',
								'%d restricted items in cart.',
								$restricted_count,
								'wc-conditional-intl-blocker'
							),
							$restricted_count
						) );
						?>
					</small>
				<?php endif; ?>
			</div>
			<?php
		}
		$fragments['.wc-cib-minicart-fragment'] = ob_get_clean();

		return $fragments;
	}

	/**
	 * Register WooCommerce Blocks integration.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_blocks_integration() {
		if ( ! class_exists( 'Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface' ) ) {
			return;
		}

		require_once WC_CIB_INCLUDES_DIR . 'blocks/class-blocks-integration.php';

		add_action(
			'woocommerce_blocks_checkout_block_registration',
			function( $integration_registry ) {
				$integration_registry->register( new Blocks_Integration() );
			}
		);

		add_action(
			'woocommerce_blocks_cart_block_registration',
			function( $integration_registry ) {
				$integration_registry->register( new Blocks_Integration() );
			}
		);
	}

	/**
	 * Validate REST API orders.
	 *
	 * @since 1.0.0
	 * @param \WC_Order       $order   Order object.
	 * @param \WP_REST_Request $request Request object.
	 * @return \WC_Order|\WP_Error Order object or error.
	 */
	public function validate_rest_api_order( $order, $request ) {
		// Only validate on order creation (not updates).
		if ( $order->get_id() > 0 ) {
			return $order;
		}

		// Check if order should be blocked.
		if ( $this->checker->is_cart_blocked() ) {
			return new \WP_Error(
				'wc_cib_restriction',
				Settings::get( 'msg_checkout_error' ),
				array( 'status' => 403 )
			);
		}

		return $order;
	}

	/**
	 * Validate Store API checkout (WooCommerce Blocks).
	 *
	 * Hooks into the Store API checkout process to block orders
	 * when restrictions apply. This ensures Checkout Block works correctly.
	 *
	 * @since 1.0.0
	 * @param \WC_Order        $order   Order object being created.
	 * @param \WP_REST_Request $request REST request object.
	 * @throws \Exception When checkout should be blocked.
	 * @return void
	 */
	public function validate_store_api_checkout( $order, $request ) {
		$evaluation = $this->checker->evaluate_cart();

		if ( 'block' === $evaluation['status'] ) {
			$message = Settings::get( 'msg_checkout_error', __( 'Some items in your cart cannot be purchased from your location. Please remove them to proceed.', 'wc-conditional-intl-blocker' ) );

			// Log the block for debugging.
			$this->maybe_log( sprintf(
				'Store API checkout blocked: Country %s, %d restricted items',
				$evaluation['country'],
				count( $evaluation['restricted_lines'] )
			) );

			/**
			 * Fires when Store API checkout is blocked.
			 *
			 * @since 1.0.0
			 * @param string $country          Country code.
			 * @param array  $restricted_lines Restricted cart items.
			 * @param array  $evaluation       Full evaluation result.
			 */
			do_action( 'wc_cib_store_api_checkout_blocked', $evaluation['country'], $evaluation['restricted_lines'], $evaluation );

			// Throw exception to halt checkout process.
			throw new \Exception( esc_html( $message ) );
		}
	}

	/**
	 * Validate cart items via Store API.
	 *
	 * This hook allows us to limit quantities or show warnings for
	 * restricted products in the Cart Block.
	 *
	 * @since 1.0.0
	 * @param int              $limit   Current quantity limit.
	 * @param array            $cart_item Cart item data.
	 * @param string           $cart_key  Cart item key.
	 * @return int Modified quantity limit.
	 */
	public function store_api_validate_cart_item( $limit, $cart_item, $cart_key ) {
		// Check if this specific product is restricted for current customer.
		if ( isset( $cart_item['data'] ) ) {
			$product = $cart_item['data'];
			
			if ( $this->checker->is_product_restricted_for_customer( $product ) ) {
				// Log the restriction.
				$this->maybe_log( sprintf(
					'Store API: Product %s restricted for customer in country %s',
					$product->get_name(),
					$this->checker->get_effective_country()
				) );

				/**
				 * Filters the quantity limit for restricted products.
				 *
				 * Return 0 to prevent adding more, or leave as-is.
				 *
				 * @since 1.0.0
				 * @param int          $limit    Quantity limit.
				 * @param \WC_Product  $product  Product object.
				 * @param array        $cart_item Cart item data.
				 */
				$limit = apply_filters( 'wc_cib_store_api_quantity_limit', $limit, $product, $cart_item );
			}
		}

		return $limit;
	}

	/**
	 * Register REST API endpoint for headless themes.
	 *
	 * Provides a read-only endpoint at:
	 * GET /wp-json/wc-intl-blocker/v1/evaluate
	 *
	 * Returns current evaluation status for cart and session.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_rest_endpoint() {
		register_rest_route(
			'wc-intl-blocker/v1',
			'/evaluate',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'rest_evaluate_cart' ),
				'permission_callback' => '__return_true', // Public endpoint (uses session).
				'args'                => array(
					'context' => array(
						'default'           => 'view',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * REST API endpoint handler: Evaluate current cart.
	 *
	 * Returns evaluation status for headless/decoupled themes.
	 *
	 * @since 1.0.0
	 * @param \WP_REST_Request $request REST request object.
	 * @return \WP_REST_Response|\WP_Error Response object.
	 */
	public function rest_evaluate_cart( $request ) {
		// Ensure WooCommerce is available.
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return new \WP_Error(
				'wc_cib_no_cart',
				__( 'Cart not available.', 'wc-conditional-intl-blocker' ),
				array( 'status' => 503 )
			);
		}

		// Get evaluation result.
		$evaluation = $this->checker->evaluate_cart();

		// Get restricted items with details.
		$restricted_items = array();
		foreach ( $evaluation['restricted_lines'] as $item ) {
			$product = $item['product'];
			$restricted_items[] = array(
				'product_id'   => $item['product_id'],
				'variation_id' => $item['variation_id'],
				'name'         => $product->get_name(),
				'quantity'     => $item['quantity'],
				'sku'          => $product->get_sku(),
				'permalink'    => $product->get_permalink(),
			);
		}

		// Get country details.
		$country_code = $evaluation['country'];
		$country_name = '';
		if ( ! empty( $country_code ) && WC()->countries ) {
			$countries    = WC()->countries->get_countries();
			$country_name = $countries[ $country_code ] ?? $country_code;
		}

		// Build response data.
		$response_data = array(
			'status'             => $evaluation['status'], // 'block' or 'ok'
			'is_blocked'         => 'block' === $evaluation['status'],
			'country'            => array(
				'code'        => $country_code,
				'name'        => $country_name,
				'is_blocked'  => $evaluation['is_blocked_country'],
			),
			'restricted_items'   => $restricted_items,
			'restricted_count'   => count( $restricted_items ),
			'messages'           => array(
				'checkout_error'   => Settings::get( 'msg_checkout_error', '' ),
				'cart_notice'      => Settings::get( 'msg_cart_notice', '' ),
				'minicart_notice'  => Settings::get( 'msg_minicart_notice', '' ),
			),
			'settings'           => array(
				'block_all_except_us'   => Settings::get( 'block_all_except_us', 'yes' ),
				'always_block_canada'   => Settings::get( 'always_block_canada', 'yes' ),
				'mixed_cart_behavior'   => Settings::get( 'mixed_cart_behavior', 'block' ),
			),
			'timestamp'          => current_time( 'mysql' ),
		);

		/**
		 * Filters the REST API evaluation response.
		 *
		 * @since 1.0.0
		 * @param array            $response_data Response data.
		 * @param array            $evaluation    Full evaluation result.
		 * @param \WP_REST_Request $request       REST request object.
		 */
		$response_data = apply_filters( 'wc_cib_rest_evaluate_response', $response_data, $evaluation, $request );

		return rest_ensure_response( $response_data );
	}

	/**
	 * Check if HPOS is enabled.
	 *
	 * @since 1.0.0
	 * @return bool True if HPOS is enabled.
	 */
	public function is_hpos_enabled() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
		}

		return false;
	}

	/**
	 * Get order safely (HPOS compatible).
	 *
	 * @since 1.0.0
	 * @param int $order_id Order ID.
	 * @return \WC_Order|false Order object or false.
	 */
	public function get_order( $order_id ) {
		return wc_get_order( $order_id );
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
			$logger->debug( '[WC CIB Compat] ' . $message, array( 'source' => 'wc-conditional-intl-blocker' ) );
		}
	}
}