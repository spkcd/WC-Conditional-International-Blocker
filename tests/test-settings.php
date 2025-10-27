<?php
/**
 * Tests for Settings Validation and Persistence
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Settings;

/**
 * Settings test case.
 */
class Test_Settings extends WC_Intl_Blocker_Test_Case {

	/**
	 * Test default settings are correct.
	 */
	public function test_default_settings() {
		$defaults = Settings::get_defaults();
		
		$this->assertEquals( 'yes', $defaults['block_all_except_us'] );
		$this->assertEquals( 'yes', $defaults['always_block_canada'] );
		$this->assertEquals( array(), $defaults['additional_blocked_countries'] );
		$this->assertEquals( 'SERVICE,EPUS', $defaults['target_categories'] );
		$this->assertEquals( '', $defaults['target_skus'] );
		$this->assertEquals( 'block', $defaults['mixed_cart_mode'] );
		$this->assertNotEmpty( $defaults['msg_product_notice'] );
		$this->assertNotEmpty( $defaults['msg_cart_banner'] );
		$this->assertNotEmpty( $defaults['msg_checkout_error'] );
		$this->assertEquals( '/contact/', $defaults['contact_link_url'] );
	}

	/**
	 * Test settings persistence.
	 */
	public function test_settings_persistence() {
		// Update a setting.
		Settings::update( 'always_block_canada', 'no' );
		
		// Retrieve it.
		$value = Settings::get( 'always_block_canada' );
		
		$this->assertEquals( 'no', $value );
	}

	/**
	 * Test get all settings merges with defaults.
	 */
	public function test_get_all_settings_merges_defaults() {
		// Update only one setting.
		update_option( Settings::OPTION_KEY, array( 'always_block_canada' => 'no' ) );
		
		// Get all should merge with defaults.
		$settings = Settings::get_all();
		
		$this->assertEquals( 'no', $settings['always_block_canada'] );
		$this->assertEquals( 'yes', $settings['block_all_except_us'] ); // From defaults.
	}

	/**
	 * Test SKU sanitization: uppercase, trim, unique.
	 */
	public function test_sku_sanitization() {
		$settings_obj = new Settings();
		
		$input = array(
			'block_all_except_us'          => 'yes',
			'always_block_canada'          => 'yes',
			'additional_blocked_countries' => array(),
			'target_categories'            => 'SERVICE',
			'target_skus'                  => 'abc-123, ABC-123, def-456,  , ghi-789',
			'mixed_cart_mode'              => 'block',
			'msg_product_notice'           => 'Test message',
			'msg_cart_banner'              => 'Test banner',
			'msg_checkout_error'           => 'Test error',
			'msg_minicart_notice'          => 'Test mini',
			'contact_link_url'             => '/contact/',
		);
		
		$sanitized = $settings_obj->sanitize_settings( $input );
		
		// Should be uppercase, unique, trimmed, no empty strings.
		$expected_skus = 'ABC-123,DEF-456,GHI-789';
		$this->assertEquals( $expected_skus, $sanitized['target_skus'] );
	}

	/**
	 * Test country code validation.
	 */
	public function test_country_code_validation() {
		$settings_obj = new Settings();
		
		$input = array(
			'block_all_except_us'          => 'yes',
			'always_block_canada'          => 'yes',
			'additional_blocked_countries' => array( 'US', 'ZZ', 'FR', 'XYZ' ), // ZZ and XYZ are invalid.
			'target_categories'            => 'SERVICE',
			'target_skus'                  => '',
			'mixed_cart_mode'              => 'block',
			'msg_product_notice'           => 'Test',
			'msg_cart_banner'              => 'Test',
			'msg_checkout_error'           => 'Test',
			'msg_minicart_notice'          => 'Test',
			'contact_link_url'             => '/contact/',
		);
		
		$sanitized = $settings_obj->sanitize_settings( $input );
		
		// Should only contain valid country codes.
		$this->assertContains( 'US', $sanitized['additional_blocked_countries'] );
		$this->assertContains( 'FR', $sanitized['additional_blocked_countries'] );
		$this->assertNotContains( 'ZZ', $sanitized['additional_blocked_countries'] );
		$this->assertNotContains( 'XYZ', $sanitized['additional_blocked_countries'] );
	}

	/**
	 * Test category validation and normalization.
	 */
	public function test_category_validation() {
		// Create test categories.
		$this->test_factory->create_service_category();
		$this->test_factory->create_epus_category();
		
		$settings_obj = new Settings();
		
		$input = array(
			'block_all_except_us'          => 'yes',
			'always_block_canada'          => 'yes',
			'additional_blocked_countries' => array(),
			'target_categories'            => 'SERVICE,epus,NONEXISTENT', // Mix of valid and invalid.
			'target_skus'                  => '',
			'mixed_cart_mode'              => 'block',
			'msg_product_notice'           => 'Test',
			'msg_cart_banner'              => 'Test',
			'msg_checkout_error'           => 'Test',
			'msg_minicart_notice'          => 'Test',
			'contact_link_url'             => '/contact/',
		);
		
		$sanitized = $settings_obj->sanitize_settings( $input );
		
		// Should contain normalized slugs for valid categories only.
		$categories = explode( ',', $sanitized['target_categories'] );
		$this->assertContains( 'service', $categories );
		$this->assertContains( 'epus', $categories );
		$this->assertNotContains( 'NONEXISTENT', $categories );
		$this->assertNotContains( 'nonexistent', $categories );
	}

	/**
	 * Test HTML sanitization in messages.
	 */
	public function test_message_html_sanitization() {
		$settings_obj = new Settings();
		
		$input = array(
			'block_all_except_us'          => 'yes',
			'always_block_canada'          => 'yes',
			'additional_blocked_countries' => array(),
			'target_categories'            => 'SERVICE',
			'target_skus'                  => '',
			'mixed_cart_mode'              => 'block',
			'msg_product_notice'           => 'Message with <script>alert("XSS")</script> and <a href="/test">link</a>',
			'msg_cart_banner'              => 'Banner with <strong>bold</strong> and <em>italic</em>',
			'msg_checkout_error'           => 'Error with <div>div</div> tags',
			'msg_minicart_notice'          => 'Notice',
			'contact_link_url'             => '/contact/',
		);
		
		$sanitized = $settings_obj->sanitize_settings( $input );
		
		// Script tags should be removed.
		$this->assertStringNotContainsString( '<script>', $sanitized['msg_product_notice'] );
		$this->assertStringContainsString( '<a href="/test">link</a>', $sanitized['msg_product_notice'] );
		
		// Strong and em should be preserved.
		$this->assertStringContainsString( '<strong>bold</strong>', $sanitized['msg_cart_banner'] );
		$this->assertStringContainsString( '<em>italic</em>', $sanitized['msg_cart_banner'] );
		
		// Div tags should be removed.
		$this->assertStringNotContainsString( '<div>', $sanitized['msg_checkout_error'] );
	}

	/**
	 * Test empty message fields restore defaults.
	 */
	public function test_empty_message_restores_default() {
		$settings_obj = new Settings();
		
		$input = array(
			'block_all_except_us'          => 'yes',
			'always_block_canada'          => 'yes',
			'additional_blocked_countries' => array(),
			'target_categories'            => 'SERVICE',
			'target_skus'                  => '',
			'mixed_cart_mode'              => 'block',
			'msg_product_notice'           => '', // Empty.
			'msg_cart_banner'              => 'Valid message',
			'msg_checkout_error'           => 'Valid error',
			'msg_minicart_notice'          => 'Valid notice',
			'contact_link_url'             => '/contact/',
		);
		
		$sanitized = $settings_obj->sanitize_settings( $input );
		
		// Empty field should be replaced with default.
		$defaults = Settings::get_defaults();
		$this->assertEquals( $defaults['msg_product_notice'], $sanitized['msg_product_notice'] );
		
		// Non-empty fields should be preserved.
		$this->assertEquals( 'Valid message', $sanitized['msg_cart_banner'] );
	}

	/**
	 * Test contact URL validation.
	 */
	public function test_contact_url_validation() {
		$settings_obj = new Settings();
		
		// Test valid relative URL.
		$input = $this->get_base_settings_input();
		$input['contact_link_url'] = '/help-center/';
		$sanitized = $settings_obj->sanitize_settings( $input );
		$this->assertEquals( '/help-center/', $sanitized['contact_link_url'] );
		
		// Test valid absolute URL.
		$input['contact_link_url'] = 'https://example.com/contact';
		$sanitized = $settings_obj->sanitize_settings( $input );
		$this->assertEquals( 'https://example.com/contact', $sanitized['contact_link_url'] );
		
		// Test valid mailto.
		$input['contact_link_url'] = 'mailto:support@example.com';
		$sanitized = $settings_obj->sanitize_settings( $input );
		$this->assertEquals( 'mailto:support@example.com', $sanitized['contact_link_url'] );
		
		// Test invalid URL (no leading slash or protocol).
		$input['contact_link_url'] = 'contact';
		$sanitized = $settings_obj->sanitize_settings( $input );
		$this->assertEquals( '/contact/', $sanitized['contact_link_url'] ); // Should restore default.
	}

	/**
	 * Test mixed cart mode validation.
	 */
	public function test_mixed_cart_mode_validation() {
		$settings_obj = new Settings();
		
		$input = $this->get_base_settings_input();
		
		// Test valid "block" mode.
		$input['mixed_cart_mode'] = 'block';
		$sanitized = $settings_obj->sanitize_settings( $input );
		$this->assertEquals( 'block', $sanitized['mixed_cart_mode'] );
		
		// Test valid "force_remove" mode.
		$input['mixed_cart_mode'] = 'force_remove';
		$sanitized = $settings_obj->sanitize_settings( $input );
		$this->assertEquals( 'force_remove', $sanitized['mixed_cart_mode'] );
		
		// Test invalid mode defaults to "block".
		$input['mixed_cart_mode'] = 'invalid_mode';
		$sanitized = $settings_obj->sanitize_settings( $input );
		$this->assertEquals( 'block', $sanitized['mixed_cart_mode'] );
	}

	/**
	 * Helper: Get base settings input array.
	 *
	 * @return array
	 */
	private function get_base_settings_input() {
		return array(
			'block_all_except_us'          => 'yes',
			'always_block_canada'          => 'yes',
			'additional_blocked_countries' => array(),
			'target_categories'            => 'SERVICE',
			'target_skus'                  => '',
			'mixed_cart_mode'              => 'block',
			'msg_product_notice'           => 'Test',
			'msg_cart_banner'              => 'Test',
			'msg_checkout_error'           => 'Test',
			'msg_minicart_notice'          => 'Test',
			'contact_link_url'             => '/contact/',
		);
	}
}