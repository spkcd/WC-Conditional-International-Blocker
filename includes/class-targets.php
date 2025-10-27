<?php
/**
 * Targets Class - Product Targeting Resolution
 *
 * Handles product restriction checks based on categories and SKUs.
 *
 * @package WCIntlBlocker
 * @since 1.0.0
 */

namespace WCIntlBlocker;

defined( 'ABSPATH' ) || exit;

/**
 * Targets class.
 *
 * @since 1.0.0
 */
class Targets {

	/**
	 * Cache duration for term ID resolution (6 hours).
	 *
	 * @since 1.0.0
	 * @var int
	 */
	const TERM_CACHE_DURATION = 6 * HOUR_IN_SECONDS;

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		// Clear product restriction cache when product is updated.
		add_action( 'woocommerce_update_product', array( $this, 'clear_product_cache' ) );
		add_action( 'woocommerce_new_product', array( $this, 'clear_product_cache' ) );
		
		// Clear term resolution cache when categories are updated.
		add_action( 'created_product_cat', array( $this, 'clear_term_resolution_cache' ) );
		add_action( 'edited_product_cat', array( $this, 'clear_term_resolution_cache' ) );
		add_action( 'delete_product_cat', array( $this, 'clear_term_resolution_cache' ) );
	}

	/**
	 * Resolve category slugs/names to term IDs.
	 *
	 * Accepts an array of category slugs or names and resolves them to term IDs
	 * in the product_cat taxonomy. Results are cached for 6 hours to reduce queries.
	 *
	 * @since 1.0.0
	 * @param array $input Array of category slugs or names.
	 * @return array Array of resolved term IDs.
	 */
	public function resolve_target_category_term_ids( $input ) {
		if ( empty( $input ) || ! is_array( $input ) ) {
			return array();
		}

		// Normalize input: trim whitespace and convert to lowercase for consistent caching.
		$normalized_input = array_map( 'trim', $input );
		$normalized_input = array_filter( $normalized_input ); // Remove empty values.
		$normalized_input = array_unique( $normalized_input ); // Remove duplicates.

		if ( empty( $normalized_input ) ) {
			return array();
		}

		// Create cache key from MD5 hash of serialized input.
		$cache_key = 'wc_cib_term_ids_' . md5( serialize( $normalized_input ) );

		// Check transient cache.
		$cached_term_ids = get_transient( $cache_key );
		if ( false !== $cached_term_ids && is_array( $cached_term_ids ) ) {
			$this->maybe_log( sprintf( 'Term IDs resolved from cache for key: %s', $cache_key ) );
			return $cached_term_ids;
		}

		// Resolve term IDs.
		$term_ids = array();

		foreach ( $normalized_input as $value ) {
			// Try to get term by slug first.
			$term = get_term_by( 'slug', $value, 'product_cat' );

			// If not found by slug, try by name.
			if ( ! $term || is_wp_error( $term ) ) {
				$term = get_term_by( 'name', $value, 'product_cat' );
			}

			// If term is found and valid, add its ID.
			if ( $term && ! is_wp_error( $term ) && isset( $term->term_id ) ) {
				$term_ids[] = (int) $term->term_id;
				$this->maybe_log( sprintf( 'Resolved "%s" to term ID: %d', $value, $term->term_id ) );
			} else {
				$this->maybe_log( sprintf( 'Could not resolve "%s" to a term ID', $value ) );
			}
		}

		// Remove duplicate IDs.
		$term_ids = array_unique( $term_ids );

		// Cache for 6 hours.
		set_transient( $cache_key, $term_ids, self::TERM_CACHE_DURATION );

		$this->maybe_log( sprintf( 'Resolved %d term IDs and cached for 6 hours', count( $term_ids ) ) );

		return $term_ids;
	}

	/**
	 * Check if a product matches the targeting criteria.
	 *
	 * Returns true if the product or its parent (for variations):
	 * - Is in any targeted product_cat term, OR
	 * - Has SKU in targeted list (case-insensitive)
	 *
	 * Variations inherit parent categories.
	 *
	 * @since 1.0.0
	 * @param int|\WC_Product $product Product ID or object.
	 * @return bool True if product matches targeting criteria.
	 */
	public function product_matches_targets( $product ) {
		$product = wc_get_product( $product );
		if ( ! $product ) {
			return false;
		}

		// Check 1: Category match.
		if ( $this->product_matches_target_categories( $product ) ) {
			$this->maybe_log( sprintf( 'Product %d matches by category', $product->get_id() ) );
			return true;
		}

		// Check 2: SKU match (case-insensitive).
		if ( $this->product_matches_target_skus( $product ) ) {
			$this->maybe_log( sprintf( 'Product %d matches by SKU', $product->get_id() ) );
			return true;
		}

		return false;
	}

	/**
	 * Check if product matches targeted categories.
	 *
	 * For variations, inherits parent categories.
	 *
	 * @since 1.0.0
	 * @param \WC_Product $product Product object.
	 * @return bool True if product is in target category.
	 */
	private function product_matches_target_categories( $product ) {
		// Get targeted category slugs/names from settings.
		$target_categories_csv = Settings::get( 'target_categories', 'service,epus' );
		$target_categories     = wc_cib_parse_csv( $target_categories_csv );

		if ( empty( $target_categories ) ) {
			return false;
		}

		// Resolve target categories to term IDs.
		$target_term_ids = $this->resolve_target_category_term_ids( $target_categories );

		if ( empty( $target_term_ids ) ) {
			return false;
		}

		// Get product's category IDs.
		$product_category_ids = $this->get_product_category_ids( $product );

		// Check for intersection.
		$matches = array_intersect( $target_term_ids, $product_category_ids );

		return ! empty( $matches );
	}

	/**
	 * Check if product SKU matches targeted SKUs (case-insensitive).
	 *
	 * For variations, also checks parent SKU.
	 *
	 * @since 1.0.0
	 * @param \WC_Product $product Product object.
	 * @return bool True if SKU matches target.
	 */
	private function product_matches_target_skus( $product ) {
		// Get targeted SKUs from settings.
		$target_skus_csv = Settings::get( 'target_skus', '' );
		$target_skus     = wc_cib_parse_csv( $target_skus_csv );

		if ( empty( $target_skus ) ) {
			return false;
		}

		// Convert target SKUs to lowercase for case-insensitive comparison.
		$target_skus_lower = array_map( 'strtolower', $target_skus );

		// Get product SKU.
		$product_sku = $product->get_sku();
		if ( ! empty( $product_sku ) ) {
			if ( in_array( strtolower( $product_sku ), $target_skus_lower, true ) ) {
				return true;
			}
		}

		// For variations, also check parent SKU.
		if ( $product->is_type( 'variation' ) ) {
			$parent_id = $product->get_parent_id();
			if ( $parent_id ) {
				$parent = wc_get_product( $parent_id );
				if ( $parent ) {
					$parent_sku = $parent->get_sku();
					if ( ! empty( $parent_sku ) && in_array( strtolower( $parent_sku ), $target_skus_lower, true ) ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * Get all category IDs for a product.
	 *
	 * For variations, returns parent product's category IDs.
	 *
	 * @since 1.0.0
	 * @param \WC_Product $product Product object.
	 * @return array Array of category IDs.
	 */
	private function get_product_category_ids( $product ) {
		// For variations, get parent product's categories.
		if ( $product->is_type( 'variation' ) ) {
			$parent_id = $product->get_parent_id();
			if ( $parent_id ) {
				$parent = wc_get_product( $parent_id );
				if ( $parent ) {
					$product = $parent;
				}
			}
		}

		return $product->get_category_ids();
	}

	/**
	 * Get product badge HTML for displaying restriction notice.
	 *
	 * Utility for use on product templates to display a "Service—US Only" badge
	 * when the product matches targeting criteria. Behind a theme hook toggle.
	 *
	 * @since 1.0.0
	 * @param int|\WC_Product $product Product ID or object.
	 * @return string HTML badge markup or empty string.
	 */
	public function get_product_badge( $product = null ) {
		// If no product provided, try to get current product.
		if ( null === $product ) {
			global $product;
		}

		$product = wc_get_product( $product );
		if ( ! $product ) {
			return '';
		}

		// Check if badge display is enabled.
		$show_badge = Settings::get( 'show_product_badge', 'no' );
		if ( 'yes' !== $show_badge ) {
			return '';
		}

		// Check if product matches targeting criteria.
		if ( ! $this->product_matches_targets( $product ) ) {
			return '';
		}

		// Get badge text from settings.
		$badge_text = Settings::get( 'badge_text', __( 'Service—US Only', 'wc-conditional-intl-blocker' ) );

		/**
		 * Filters the product badge HTML.
		 *
		 * @since 1.0.0
		 * @param string      $html    Badge HTML markup.
		 * @param int         $product_id Product ID.
		 * @param string      $badge_text Badge text.
		 */
		$html = apply_filters(
			'wc_cib_product_badge_html',
			sprintf(
				'<span class="wc-cib-product-badge">%s</span>',
				esc_html( $badge_text )
			),
			$product->get_id(),
			$badge_text
		);

		return $html;
	}

	/**
	 * Legacy method - Check if a product is restricted based on category or SKU.
	 *
	 * @since 1.0.0
	 * @param int|\WC_Product $product Product ID or object.
	 * @return bool True if product is restricted.
	 */
	public function is_product_restricted( $product ) {
		return $this->product_matches_targets( $product );
	}

	/**
	 * Clear product restriction cache.
	 *
	 * @since 1.0.0
	 * @param int $product_id Product ID.
	 * @return void
	 */
	public function clear_product_cache( $product_id ) {
		delete_transient( 'wc_cib_restricted_product_' . $product_id );
		$this->maybe_log( sprintf( 'Product %d cache cleared', $product_id ) );
	}

	/**
	 * Clear all product restriction caches.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function clear_all_product_caches() {
		global $wpdb;

		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			WHERE option_name LIKE '_transient_wc_cib_restricted_product_%'
			OR option_name LIKE '_transient_timeout_wc_cib_restricted_product_%'"
		);

		$this->maybe_log( 'All product caches cleared' );
	}

	/**
	 * Clear term resolution cache.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function clear_term_resolution_cache() {
		global $wpdb;

		$wpdb->query(
			"DELETE FROM {$wpdb->options}
			WHERE option_name LIKE '_transient_wc_cib_term_ids_%'
			OR option_name LIKE '_transient_timeout_wc_cib_term_ids_%'"
		);

		$this->maybe_log( 'Term resolution cache cleared' );
	}

	/**
	 * Log debug message if debug mode is enabled.
	 *
	 * @since 1.0.0
	 * @param string $message Message to log.
	 * @return void
	 */
	private function maybe_log( $message ) {
		if ( 'yes' === Settings::get( 'enable_debug_mode', 'no' ) && function_exists( 'wc_get_logger' ) ) {
			$logger = wc_get_logger();
			$logger->debug( '[WC CIB Targets] ' . $message, array( 'source' => 'wc-conditional-intl-blocker' ) );
		}
	}
}