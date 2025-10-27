<?php
/**
 * Tests for HPOS (Custom Order Tables) Compatibility
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

/**
 * HPOS compatibility test case.
 */
class Test_HPOS extends WC_Intl_Blocker_Test_Case {

	/**
	 * Test plugin functionality with HPOS enabled.
	 */
	public function test_plugin_works_with_hpos_enabled() {
		// Enable HPOS.
		$this->enable_hpos();
		
		// Create service product.
		$product = $this->test_factory->create_service_product();
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set blocked country.
		$this->set_customer_shipping_country( 'CA' );
		
		// Should block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
	}

	/**
	 * Test country detection with HPOS enabled.
	 */
	public function test_country_detection_with_hpos() {
		// Enable HPOS.
		$this->enable_hpos();
		
		// Set customer country.
		$this->set_customer_shipping_country( 'FR' );
		
		// Get country.
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'FR', $country );
	}

	/**
	 * Test product targeting with HPOS enabled.
	 */
	public function test_product_targeting_with_hpos() {
		// Enable HPOS.
		$this->enable_hpos();
		
		// Create service product.
		$product = $this->test_factory->create_service_product();
		
		// Check if matched.
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertTrue( $result );
	}

	/**
	 * Test cart operations with HPOS enabled.
	 */
	public function test_cart_operations_with_hpos() {
		// Enable HPOS.
		$this->enable_hpos();
		
		// Create and add products.
		$service = $this->test_factory->create_service_product();
		$normal  = $this->test_factory->create_normal_product();
		
		$this->add_product_to_cart( $service->get_id() );
		$this->add_product_to_cart( $normal->get_id() );
		
		// Check cart has restricted products.
		$this->assertCartHasRestrictedProducts( true );
	}

	/**
	 * Test plugin functionality with HPOS disabled (legacy mode).
	 */
	public function test_plugin_works_with_hpos_disabled() {
		// Disable HPOS (use legacy posts).
		$this->disable_hpos();
		
		// Create service product.
		$product = $this->test_factory->create_service_product();
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set blocked country.
		$this->set_customer_shipping_country( 'GB' );
		
		// Should block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
	}

	/**
	 * Test customer data access with HPOS vs legacy.
	 */
	public function test_customer_data_access_hpos_vs_legacy() {
		// Test with HPOS enabled.
		$this->enable_hpos();
		$this->set_customer_shipping_country( 'CA' );
		
		$rules    = Plugin::instance()->rules;
		$country1 = $rules->get_customer_country();
		
		$this->assertEquals( 'CA', $country1 );
		
		// Test with HPOS disabled.
		$this->disable_hpos();
		$this->set_customer_shipping_country( 'FR' );
		
		$country2 = $rules->get_customer_country();
		
		$this->assertEquals( 'FR', $country2 );
	}

	/**
	 * Test variations with HPOS enabled.
	 */
	public function test_variations_with_hpos() {
		// Enable HPOS.
		$this->enable_hpos();
		
		// Create variable product with variations.
		$variable_data = $this->test_factory->create_service_variable_product();
		$variation     = $variable_data['variations'][0];
		
		// Add variation to cart.
		$this->add_product_to_cart( $variation->get_id() );
		
		// Set blocked country.
		$this->set_customer_shipping_country( 'CA' );
		
		// Should block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
	}

	/**
	 * Test virtual products with HPOS enabled.
	 */
	public function test_virtual_products_with_hpos() {
		// Enable HPOS.
		$this->enable_hpos();
		
		// Create virtual product.
		$product = $this->test_factory->create_service_product(
			array( 'virtual' => true )
		);
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set billing country (virtual uses billing).
		$this->set_customer_billing_country( 'DE' );
		$this->set_customer_shipping_country( 'US' );
		
		// Should use billing country.
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'DE', $country );
	}

	/**
	 * Test settings persistence with HPOS enabled.
	 */
	public function test_settings_with_hpos() {
		// Enable HPOS.
		$this->enable_hpos();
		
		// Update setting.
		$this->set_setting( 'always_block_canada', 'no' );
		
		// Verify.
		$value = $this->get_setting( 'always_block_canada' );
		$this->assertEquals( 'no', $value );
		
		// Canada should not be blocked now.
		$this->assertCountryBlocked( 'CA', false );
	}
}