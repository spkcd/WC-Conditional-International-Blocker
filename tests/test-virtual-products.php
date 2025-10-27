<?php
/**
 * Tests for Virtual Product Country Detection
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

/**
 * Virtual product test case.
 */
class Test_Virtual_Products extends WC_Intl_Blocker_Test_Case {

	/**
	 * Test virtual product uses billing country when billing and shipping differ.
	 */
	public function test_virtual_product_uses_billing_country() {
		// Create virtual service product.
		$product = $this->test_factory->create_service_product(
			array(
				'virtual'      => true,
				'downloadable' => false,
			)
		);
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set different billing and shipping countries.
		$this->set_customer_billing_country( 'CA' ); // Blocked.
		$this->set_customer_shipping_country( 'US' ); // Allowed.
		
		// Should use billing country (CA) and block.
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'CA', $country );
		
		$result = $rules->should_block_checkout();
		$this->assertTrue( $result['blocked'] );
	}

	/**
	 * Test physical product uses shipping country.
	 */
	public function test_physical_product_uses_shipping_country() {
		// Create physical service product.
		$product = $this->test_factory->create_service_product(
			array(
				'virtual'      => false,
				'downloadable' => false,
			)
		);
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set different billing and shipping countries.
		$this->set_customer_billing_country( 'US' ); // Allowed.
		$this->set_customer_shipping_country( 'CA' ); // Blocked.
		
		// Should use shipping country (CA) and block.
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'CA', $country );
		
		$result = $rules->should_block_checkout();
		$this->assertTrue( $result['blocked'] );
	}

	/**
	 * Test cart with all virtual products uses billing country.
	 */
	public function test_all_virtual_cart_uses_billing() {
		// Create two virtual products.
		$virtual1 = $this->test_factory->create_service_product(
			array(
				'name'    => 'Virtual Service 1',
				'virtual' => true,
			)
		);
		$virtual2 = $this->test_factory->create_service_product(
			array(
				'name'    => 'Virtual Service 2',
				'virtual' => true,
			)
		);
		
		// Add to cart.
		$this->add_product_to_cart( $virtual1->get_id() );
		$this->add_product_to_cart( $virtual2->get_id() );
		
		// Set billing to blocked country, shipping to allowed.
		$this->set_customer_billing_country( 'FR' ); // Blocked.
		$this->set_customer_shipping_country( 'US' ); // Allowed.
		
		// Should use billing country and block.
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'FR', $country );
	}

	/**
	 * Test mixed cart (virtual + physical) uses shipping country.
	 */
	public function test_mixed_virtual_physical_uses_shipping() {
		// Create virtual and physical products.
		$virtual  = $this->test_factory->create_service_product(
			array(
				'name'    => 'Virtual Service',
				'virtual' => true,
			)
		);
		$physical = $this->test_factory->create_normal_product(
			array(
				'name'    => 'Physical Product',
				'virtual' => false,
			)
		);
		
		// Add to cart.
		$this->add_product_to_cart( $virtual->get_id() );
		$this->add_product_to_cart( $physical->get_id() );
		
		// Set billing to allowed, shipping to blocked.
		$this->set_customer_billing_country( 'US' ); // Allowed.
		$this->set_customer_shipping_country( 'CA' ); // Blocked.
		
		// Should use shipping country (has physical item).
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'CA', $country );
	}

	/**
	 * Test downloadable product uses billing country.
	 */
	public function test_downloadable_product_uses_billing() {
		// Create downloadable service product.
		$product = $this->test_factory->create_service_product(
			array(
				'virtual'      => true,
				'downloadable' => true,
			)
		);
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set billing to blocked, shipping to allowed.
		$this->set_customer_billing_country( 'GB' ); // Blocked.
		$this->set_customer_shipping_country( 'US' ); // Allowed.
		
		// Should use billing country.
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'GB', $country );
	}

	/**
	 * Test virtual product with no billing falls back to shipping.
	 */
	public function test_virtual_no_billing_fallback_to_shipping() {
		// Create virtual product.
		$product = $this->test_factory->create_service_product(
			array( 'virtual' => true )
		);
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set only shipping country (no billing).
		WC()->customer->set_billing_country( '' );
		$this->set_customer_shipping_country( 'FR' );
		
		// Should fallback to shipping country.
		$rules   = Plugin::instance()->rules;
		$country = $rules->get_customer_country();
		
		$this->assertEquals( 'FR', $country );
	}
}