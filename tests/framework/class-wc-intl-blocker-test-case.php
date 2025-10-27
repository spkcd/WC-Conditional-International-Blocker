<?php
/**
 * Base Test Case for WC Conditional International Blocker Tests
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

use WC_Unit_Test_Case;
use WCIntlBlocker\Settings;
use WCIntlBlocker\Plugin;

/**
 * Base test case with common setup/teardown and utilities.
 */
class WC_Intl_Blocker_Test_Case extends WC_Unit_Test_Case {

	/**
	 * Test data factory instance.
	 *
	 * @var Test_Data_Factory
	 */
	protected $test_factory;

	/**
	 * Setup test case.
	 */
	public function setUp(): void {
		parent::setUp();

		// Initialize test data factory.
		$this->test_factory = new Test_Data_Factory();

		// Reset settings to defaults.
		$this->reset_settings_to_defaults();

		// Clear WooCommerce cart.
		WC()->cart->empty_cart();
		
		// Clear session data.
		if ( WC()->session ) {
			WC()->session->set( 'wc_cib_geo_country', null );
		}
	}

	/**
	 * Teardown test case.
	 */
	public function tearDown(): void {
		// Clear all caches.
		\wc_cib_clear_all_caches();

		// Reset settings.
		$this->reset_settings_to_defaults();

		// Clear cart.
		WC()->cart->empty_cart();

		parent::tearDown();
	}

	/**
	 * Reset settings to defaults.
	 */
	protected function reset_settings_to_defaults() {
		update_option( Settings::OPTION_KEY, Settings::get_defaults() );
		\wc_cib_clear_all_caches();
	}

	/**
	 * Set a specific setting value.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 */
	protected function set_setting( $key, $value ) {
		Settings::update( $key, $value );
		\wc_cib_clear_all_caches();
	}

	/**
	 * Get a specific setting value.
	 *
	 * @param string $key Setting key.
	 * @return mixed Setting value.
	 */
	protected function get_setting( $key ) {
		return Settings::get( $key );
	}

	/**
	 * Enable HPOS (Custom Order Tables).
	 */
	protected function enable_hpos() {
		update_option( 'woocommerce_custom_orders_table_enabled', 'yes' );
		update_option( 'woocommerce_feature_custom_order_tables_enabled', 'yes' );
	}

	/**
	 * Disable HPOS (use legacy post-based orders).
	 */
	protected function disable_hpos() {
		update_option( 'woocommerce_custom_orders_table_enabled', 'no' );
		update_option( 'woocommerce_feature_custom_order_tables_enabled', 'no' );
	}

	/**
	 * Set customer shipping country.
	 *
	 * @param string $country_code ISO 2-letter country code.
	 */
	protected function set_customer_shipping_country( $country_code ) {
		WC()->customer->set_shipping_country( $country_code );
		WC()->customer->save();
	}

	/**
	 * Set customer billing country.
	 *
	 * @param string $country_code ISO 2-letter country code.
	 */
	protected function set_customer_billing_country( $country_code ) {
		WC()->customer->set_billing_country( $country_code );
		WC()->customer->save();
	}

	/**
	 * Clear customer country data.
	 */
	protected function clear_customer_country() {
		WC()->customer->set_shipping_country( '' );
		WC()->customer->set_billing_country( '' );
		WC()->customer->save();
	}

	/**
	 * Add product to cart.
	 *
	 * @param int $product_id Product ID.
	 * @param int $quantity   Quantity.
	 * @return string|bool Cart item key or false on failure.
	 */
	protected function add_product_to_cart( $product_id, $quantity = 1 ) {
		return WC()->cart->add_to_cart( $product_id, $quantity );
	}

	/**
	 * Create a test customer with address.
	 *
	 * @param string $country_code Country code for both billing and shipping.
	 * @return \WC_Customer Customer object.
	 */
	protected function create_customer_with_country( $country_code ) {
		$customer = new \WC_Customer();
		$customer->set_billing_country( $country_code );
		$customer->set_shipping_country( $country_code );
		$customer->set_email( 'test@example.com' );
		$customer->save();
		
		return $customer;
	}

	/**
	 * Assert that cart has restricted products.
	 *
	 * @param bool $expected Expected result.
	 */
	protected function assertCartHasRestrictedProducts( $expected = true ) {
		$rules  = Plugin::instance()->rules;
		$result = $rules->cart_has_restricted_products();
		
		if ( $expected ) {
			$this->assertTrue( $result, 'Cart should have restricted products.' );
		} else {
			$this->assertFalse( $result, 'Cart should not have restricted products.' );
		}
	}

	/**
	 * Assert that country is blocked.
	 *
	 * @param string $country_code Country code.
	 * @param bool   $expected     Expected result.
	 */
	protected function assertCountryBlocked( $country_code, $expected = true ) {
		$rules  = Plugin::instance()->rules;
		$result = $rules->is_blocked_country( $country_code );
		
		if ( $expected ) {
			$this->assertTrue( $result, "Country {$country_code} should be blocked." );
		} else {
			$this->assertFalse( $result, "Country {$country_code} should not be blocked." );
		}
	}
}