<?php
/**
 * Tests for Mixed Cart Behavior
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

/**
 * Mixed cart behavior test case.
 */
class Test_Mixed_Cart extends WC_Intl_Blocker_Test_Case {

	/**
	 * Test mixed cart blocks checkout in "block" mode.
	 */
	public function test_mixed_cart_blocks_in_block_mode() {
		// Set mode to "block" (default).
		$this->set_setting( 'mixed_cart_mode', 'block' );
		
		// Create service and normal products.
		$service_product = $this->test_factory->create_service_product();
		$normal_product  = $this->test_factory->create_normal_product();
		
		// Add both to cart.
		$this->add_product_to_cart( $service_product->get_id() );
		$this->add_product_to_cart( $normal_product->get_id() );
		
		// Set blocked country.
		$this->set_customer_shipping_country( 'CA' );
		
		// Should block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
		$this->assertEquals( 'hard', $result['type'] );
	}

	/**
	 * Test mixed cart with only normal products in allowed country.
	 */
	public function test_mixed_cart_normal_products_only() {
		// Create two normal products.
		$normal1 = $this->test_factory->create_normal_product( array( 'name' => 'Normal 1' ) );
		$normal2 = $this->test_factory->create_normal_product( array( 'name' => 'Normal 2' ) );
		
		// Add both to cart.
		$this->add_product_to_cart( $normal1->get_id() );
		$this->add_product_to_cart( $normal2->get_id() );
		
		// Set blocked country (but no restricted items).
		$this->set_customer_shipping_country( 'CA' );
		
		// Should NOT block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertFalse( $result['blocked'] );
	}

	/**
	 * Test single restricted product blocks checkout in blocked country.
	 */
	public function test_single_restricted_product_blocks() {
		// Create service product.
		$product = $this->test_factory->create_service_product();
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set blocked country.
		$this->set_customer_shipping_country( 'FR' );
		
		// Should block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
	}

	/**
	 * Test mixed cart with multiple restricted items.
	 */
	public function test_mixed_cart_multiple_restricted() {
		// Create multiple service products.
		$service1 = $this->test_factory->create_service_product( array( 'name' => 'Service 1' ) );
		$service2 = $this->test_factory->create_epus_product( array( 'name' => 'EPUS 1' ) );
		$normal   = $this->test_factory->create_normal_product();
		
		// Add all to cart.
		$this->add_product_to_cart( $service1->get_id() );
		$this->add_product_to_cart( $service2->get_id() );
		$this->add_product_to_cart( $normal->get_id() );
		
		// Set blocked country.
		$this->set_customer_shipping_country( 'GB' );
		
		// Should block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
	}

	/**
	 * Test cart with restricted items in allowed country.
	 */
	public function test_restricted_items_in_allowed_country() {
		// Create service product.
		$product = $this->test_factory->create_service_product();
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set allowed country (US).
		$this->set_customer_shipping_country( 'US' );
		
		// Should NOT block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertFalse( $result['blocked'] );
	}

	/**
	 * Test empty cart does not block.
	 */
	public function test_empty_cart_does_not_block() {
		// Empty cart.
		WC()->cart->empty_cart();
		
		// Set blocked country.
		$this->set_customer_shipping_country( 'CA' );
		
		// Should NOT block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertFalse( $result['blocked'] );
	}

	/**
	 * Test cart with variations inheriting restricted category.
	 */
	public function test_cart_with_restricted_variation() {
		// Create service variable product.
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
}