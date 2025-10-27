<?php
/**
 * Tests for Product Targeting (Categories and SKUs)
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

/**
 * Product targeting test case.
 */
class Test_Product_Targeting extends WC_Intl_Blocker_Test_Case {

	/**
	 * Test product in SERVICE category is matched.
	 */
	public function test_service_category_product_matched() {
		$product = $this->test_factory->create_service_product();
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertTrue( $result );
	}

	/**
	 * Test product in EPUS category is matched.
	 */
	public function test_epus_category_product_matched() {
		$product = $this->test_factory->create_epus_product();
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertTrue( $result );
	}

	/**
	 * Test normal product is not matched.
	 */
	public function test_normal_product_not_matched() {
		$product = $this->test_factory->create_normal_product();
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertFalse( $result );
	}

	/**
	 * Test product with matching SKU is matched.
	 */
	public function test_product_with_matching_sku() {
		// Add SKU to target list.
		$this->set_setting( 'target_skus', 'TEST-SKU-001,TEST-SKU-002' );
		
		// Create product with matching SKU.
		$product = $this->test_factory->create_product_with_sku( 'TEST-SKU-001' );
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertTrue( $result );
	}

	/**
	 * Test SKU matching is case-insensitive.
	 */
	public function test_sku_matching_case_insensitive() {
		// Add uppercase SKU to target list.
		$this->set_setting( 'target_skus', 'TEST-SKU-UPPER' );
		
		// Create product with lowercase SKU.
		$product = $this->test_factory->create_product_with_sku( 'test-sku-upper' );
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertTrue( $result );
	}

	/**
	 * Test product variation inherits parent category.
	 */
	public function test_variation_inherits_parent_category() {
		$variable_data = $this->test_factory->create_service_variable_product();
		$variation     = $variable_data['variations'][0];
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $variation );
		
		// Variation should be matched because parent is in SERVICE category.
		$this->assertTrue( $result );
	}

	/**
	 * Test cart has restricted products.
	 */
	public function test_cart_has_restricted_products() {
		// Create and add service product.
		$product = $this->test_factory->create_service_product();
		$this->add_product_to_cart( $product->get_id() );
		
		$this->assertCartHasRestrictedProducts( true );
	}

	/**
	 * Test cart without restricted products.
	 */
	public function test_cart_without_restricted_products() {
		// Create and add normal product.
		$product = $this->test_factory->create_normal_product();
		$this->add_product_to_cart( $product->get_id() );
		
		$this->assertCartHasRestrictedProducts( false );
	}

	/**
	 * Test mixed cart has restricted products.
	 */
	public function test_mixed_cart_has_restricted_products() {
		// Create and add service product.
		$service_product = $this->test_factory->create_service_product();
		$this->add_product_to_cart( $service_product->get_id() );
		
		// Create and add normal product.
		$normal_product = $this->test_factory->create_normal_product();
		$this->add_product_to_cart( $normal_product->get_id() );
		
		// Cart should have restricted products.
		$this->assertCartHasRestrictedProducts( true );
	}

	/**
	 * Test category resolution by name.
	 */
	public function test_category_resolution_by_name() {
		// Create SERVICE category.
		$this->test_factory->create_service_category();
		
		// Set target categories using uppercase name.
		$this->set_setting( 'target_categories', 'SERVICE' );
		
		// Create product in service category.
		$product = $this->test_factory->create_service_product();
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertTrue( $result );
	}

	/**
	 * Test category resolution by slug.
	 */
	public function test_category_resolution_by_slug() {
		// Create SERVICE category.
		$this->test_factory->create_service_category();
		
		// Set target categories using lowercase slug.
		$this->set_setting( 'target_categories', 'service' );
		
		// Create product in service category.
		$product = $this->test_factory->create_service_product();
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertTrue( $result );
	}

	/**
	 * Test empty target categories doesn't match anything.
	 */
	public function test_empty_target_categories() {
		// Clear target categories and SKUs.
		$this->set_setting( 'target_categories', '' );
		$this->set_setting( 'target_skus', '' );
		
		// Create product.
		$product = $this->test_factory->create_service_product();
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $product );
		
		$this->assertFalse( $result );
	}

	/**
	 * Test variation with matching SKU is matched.
	 */
	public function test_variation_with_matching_sku() {
		// Add SKU to target list.
		$this->set_setting( 'target_skus', 'VAR-SKU-001' );
		
		// Create variable product with normal category.
		$normal_cat = $this->test_factory->create_default_category();
		$parent     = $this->test_factory->create_variable_product(
			array(
				'name'         => 'Normal Variable',
				'category_ids' => array( $normal_cat ),
			)
		);
		
		// Create variation with target SKU.
		$variation = $this->test_factory->create_product_variation(
			$parent->get_id(),
			array( 'sku' => 'VAR-SKU-001' )
		);
		
		$targets = Plugin::instance()->targets;
		$result  = $targets->product_matches_targets( $variation );
		
		// Should match by SKU even though category is not targeted.
		$this->assertTrue( $result );
	}
}