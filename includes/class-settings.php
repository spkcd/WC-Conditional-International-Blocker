<?php
/**
 * Settings Class - Admin Settings Page
 *
 * Handles WordPress Settings API integration, field rendering,
 * validation, sanitization, and admin page rendering.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Settings class.
 *
 * @since 1.0.0
 */
class Settings {

	/**
	 * Settings option key.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const OPTION_KEY = 'wc_intl_blocker_settings';

	/**
	 * Settings page slug.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const PAGE_SLUG = 'wc-intl-blocker-settings';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 99 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_wc_intl_blocker_reset_settings', array( $this, 'handle_reset_settings' ) );
	}

	/**
	 * Add admin menu under WooCommerce.
	 *
	 * @since 1.0.0
	 */
	public function add_admin_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'International Blocker Settings', 'wc-conditional-intl-blocker' ),
			__( 'Intl. Blocker', 'wc-conditional-intl-blocker' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings with WordPress Settings API.
	 *
	 * @since 1.0.0
	 */
	public function register_settings() {
		register_setting(
			'wc_intl_blocker_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);

		// Section: Blocking Rules.
		add_settings_section(
			'wc_intl_blocker_blocking_rules',
			__( 'Blocking Rules', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_blocking_rules_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'block_all_except_us',
			__( 'Block all countries except US', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_blocking_rules',
			array(
				'label_for' => 'block_all_except_us',
				'field_key' => 'block_all_except_us',
			)
		);

		add_settings_field(
			'always_block_canada',
			__( 'Always block Canada', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_blocking_rules',
			array(
				'label_for' => 'always_block_canada',
				'field_key' => 'always_block_canada',
			)
		);

		add_settings_field(
			'additional_blocked_countries',
			__( 'Additional blocked countries', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_multiselect_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_blocking_rules',
			array(
				'label_for' => 'additional_blocked_countries',
				'field_key' => 'additional_blocked_countries',
			)
		);

		// Section: Targets.
		add_settings_section(
			'wc_intl_blocker_targets',
			__( 'Targets', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_targets_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'target_categories',
			__( 'Target categories', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_tag_input_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_targets',
			array(
				'label_for' => 'target_categories',
				'field_key' => 'target_categories',
			)
		);

		add_settings_field(
			'target_skus',
			__( 'Target SKUs', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_textarea_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_targets',
			array(
				'label_for'   => 'target_skus',
				'field_key'   => 'target_skus',
				'description' => __( 'Enter SKUs separated by commas. Will be automatically trimmed, uppercased, and de-duplicated.', 'wc-conditional-intl-blocker' ),
			)
		);

		// Section: Behavior.
		add_settings_section(
			'wc_intl_blocker_behavior',
			__( 'Behavior', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_behavior_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'mixed_cart_mode',
			__( 'Mixed cart handling', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_radio_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_behavior',
			array(
				'label_for' => 'mixed_cart_mode',
				'field_key' => 'mixed_cart_mode',
				'options'   => array(
					'block'        => __( 'Block entire order (customer must remove restricted items)', 'wc-conditional-intl-blocker' ),
					'force_remove' => __( 'Require removal of restricted items (auto-remove on checkout)', 'wc-conditional-intl-blocker' ),
				),
			)
		);

		// Section: Messages.
		add_settings_section(
			'wc_intl_blocker_messages',
			__( 'Messages', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_messages_section' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'msg_product_notice',
			__( 'Product notice', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_textarea_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_messages',
			array(
				'label_for'   => 'msg_product_notice',
				'field_key'   => 'msg_product_notice',
				'description' => __( 'Shown on individual product pages for restricted items.', 'wc-conditional-intl-blocker' ),
			)
		);

		add_settings_field(
			'msg_cart_banner',
			__( 'Cart banner', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_textarea_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_messages',
			array(
				'label_for'   => 'msg_cart_banner',
				'field_key'   => 'msg_cart_banner',
				'description' => __( 'Shown at the top of the cart page. Use [contact_link] shortcode to insert contact link.', 'wc-conditional-intl-blocker' ),
			)
		);

		add_settings_field(
			'msg_checkout_error',
			__( 'Checkout error', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_textarea_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_messages',
			array(
				'label_for'   => 'msg_checkout_error',
				'field_key'   => 'msg_checkout_error',
				'description' => __( 'Error message blocking checkout completion. Use [contact_link] shortcode to insert contact link.', 'wc-conditional-intl-blocker' ),
			)
		);

		add_settings_field(
			'msg_minicart_notice',
			__( 'Mini-cart notice', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_textarea_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_messages',
			array(
				'label_for'   => 'msg_minicart_notice',
				'field_key'   => 'msg_minicart_notice',
				'description' => __( 'Compact warning shown in mini-cart widget. Use [cart_link] to insert link to cart page.', 'wc-conditional-intl-blocker' ),
			)
		);

		add_settings_field(
			'contact_link_url',
			__( 'Contact link URL', 'wc-conditional-intl-blocker' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG,
			'wc_intl_blocker_messages',
			array(
				'label_for'   => 'contact_link_url',
				'field_key'   => 'contact_link_url',
				'description' => __( 'URL for the [contact_link] shortcode (e.g., /contact-us or mailto:support@example.com)', 'wc-conditional-intl-blocker' ),
			)
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @since 1.0.0
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'woocommerce_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'wc-intl-blocker-admin',
			WC_CIB_PLUGIN_URL . 'assets/admin.css',
			array(),
			WC_CIB_VERSION
		);

		wp_enqueue_script(
			'wc-intl-blocker-admin',
			WC_CIB_PLUGIN_URL . 'assets/admin.js',
			array( 'jquery', 'selectWoo' ),
			WC_CIB_VERSION,
			true
		);

		wp_localize_script(
			'wc-intl-blocker-admin',
			'wcIntlBlockerAdmin',
			array(
				'confirmReset' => __( 'Are you sure you want to reset all settings to defaults? This cannot be undone.', 'wc-conditional-intl-blocker' ),
			)
		);
	}

	/**
	 * Render settings page.
	 *
	 * @since 1.0.0
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// Handle settings update message.
		if ( isset( $_GET['settings-updated'] ) ) {
			add_settings_error(
				'wc_intl_blocker_messages',
				'wc_intl_blocker_message',
				__( 'Settings saved successfully.', 'wc-conditional-intl-blocker' ),
				'success'
			);
		}

		// Handle reset message.
		if ( isset( $_GET['reset'] ) && 'success' === $_GET['reset'] ) {
			add_settings_error(
				'wc_intl_blocker_messages',
				'wc_intl_blocker_message',
				__( 'Settings reset to defaults successfully.', 'wc-conditional-intl-blocker' ),
				'success'
			);
		}

		settings_errors( 'wc_intl_blocker_messages' );
		?>
		<div class="wrap woocommerce wc-intl-blocker-settings">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<p class="description">
				<?php esc_html_e( 'Configure blocking rules, target products, and customer-facing messages for the WooCommerce Conditional International Blocker.', 'wc-conditional-intl-blocker' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'wc_intl_blocker_settings_group' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( 'Save Settings', 'wc-conditional-intl-blocker' ), 'primary', 'submit', true );
				?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wc-intl-blocker-reset-form">
				<input type="hidden" name="action" value="wc_intl_blocker_reset_settings">
				<?php wp_nonce_field( 'wc_intl_blocker_reset_settings', 'wc_intl_blocker_reset_nonce' ); ?>
				<button type="submit" class="button button-secondary" id="wc-intl-blocker-reset-btn">
					<?php esc_html_e( 'Reset to Defaults', 'wc-conditional-intl-blocker' ); ?>
				</button>
			</form>
		</div>
		<?php
	}

	/**
	 * Section callback: Blocking Rules.
	 *
	 * @since 1.0.0
	 */
	public function render_blocking_rules_section() {
		echo '<p>' . esc_html__( 'Define which countries should be blocked from purchasing restricted items.', 'wc-conditional-intl-blocker' ) . '</p>';
	}

	/**
	 * Section callback: Targets.
	 *
	 * @since 1.0.0
	 */
	public function render_targets_section() {
		echo '<p>' . esc_html__( 'Specify which products should be subject to blocking rules by category or SKU.', 'wc-conditional-intl-blocker' ) . '</p>';
	}

	/**
	 * Section callback: Behavior.
	 *
	 * @since 1.0.0
	 */
	public function render_behavior_section() {
		echo '<p>' . esc_html__( 'Configure how the plugin behaves when a cart contains both restricted and unrestricted items.', 'wc-conditional-intl-blocker' ) . '</p>';
	}

	/**
	 * Section callback: Messages.
	 *
	 * @since 1.0.0
	 */
	public function render_messages_section() {
		echo '<p>' . esc_html__( 'Customize the messages shown to customers when restrictions apply.', 'wc-conditional-intl-blocker' ) . '</p>';
	}

	/**
	 * Render checkbox field.
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_checkbox_field( $args ) {
		$settings = self::get_all();
		$value    = isset( $settings[ $args['field_key'] ] ) ? $settings[ $args['field_key'] ] : 'no';
		$checked  = 'yes' === $value ? 'checked' : '';

		printf(
			'<input type="checkbox" id="%1$s" name="%2$s[%1$s]" value="yes" %3$s>',
			esc_attr( $args['field_key'] ),
			esc_attr( self::OPTION_KEY ),
			esc_attr( $checked )
		);

		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}

	/**
	 * Render multiselect field.
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_multiselect_field( $args ) {
		$settings  = self::get_all();
		$value     = isset( $settings[ $args['field_key'] ] ) ? (array) $settings[ $args['field_key'] ] : array();
		$countries = WC()->countries->get_countries();

		printf(
			'<select id="%1$s" name="%2$s[%1$s][]" class="wc-enhanced-select" multiple="multiple" style="min-width: 400px;" data-placeholder="%3$s">',
			esc_attr( $args['field_key'] ),
			esc_attr( self::OPTION_KEY ),
			esc_attr__( 'Select countries...', 'wc-conditional-intl-blocker' )
		);

		foreach ( $countries as $code => $name ) {
			printf(
				'<option value="%s" %s>%s</option>',
				esc_attr( $code ),
				selected( in_array( $code, $value, true ), true, false ),
				esc_html( $name )
			);
		}

		echo '</select>';

		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}

	/**
	 * Render tag input field (for categories).
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_tag_input_field( $args ) {
		$settings = self::get_all();
		$value    = isset( $settings[ $args['field_key'] ] ) ? $settings[ $args['field_key'] ] : '';

		printf(
			'<input type="text" id="%1$s" name="%2$s[%1$s]" value="%3$s" class="regular-text wc-intl-blocker-tag-input" placeholder="service, epus">',
			esc_attr( $args['field_key'] ),
			esc_attr( self::OPTION_KEY ),
			esc_attr( $value )
		);

		echo '<p class="description">';
		esc_html_e( 'Enter category slugs or names separated by commas. Examples: service, epus, consultation', 'wc-conditional-intl-blocker' );
		echo '</p>';

		// Show resolved term IDs.
		if ( ! empty( $value ) ) {
			$categories = wc_cib_parse_csv( $value );
			$term_ids   = array();

			foreach ( $categories as $slug_or_name ) {
				$term = get_term_by( 'slug', $slug_or_name, 'product_cat' );
				if ( ! $term ) {
					$term = get_term_by( 'name', $slug_or_name, 'product_cat' );
				}
				if ( $term ) {
					$term_ids[] = sprintf( '%s (ID: %d)', $term->name, $term->term_id );
				}
			}

			if ( ! empty( $term_ids ) ) {
				echo '<p class="description wc-intl-blocker-resolved-terms">';
				echo '<strong>' . esc_html__( 'Resolved categories:', 'wc-conditional-intl-blocker' ) . '</strong> ';
				echo esc_html( implode( ', ', $term_ids ) );
				echo '</p>';
			}
		}
	}

	/**
	 * Render textarea field.
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_textarea_field( $args ) {
		$settings = self::get_all();
		$value    = isset( $settings[ $args['field_key'] ] ) ? $settings[ $args['field_key'] ] : '';

		printf(
			'<textarea id="%1$s" name="%2$s[%1$s]" rows="4" class="large-text">%3$s</textarea>',
			esc_attr( $args['field_key'] ),
			esc_attr( self::OPTION_KEY ),
			esc_textarea( $value )
		);

		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}

	/**
	 * Render text field.
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_text_field( $args ) {
		$settings = self::get_all();
		$value    = isset( $settings[ $args['field_key'] ] ) ? $settings[ $args['field_key'] ] : '';

		printf(
			'<input type="text" id="%1$s" name="%2$s[%1$s]" value="%3$s" class="regular-text">',
			esc_attr( $args['field_key'] ),
			esc_attr( self::OPTION_KEY ),
			esc_attr( $value )
		);

		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}

	/**
	 * Render radio field.
	 *
	 * @since 1.0.0
	 * @param array $args Field arguments.
	 */
	public function render_radio_field( $args ) {
		$settings = self::get_all();
		$value    = isset( $settings[ $args['field_key'] ] ) ? $settings[ $args['field_key'] ] : '';

		echo '<fieldset>';
		foreach ( $args['options'] as $option_value => $option_label ) {
			printf(
				'<label><input type="radio" name="%1$s[%2$s]" value="%3$s" %4$s> %5$s</label><br>',
				esc_attr( self::OPTION_KEY ),
				esc_attr( $args['field_key'] ),
				esc_attr( $option_value ),
				checked( $value, $option_value, false ),
				esc_html( $option_label )
			);
		}
		echo '</fieldset>';

		if ( ! empty( $args['description'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $args['description'] ) );
		}
	}

	/**
	 * Handle reset settings action.
	 *
	 * @since 1.0.0
	 */
	public function handle_reset_settings() {
		// Verify nonce.
		if ( ! isset( $_POST['wc_intl_blocker_reset_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wc_intl_blocker_reset_nonce'] ) ), 'wc_intl_blocker_reset_settings' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wc-conditional-intl-blocker' ) );
		}

		// Check permissions.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'wc-conditional-intl-blocker' ) );
		}

		// Reset settings to defaults.
		update_option( self::OPTION_KEY, self::get_defaults() );

		// Clear caches.
		wc_cib_clear_all_caches();

		// Redirect back with success message.
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'  => self::PAGE_SLUG,
					'reset' => 'success',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Get default settings.
	 *
	 * @since 1.0.0
	 * @return array Default settings.
	 */
	public static function get_defaults() {
		return array(
			// Blocking Rules.
			'block_all_except_us'          => 'yes',
			'always_block_canada'          => 'yes',
			'additional_blocked_countries' => array(),

			// Targets.
			'target_categories'            => 'SERVICE,EPUS',
			'target_skus'                  => '',

			// Behavior.
			'mixed_cart_mode'              => 'block',

			// Messages.
			'msg_product_notice'           => __( "This service isn't available in your country. Please [contact_link]contact us[/contact_link] to order.", 'wc-conditional-intl-blocker' ),
			'msg_cart_banner'              => __( "One or more items can't be purchased for your country. Remove them or [contact_link]contact us[/contact_link].", 'wc-conditional-intl-blocker' ),
			'msg_checkout_error'           => __( "Your cart includes items we cannot sell to your country. Please remove restricted items or [contact_link]contact us[/contact_link].", 'wc-conditional-intl-blocker' ),
			'msg_minicart_notice'          => __( 'Restricted items in cart. [cart_link]', 'wc-conditional-intl-blocker' ),
			'contact_link_url'             => '/contact/',
		);
	}

	/**
	 * Get all settings with defaults merged.
	 *
	 * @since 1.0.0
	 * @return array Settings array.
	 */
	public static function get_all() {
		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Get a single setting value.
	 *
	 * @since 1.0.0
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value if setting doesn't exist.
	 * @return mixed Setting value.
	 */
	public static function get( $key, $default = null ) {
		$settings = self::get_all();

		if ( isset( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}

		return $default;
	}

	/**
	 * Update a single setting value.
	 *
	 * @since 1.0.0
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 * @return bool True if updated successfully.
	 */
	public static function update( $key, $value ) {
		$settings         = self::get_all();
		$settings[ $key ] = $value;

		return update_option( self::OPTION_KEY, $settings );
	}

	/**
	 * Sanitize settings callback for Settings API.
	 *
	 * @since 1.0.0
	 * @param array $input Raw input from form.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Boolean settings (stored as 'yes'/'no' for WooCommerce compatibility).
		$bool_settings = array( 'block_all_except_us', 'always_block_canada' );
		foreach ( $bool_settings as $key ) {
			$sanitized[ $key ] = isset( $input[ $key ] ) && 'yes' === $input[ $key ] ? 'yes' : 'no';
		}

		// Array settings - Additional blocked countries with validation.
		if ( isset( $input['additional_blocked_countries'] ) && is_array( $input['additional_blocked_countries'] ) ) {
			$valid_countries   = array_keys( WC()->countries->get_countries() );
			$invalid_countries = array();
			$validated         = array();

			foreach ( $input['additional_blocked_countries'] as $country_code ) {
				$country_code = sanitize_text_field( $country_code );
				$country_code = strtoupper( $country_code );

				if ( in_array( $country_code, $valid_countries, true ) ) {
					$validated[] = $country_code;
				} else {
					$invalid_countries[] = $country_code;
				}
			}

			$sanitized['additional_blocked_countries'] = $validated;

			// Show admin notice for invalid countries.
			if ( ! empty( $invalid_countries ) ) {
				add_settings_error(
					'wc_intl_blocker_messages',
					'wc_intl_blocker_invalid_countries',
					sprintf(
						/* translators: %s: comma-separated list of invalid country codes */
						__( 'Invalid country code(s) removed: %s. Please use valid ISO 2-letter codes.', 'wc-conditional-intl-blocker' ),
						implode( ', ', $invalid_countries )
					),
					'warning'
				);
			}
		} else {
			$sanitized['additional_blocked_countries'] = array();
		}

		// Target categories - CSV string with validation.
		if ( isset( $input['target_categories'] ) ) {
			$raw_categories = sanitize_text_field( $input['target_categories'] );
			$categories     = wc_cib_parse_csv( $raw_categories );
			$normalized     = array();
			$not_found      = array();

			foreach ( $categories as $cat_input ) {
				// Try to resolve to term slug.
				$term = $this->resolve_category_term( $cat_input );

				if ( $term ) {
					$normalized[] = $term->slug;
				} else {
					$not_found[] = $cat_input;
				}
			}

			// Store normalized slugs.
			$sanitized['target_categories'] = implode( ',', $normalized );

			// Show admin warning if some categories couldn't be resolved.
			if ( ! empty( $not_found ) ) {
				add_settings_error(
					'wc_intl_blocker_messages',
					'wc_intl_blocker_category_not_found',
					sprintf(
						/* translators: %s: comma-separated list of category names that couldn't be found */
						__( 'The following categories could not be found and were not saved: %s. Please check category names/slugs.', 'wc-conditional-intl-blocker' ),
						implode( ', ', $not_found )
					),
					'warning'
				);
			}
		} else {
			$sanitized['target_categories'] = 'SERVICE,EPUS';
		}

		// Target SKUs - CSV string (trim, uppercase, de-dupe).
		if ( isset( $input['target_skus'] ) ) {
			$skus = wc_cib_parse_csv( $input['target_skus'] );
			$skus = array_map( 'trim', $skus );
			$skus = array_map( 'strtoupper', $skus );
			$skus = array_filter( $skus ); // Remove empty strings.
			$skus = array_unique( $skus );
			$sanitized['target_skus'] = implode( ',', $skus );
		} else {
			$sanitized['target_skus'] = '';
		}

		// Mixed cart mode - enum.
		$sanitized['mixed_cart_mode'] = isset( $input['mixed_cart_mode'] ) && 'force_remove' === $input['mixed_cart_mode']
			? 'force_remove'
			: 'block';

		// Message fields - allow limited HTML (a, strong, em).
		$allowed_html   = array(
			'a'      => array(
				'href'  => array(),
				'title' => array(),
				'class' => array(),
			),
			'strong' => array(),
			'em'     => array(),
			'br'     => array(),
		);
		$message_fields = array( 'msg_product_notice', 'msg_cart_banner', 'msg_checkout_error', 'msg_minicart_notice' );
		foreach ( $message_fields as $key ) {
			if ( isset( $input[ $key ] ) && ! empty( trim( $input[ $key ] ) ) ) {
				$sanitized[ $key ] = wp_kses( $input[ $key ], $allowed_html );
			} else {
				// Use default if empty.
				$defaults          = self::get_defaults();
				$sanitized[ $key ] = $defaults[ $key ];
				add_settings_error(
					'wc_intl_blocker_messages',
					'wc_intl_blocker_empty_message',
					sprintf(
						/* translators: %s: field name */
						__( 'Message field "%s" cannot be empty. Default value restored.', 'wc-conditional-intl-blocker' ),
						$key
					),
					'warning'
				);
			}
		}

		// Contact link URL with validation.
		if ( isset( $input['contact_link_url'] ) && ! empty( trim( $input['contact_link_url'] ) ) ) {
			$url = trim( $input['contact_link_url'] );

			// Allow relative URLs, absolute URLs, and mailto links.
			if ( 0 === strpos( $url, '/' ) || 0 === strpos( $url, 'http' ) || 0 === strpos( $url, 'mailto:' ) ) {
				$sanitized['contact_link_url'] = esc_url_raw( $url, array( 'http', 'https', 'mailto' ) );
			} else {
				// Invalid URL format.
				$sanitized['contact_link_url'] = '/contact/';
				add_settings_error(
					'wc_intl_blocker_messages',
					'wc_intl_blocker_invalid_contact_url',
					__( 'Invalid contact URL format. Default value restored. Use relative path (/contact/) or full URL (https://...)', 'wc-conditional-intl-blocker' ),
					'warning'
				);
			}
		} else {
			$sanitized['contact_link_url'] = '/contact/';
		}

		// Clear all caches after save.
		wc_cib_clear_all_caches();

		return $sanitized;
	}

	/**
	 * Resolve category input (slug or name) to term object.
	 *
	 * @since 1.0.0
	 * @param string $input Category slug or name.
	 * @return WP_Term|null Term object if found, null otherwise.
	 */
	private function resolve_category_term( $input ) {
		$input = trim( $input );

		if ( empty( $input ) ) {
			return null;
		}

		// Try by slug first.
		$term = get_term_by( 'slug', $input, 'product_cat' );
		if ( $term ) {
			return $term;
		}

		// Try by name.
		$term = get_term_by( 'name', $input, 'product_cat' );
		if ( $term ) {
			return $term;
		}

		return null;
	}
}