<?php
/**
 * Notices Class - Frontend User Notices
 *
 * Handles displaying restriction notices on product pages, cart, checkout, and mini-cart.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Notices class.
 *
 * @since 1.0.0
 */
class Notices {

	/**
	 * Checker instance.
	 *
	 * @since 1.0.0
	 * @var Checker
	 */
	private $checker;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 * @param Checker $checker Checker instance.
	 */
	public function __construct( $checker ) {
		$this->checker = $checker;

		$this->init_hooks();
	}

	/**
	 * Initialize hooks for displaying notices.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_hooks() {
		// Product page notice.
		add_action( 'woocommerce_single_product_summary', array( $this, 'show_product_notice' ), 25 );

		// Cart page banner with restricted items list.
		add_action( 'woocommerce_before_cart', array( $this, 'show_cart_banner' ), 5 );

		// Cart page bulk remove button (if force_remove mode).
		add_action( 'woocommerce_after_cart_table', array( $this, 'show_bulk_remove_button' ), 5 );

		// Checkout page banner.
		add_action( 'woocommerce_before_checkout_form', array( $this, 'show_checkout_banner' ), 5 );

		// Mini-cart notice.
		add_action( 'woocommerce_widget_shopping_cart_before_buttons', array( $this, 'show_minicart_notice' ) );

		// Handle bulk remove action.
		add_action( 'template_redirect', array( $this, 'handle_bulk_remove_action' ) );
	}

	/**
	 * Show dismissible notice on product page if product is restricted for current customer.
	 *
	 * Only shows if the effective country is blocked - avoids false positives from geolocation.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function show_product_notice() {
		global $product;

		if ( ! $product ) {
			return;
		}

		// Check if product is restricted for customer.
		if ( ! $this->checker->is_product_restricted_for_customer( $product ) ) {
			return;
		}

		// Get message from settings.
		$message = Settings::get( 'msg_product_notice' );

		// Process shortcodes.
		$message = $this->process_shortcodes( $message );

		/**
		 * Filters the product notice message.
		 *
		 * @since 1.0.0
		 * @param string      $message    Notice message.
		 * @param string      $context    Context ('product').
		 * @param int         $product_id Product ID.
		 */
		$message = apply_filters( 'wc_cib_notice_message', $message, 'product', $product->get_id() );

		// Render dismissible notice.
		$this->render_dismissible_notice( $message, 'warning', 'wc-cib-product-notice' );
	}

	/**
	 * Show prominent banner on cart page with list of restricted items.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function show_cart_banner() {
		if ( ! $this->checker->is_cart_blocked() ) {
			return;
		}

		// Get message from settings.
		$message = Settings::get( 'msg_cart_banner' );

		// Process shortcodes.
		$message = $this->process_shortcodes( $message );

		/**
		 * Filters the cart banner message.
		 *
		 * @since 1.0.0
		 * @param string $message    Notice message.
		 * @param string $context    Context ('cart').
		 * @param int    $product_id Product ID (0 for cart-wide notices).
		 */
		$message = apply_filters( 'wc_cib_notice_message', $message, 'cart', 0 );

		// Get restricted items details.
		$restricted_items = $this->checker->get_restricted_cart_items_details();

		// Render banner with items list.
		$this->render_cart_banner( $message, $restricted_items );
	}

	/**
	 * Show bulk "Remove restricted items" button on cart page if force_remove mode is enabled.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function show_bulk_remove_button() {
		// Only show if cart is blocked.
		if ( ! $this->checker->is_cart_blocked() ) {
			return;
		}

		// Only show if mixed_cart_mode is 'force_remove'.
		$mixed_cart_mode = Settings::get( 'mixed_cart_mode', 'block' );
		if ( 'force_remove' !== $mixed_cart_mode ) {
			return;
		}

		// Get button text.
		$button_text = __( 'Remove Restricted Items', 'wc-conditional-intl-blocker' );

		/**
		 * Filters the bulk remove button text.
		 *
		 * @since 1.0.0
		 * @param string $button_text Button text.
		 */
		$button_text = apply_filters( 'wc_cib_bulk_remove_button_text', $button_text );

		// Generate nonce for security.
		$nonce_url = wp_nonce_url( add_query_arg( 'wc_cib_bulk_remove', '1' ), 'wc_cib_bulk_remove', 'wc_cib_nonce' );

		?>
		<div class="wc-cib-bulk-remove-wrapper">
			<a href="<?php echo esc_url( $nonce_url ); ?>" class="button wc-cib-bulk-remove-button">
				<?php echo esc_html( $button_text ); ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Handle bulk remove action for restricted items.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function handle_bulk_remove_action() {
		// Check if bulk remove action was triggered.
		if ( ! isset( $_GET['wc_cib_bulk_remove'] ) || '1' !== $_GET['wc_cib_bulk_remove'] ) {
			return;
		}

		// Verify nonce.
		if ( ! isset( $_GET['wc_cib_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wc_cib_nonce'] ) ), 'wc_cib_bulk_remove' ) ) {
			wc_add_notice( __( 'Security check failed.', 'wc-conditional-intl-blocker' ), 'error' );
			return;
		}

		// Get restricted items.
		$restricted_items = $this->checker->get_restricted_cart_items_details();

		if ( empty( $restricted_items ) ) {
			wc_add_notice( __( 'No restricted items found in cart.', 'wc-conditional-intl-blocker' ), 'notice' );
			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}

		// Remove each restricted item from cart.
		$removed_count = 0;
		foreach ( $restricted_items as $item ) {
			WC()->cart->remove_cart_item( $item['key'] );
			$removed_count++;
		}

		// Add success notice.
		$message = sprintf(
			/* translators: %d: number of items removed */
			_n(
				'Removed %d restricted item from your cart.',
				'Removed %d restricted items from your cart.',
				$removed_count,
				'wc-conditional-intl-blocker'
			),
			$removed_count
		);

		/**
		 * Filters the bulk remove success message.
		 *
		 * @since 1.0.0
		 * @param string $message       Success message.
		 * @param int    $removed_count Number of items removed.
		 */
		$message = apply_filters( 'wc_cib_bulk_remove_success_message', $message, $removed_count );

		wc_add_notice( $message, 'success' );

		// Redirect to cart.
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	/**
	 * Show banner on checkout page if cart is blocked.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function show_checkout_banner() {
		if ( ! $this->checker->is_cart_blocked() ) {
			return;
		}

		// Get message from settings.
		$message = Settings::get( 'msg_checkout_error' );

		// Process shortcodes.
		$message = $this->process_shortcodes( $message );

		/** This filter is documented in includes/class-notices.php */
		$message = apply_filters( 'wc_cib_notice_message', $message, 'checkout', 0 );

		// Render error notice.
		$this->render_notice( $message, 'error', 'wc-cib-checkout-banner' );
	}

	/**
	 * Show compact notice in mini-cart if cart contains restricted items.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function show_minicart_notice() {
		if ( ! $this->checker->is_cart_blocked() ) {
			return;
		}

		// Get message from settings.
		$message = Settings::get( 'msg_minicart_notice' );

		// Process shortcodes (add cart link).
		$message = $this->process_shortcodes( $message );

		/**
		 * Filters the mini-cart notice message.
		 *
		 * @since 1.0.0
		 * @param string $message Notice message.
		 * @param string $context Context ('minicart').
		 */
		$message = apply_filters( 'wc_cib_notice_message', $message, 'minicart', 0 );

		// Render compact notice.
		$this->render_notice( $message, 'warning', 'wc-cib-minicart-notice' );
	}

	/**
	 * Render cart banner with restricted items list and remove buttons.
	 *
	 * @since 1.0.0
	 * @param string $message          Banner message.
	 * @param array  $restricted_items Array of restricted items with details.
	 * @return void
	 */
	private function render_cart_banner( $message, $restricted_items ) {
		if ( empty( $message ) ) {
			return;
		}

		/**
		 * Filters whether to show the restricted items list in the cart banner.
		 *
		 * @since 1.0.0
		 * @param bool $show_list Whether to show the list. Default true.
		 */
		$show_list = apply_filters( 'wc_cib_cart_banner_show_items_list', true );

		?>
		<div class="woocommerce-error wc-cib-notice wc-cib-cart-banner" role="alert">
			<div class="wc-cib-banner-message">
				<?php echo wp_kses_post( wpautop( $message ) ); ?>
			</div>

			<?php if ( $show_list && ! empty( $restricted_items ) ) : ?>
				<div class="wc-cib-restricted-items-list">
					<strong><?php esc_html_e( 'Restricted items in your cart:', 'wc-conditional-intl-blocker' ); ?></strong>
					<ul class="wc-cib-items">
						<?php foreach ( $restricted_items as $item ) : ?>
							<li class="wc-cib-item">
								<div class="wc-cib-item-thumbnail">
									<?php echo wp_kses_post( $item['thumbnail'] ); ?>
								</div>
								<div class="wc-cib-item-details">
									<a href="<?php echo esc_url( $item['permalink'] ); ?>" class="wc-cib-item-name">
										<?php echo esc_html( $item['name'] ); ?>
									</a>
									<span class="wc-cib-item-quantity">
										<?php
										/* translators: %d: quantity */
										printf( esc_html__( 'Qty: %d', 'wc-conditional-intl-blocker' ), (int) $item['quantity'] );
										?>
									</span>
								</div>
								<div class="wc-cib-item-actions">
									<a href="<?php echo esc_url( $item['remove_link'] ); ?>" 
									   class="button wc-cib-remove-button"
									   aria-label="<?php echo esc_attr( sprintf( __( 'Remove %s from cart', 'wc-conditional-intl-blocker' ), $item['name'] ) ); ?>">
										<?php esc_html_e( 'Remove', 'wc-conditional-intl-blocker' ); ?>
									</a>
								</div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render a dismissible notice with consistent styling.
	 *
	 * @since 1.0.0
	 * @param string $message Notice message.
	 * @param string $type    Notice type (error, warning, info, success).
	 * @param string $class   Additional CSS class.
	 * @return void
	 */
	private function render_dismissible_notice( $message, $type = 'info', $class = '' ) {
		if ( empty( $message ) ) {
			return;
		}

		$classes = array(
			'woocommerce-' . $type,
			'wc-cib-notice',
			'wc-cib-dismissible',
			$class,
		);

		?>
		<div class="<?php echo esc_attr( implode( ' ', array_filter( $classes ) ) ); ?>" role="alert">
			<?php echo wp_kses_post( wpautop( $message ) ); ?>
			<button type="button" class="wc-cib-dismiss" aria-label="<?php esc_attr_e( 'Dismiss', 'wc-conditional-intl-blocker' ); ?>">
				<span aria-hidden="true">&times;</span>
			</button>
		</div>
		<?php
	}

	/**
	 * Render a notice with consistent styling.
	 *
	 * @since 1.0.0
	 * @param string $message Notice message.
	 * @param string $type    Notice type (error, warning, info, success).
	 * @param string $class   Additional CSS class.
	 * @return void
	 */
	private function render_notice( $message, $type = 'info', $class = '' ) {
		if ( empty( $message ) ) {
			return;
		}

		$classes = array(
			'woocommerce-' . $type,
			'wc-cib-notice',
			$class,
		);

		printf(
			'<div class="%s" role="alert">%s</div>',
			esc_attr( implode( ' ', array_filter( $classes ) ) ),
			wp_kses_post( wpautop( $message ) )
		);
	}

	/**
	 * Process shortcodes in notice messages.
	 *
	 * Supports:
	 * - [contact_link]text[/contact_link] - Wraps text in contact URL link
	 * - [cart_link] - Inserts link to cart page
	 *
	 * @since 1.0.0
	 * @param string $message Message with shortcodes.
	 * @return string Processed message with HTML links.
	 */
	private function process_shortcodes( $message ) {
		if ( empty( $message ) ) {
			return $message;
		}

		// Process [contact_link]...[/contact_link] shortcode.
		$contact_url = Settings::get( 'contact_link_url', '/contact' );
		if ( ! empty( $contact_url ) ) {
			$message = preg_replace_callback(
				'/\[contact_link\](.*?)\[\/contact_link\]/i',
				function( $matches ) use ( $contact_url ) {
					$link_text = ! empty( $matches[1] ) ? $matches[1] : __( 'contact us', 'wc-conditional-intl-blocker' );
					return sprintf(
						'<a href="%s" class="wc-cib-contact-link">%s</a>',
						esc_url( $contact_url ),
						esc_html( $link_text )
					);
				},
				$message
			);
		}

		// Process [cart_link] shortcode.
		$message = str_replace(
			'[cart_link]',
			sprintf(
				'<a href="%s" class="wc-cib-cart-link">%s</a>',
				esc_url( wc_get_cart_url() ),
				esc_html__( 'View Cart', 'wc-conditional-intl-blocker' )
			),
			$message
		);

		/**
		 * Filters the processed message with shortcodes replaced.
		 *
		 * @since 1.0.0
		 * @param string $message Processed message.
		 */
		return apply_filters( 'wc_cib_processed_message', $message );
	}
}