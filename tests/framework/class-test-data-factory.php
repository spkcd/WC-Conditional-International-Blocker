<?php
/**
 * Test Data Factory
 *
 * Creates test products, categories, and other data for tests.
 *
 * @package WCIntlBlocker\Tests
 */

namespace WCIntlBlocker\Tests;

/**
 * Test data factory class.
 */
class Test_Data_Factory {

	/**
	 * Created term IDs for cleanup.
	 *
	 * @var array
	 */
	private $created_terms = array();

	/**
	 * Created product IDs for cleanup.
	 *
	 * @var array
	 */
	private $created_products = array();

	/**
	 * Create SERVICE product category.
	 *
	 * @return int Term ID.
	 */
	public function create_service_category() {
		$term = wp_insert_term( 'SERVICE', 'product_cat', array( 'slug' => 'service' ) );
		
		if ( is_wp_error( $term ) ) {
			// Category might already exist.
			$existing = get_term_by( 'slug', 'service', 'product_cat' );
			return $existing ? $existing->term_id : 0;
		}
		
		$this->created_terms[] = $term['term_id'];
		return $term['term_id'];
	}

	/**
	 * Create EPUS product category.
	 *
	 * @return int Term ID.
	 */
	public function create_epus_category() {
		$term = wp_insert_term( 'EPUS', 'product_cat', array( 'slug' => 'epus' ) );
		
		if ( is_wp_error( $term ) ) {
			// Category might already exist.
			$existing = get_term_by( 'slug', 'epus', 'product_cat' );
			return $existing ? $existing->term_id : 0;
		}
		
		$this->created_terms[] = $term['term_id'];
		return $term['term_id'];
	}

	/**
	 * Create DEFAULT product category.
	 *
	 * @return int Term ID.
	 */
	public function create_default_category() {
		$term = wp_insert_term( 'DEFAULT', 'product_cat', array( 'slug' => 'default' ) );
		
		if ( is_wp_error( $term ) ) {
			// Category might already exist.
			$existing = get_term_by( 'slug', 'default', 'product_cat' );
			return $existing ? $existing->term_id : 0;
		}
		
		$this->created_terms[] = $term['term_id'];
		return $term['term_id'];
	}

	/**
	 * Create a simple product in SERVICE category.
	 *
	 * @param array $args Optional product arguments.
	 * @return \WC_Product_Simple Product object.
	 */
	public function create_service_product( $args = array() ) {
		$cat_id = $this->create_service_category();
		
		$defaults = array(
			'name'              => 'Test Service Product',
			'regular_price'     => '99.99',
			'category_ids'      => array( $cat_id ),
			'virtual'           => true,
			'downloadable'      => false,
		);
		
		$args = wp_parse_args( $args, $defaults );
		
		return $this->create_simple_product( $args );
	}

	/**
	 * Create a simple product in EPUS category.
	 *
	 * @param array $args Optional product arguments.
	 * @return \WC_Product_Simple Product object.
	 */
	public function create_epus_product( $args = array() ) {
		$cat_id = $this->create_epus_category();
		
		$defaults = array(
			'name'              => 'Test EPUS Product',
			'regular_price'     => '79.99',
			'category_ids'      => array( $cat_id ),
		);
		
		$args = wp_parse_args( $args, $defaults );
		
		return $this->create_simple_product( $args );
	}

	/**
	 * Create a normal (unrestricted) product.
	 *
	 * @param array $args Optional product arguments.
	 * @return \WC_Product_Simple Product object.
	 */
	public function create_normal_product( $args = array() ) {
		$cat_id = $this->create_default_category();
		
		$defaults = array(
			'name'              => 'Test Normal Product',
			'regular_price'     => '49.99',
			'category_ids'      => array( $cat_id ),
		);
		
		$args = wp_parse_args( $args, $defaults );
		
		return $this->create_simple_product( $args );
	}

	/**
	 * Create a product with specific SKU.
	 *
	 * @param string $sku  SKU code.
	 * @param array  $args Optional product arguments.
	 * @return \WC_Product_Simple Product object.
	 */
	public function create_product_with_sku( $sku, $args = array() ) {
		$args['sku'] = $sku;
		return $this->create_simple_product( $args );
	}

	/**
	 * Create a variable product with variations.
	 *
	 * @param array $args Product arguments.
	 * @return \WC_Product_Variable Variable product object.
	 */
	public function create_variable_product( $args = array() ) {
		$defaults = array(
			'name'          => 'Test Variable Product',
			'category_ids'  => array(),
			'attributes'    => array(),
		);
		
		$args = wp_parse_args( $args, $defaults );
		
		$product = new \WC_Product_Variable();
		$product->set_name( $args['name'] );
		$product->set_category_ids( $args['category_ids'] );
		
		// Add color attribute if not specified.
		if ( empty( $args['attributes'] ) ) {
			$attribute = new \WC_Product_Attribute();
			$attribute->set_name( 'color' );
			$attribute->set_options( array( 'Red', 'Blue' ) );
			$attribute->set_visible( true );
			$attribute->set_variation( true );
			$product->set_attributes( array( $attribute ) );
		} else {
			$product->set_attributes( $args['attributes'] );
		}
		
		$product_id = $product->save();
		$this->created_products[] = $product_id;
		
		return $product;
	}

	/**
	 * Create a product variation.
	 *
	 * @param int   $parent_id Parent product ID.
	 * @param array $args      Variation arguments.
	 * @return \WC_Product_Variation Variation object.
	 */
	public function create_product_variation( $parent_id, $args = array() ) {
		$defaults = array(
			'regular_price' => '59.99',
			'sku'           => '',
			'attributes'    => array( 'color' => 'Red' ),
		);
		
		$args = wp_parse_args( $args, $defaults );
		
		$variation = new \WC_Product_Variation();
		$variation->set_parent_id( $parent_id );
		$variation->set_regular_price( $args['regular_price'] );
		$variation->set_attributes( $args['attributes'] );
		
		if ( ! empty( $args['sku'] ) ) {
			$variation->set_sku( $args['sku'] );
		}
		
		$variation_id = $variation->save();
		$this->created_products[] = $variation_id;
		
		return $variation;
	}

	/**
	 * Create a service variable product with variations that inherit SERVICE category.
	 *
	 * @return array Array with 'parent' and 'variations' keys.
	 */
	public function create_service_variable_product() {
		$cat_id = $this->create_service_category();
		
		$parent = $this->create_variable_product(
			array(
				'name'         => 'Service Variable Product',
				'category_ids' => array( $cat_id ),
			)
		);
		
		$variations = array(
			$this->create_product_variation(
				$parent->get_id(),
				array(
					'attributes'    => array( 'color' => 'Red' ),
					'regular_price' => '99.99',
				)
			),
			$this->create_product_variation(
				$parent->get_id(),
				array(
					'attributes'    => array( 'color' => 'Blue' ),
					'regular_price' => '109.99',
				)
			),
		);
		
		return array(
			'parent'     => $parent,
			'variations' => $variations,
		);
	}

	/**
	 * Create a simple product.
	 *
	 * @param array $args Product arguments.
	 * @return \WC_Product_Simple Product object.
	 */
	private function create_simple_product( $args = array() ) {
		$defaults = array(
			'name'              => 'Test Product',
			'regular_price'     => '29.99',
			'sku'               => '',
			'category_ids'      => array(),
			'virtual'           => false,
			'downloadable'      => false,
		);
		
		$args = wp_parse_args( $args, $defaults );
		
		$product = new \WC_Product_Simple();
		$product->set_name( $args['name'] );
		$product->set_regular_price( $args['regular_price'] );
		$product->set_category_ids( $args['category_ids'] );
		$product->set_virtual( $args['virtual'] );
		$product->set_downloadable( $args['downloadable'] );
		
		if ( ! empty( $args['sku'] ) ) {
			$product->set_sku( $args['sku'] );
		}
		
		$product_id = $product->save();
		$this->created_products[] = $product_id;
		
		return $product;
	}

	/**
	 * Clean up created test data.
	 */
	public function cleanup() {
		// Delete products.
		foreach ( $this->created_products as $product_id ) {
			wp_delete_post( $product_id, true );
		}
		
		// Delete terms.
		foreach ( $this->created_terms as $term_id ) {
			wp_delete_term( $term_id, 'product_cat' );
		}
		
		$this->created_products = array();
		$this->created_terms    = array();
	}
}