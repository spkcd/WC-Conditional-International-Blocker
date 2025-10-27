<?php
/**
 * Tests for Country Blocking Logic
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

/**
 * Country blocking test case.
 */
class Test_Country_Blocking extends WC_Intl_Blocker_Test_Case {

	/**
	 * Test US is allowed (default settings).
	 */
	public function test_us_is_allowed() {
		$this->assertCountryBlocked( 'US', false );
	}

	/**
	 * Test Canada is blocked (default settings).
	 */
	public function test_canada_is_blocked() {
		$this->assertCountryBlocked( 'CA', true );
	}

	/**
	 * Test France is blocked when "block all except US" is enabled.
	 */
	public function test_france_blocked_when_block_all_except_us() {
		// Default settings have "block all except US" enabled.
		$this->assertCountryBlocked( 'FR', true );
	}

	/**
	 * Test Germany is blocked when "block all except US" is enabled.
	 */
	public function test_germany_blocked_when_block_all_except_us() {
		$this->assertCountryBlocked( 'DE', true );
	}

	/**
	 * Test UK is blocked when "block all except US" is enabled.
	 */
	public function test_uk_blocked_when_block_all_except_us() {
		$this->assertCountryBlocked( 'GB', true );
	}

	/**
	 * Test Canada blocking can be disabled.
	 */
	public function test_canada_blocking_can_be_disabled() {
		// Disable Canada blocking.
		$this->set_setting( 'always_block_canada', 'no' );
		
		// Canada should not be blocked now.
		$this->assertCountryBlocked( 'CA', false );
	}

	/**
	 * Test "block all except US" can be disabled.
	 */
	public function test_block_all_except_us_can_be_disabled() {
		// Disable both blocking rules.
		$this->set_setting( 'block_all_except_us', 'no' );
		$this->set_setting( 'always_block_canada', 'no' );
		
		// France should not be blocked now.
		$this->assertCountryBlocked( 'FR', false );
		
		// US still allowed.
		$this->assertCountryBlocked( 'US', false );
	}

	/**
	 * Test additional blocked countries.
	 */
	public function test_additional_blocked_countries() {
		// Disable default blocking rules.
		$this->set_setting( 'block_all_except_us', 'no' );
		$this->set_setting( 'always_block_canada', 'no' );
		
		// Add Mexico to blocked countries.
		$this->set_setting( 'additional_blocked_countries', array( 'MX', 'BR' ) );
		
		// Mexico should be blocked.
		$this->assertCountryBlocked( 'MX', true );
		
		// Brazil should be blocked.
		$this->assertCountryBlocked( 'BR', true );
		
		// US should not be blocked.
		$this->assertCountryBlocked( 'US', false );
		
		// France should not be blocked.
		$this->assertCountryBlocked( 'FR', false );
	}

	/**
	 * Test blocking precedence: Canada always blocked regardless of other settings.
	 */
	public function test_canada_blocking_precedence() {
		// Enable Canada blocking, but disable "block all except US".
		$this->set_setting( 'always_block_canada', 'yes' );
		$this->set_setting( 'block_all_except_us', 'no' );
		
		// Canada should still be blocked.
		$this->assertCountryBlocked( 'CA', true );
		
		// France should not be blocked.
		$this->assertCountryBlocked( 'FR', false );
	}

	/**
	 * Test empty country code (unknown) is not blocked.
	 */
	public function test_unknown_country_not_blocked() {
		$this->assertCountryBlocked( '', false );
	}

	/**
	 * Test null country is not blocked.
	 */
	public function test_null_country_not_blocked() {
		$rules  = Plugin::instance()->rules;
		$result = $rules->is_blocked_country( null );
		
		$this->assertFalse( $result );
	}

	/**
	 * Test blocking rules precedence order.
	 */
	public function test_blocking_precedence_order() {
		// All three rules enabled.
		$this->set_setting( 'always_block_canada', 'yes' );
		$this->set_setting( 'block_all_except_us', 'yes' );
		$this->set_setting( 'additional_blocked_countries', array( 'MX' ) );
		
		// Canada blocked (rule 1).
		$this->assertCountryBlocked( 'CA', true );
		
		// France blocked (rule 2).
		$this->assertCountryBlocked( 'FR', true );
		
		// Mexico blocked (rule 3).
		$this->assertCountryBlocked( 'MX', true );
		
		// US allowed.
		$this->assertCountryBlocked( 'US', false );
	}

	/**
	 * Test should_block_checkout returns correct result for blocked country.
	 */
	public function test_should_block_checkout_with_blocked_country() {
		// Create a service product.
		$product = $this->test_factory->create_service_product();
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set customer country to Canada (blocked).
		$this->set_customer_shipping_country( 'CA' );
		
		// Should block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
		$this->assertEquals( 'hard', $result['type'] );
		$this->assertNotEmpty( $result['message'] );
	}

	/**
	 * Test should_block_checkout returns false for allowed country.
	 */
	public function test_should_block_checkout_with_allowed_country() {
		// Create a service product.
		$product = $this->test_factory->create_service_product();
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Set customer country to US (allowed).
		$this->set_customer_shipping_country( 'US' );
		
		// Should not block checkout.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertFalse( $result['blocked'] );
	}

	/**
	 * Test unknown country shows soft warning.
	 */
	public function test_unknown_country_soft_warning() {
		// Create a service product.
		$product = $this->test_factory->create_service_product();
		
		// Add to cart.
		$this->add_product_to_cart( $product->get_id() );
		
		// Clear customer country (unknown).
		$this->clear_customer_country();
		
		// Should show soft warning, not hard block.
		$rules  = Plugin::instance()->rules;
		$result = $rules->should_block_checkout();
		
		$this->assertTrue( $result['blocked'] );
		$this->assertEquals( 'soft', $result['type'] );
		$this->assertNotEmpty( $result['message'] );
	}
}