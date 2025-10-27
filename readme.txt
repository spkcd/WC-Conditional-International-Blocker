=== WC Conditional International Blocker ===
Contributors: yourusername
Tags: woocommerce, shipping, restrictions, international, checkout
Requires at least: 5.8
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Block checkout for restricted products when customer's country is not US or is Canada. Fully HPOS-compatible.

== Description ==

**WC Conditional International Blocker** prevents customers from completing checkout when their cart contains restricted items and they are shipping to blocked countries.

= Key Features =

* **Smart Country Detection**: Uses shipping address (preferred), billing address (for virtual items), or geolocation as fallback
* **Flexible Product Targeting**: Restrict by product category slug or SKU
* **Configurable Blocking Rules**: 
  - Block all countries except US (default: ON)
  - Always block Canada (default: ON)
  - Additional blocked countries list
* **Clear User Feedback**: Contextual notices on Product, Cart, Checkout, and Mini-cart pages
* **Mixed Cart Handling**: Choose to block entire order or force removal of restricted items
* **Customizable Messages**: Edit all user-facing notices from admin panel
* **Performance Optimized**: Cached checks, minimal database queries
* **HPOS Compatible**: Full support for WooCommerce High-Performance Order Storage

= Default Behavior =

Out of the box, the plugin will:
1. Block all countries except United States
2. Always block Canada (even if trying to enable it)
3. Restrict products in categories with slug `service` or `epus`
4. Show warning notices to affected customers

= Use Cases =

* Service products that require US-based fulfillment
* Digital products with licensing restrictions
* Physical items with export compliance requirements
* Mixed catalogs with some international items and some US-only

= Developer Friendly =

Dozens of filters and actions allow you to:
* Override country detection logic
* Modify blocked countries dynamically
* Add custom product restriction rules
* Customize notice messages per context
* Hook into restriction events for logging

See the [GitHub repository](https://github.com/yourusername/wc-conditional-intl-blocker) for documentation.

== Installation ==

= Minimum Requirements =

* WordPress 5.8 or greater
* WooCommerce 8.0 or greater
* PHP version 7.4 or greater

= Automatic Installation =

1. Go to Plugins > Add New
2. Search for "WC Conditional International Blocker"
3. Click "Install Now" and then "Activate"
4. Go to WooCommerce > Settings > Conditional Blocker to configure

= Manual Installation =

1. Download the plugin ZIP file
2. Go to Plugins > Add New > Upload Plugin
3. Choose the ZIP file and click "Install Now"
4. Click "Activate Plugin"

= Configuration =

1. Navigate to **WooCommerce > Settings > Conditional Blocker**
2. Configure country blocking rules (defaults are usually sufficient)
3. Set target categories (default: `service,epus`)
4. Optionally add target SKUs (comma-separated)
5. Customize user messages if desired
6. Save changes

== Frequently Asked Questions ==

= Does this work with WooCommerce Subscriptions? =

Yes! The plugin applies the same validation rules to subscription products and renewal orders.

= What happens if a customer uses a VPN? =

The plugin prioritizes the shipping/billing address entered at checkout over IP-based geolocation, so VPNs won't allow bypassing restrictions.

= Can I allow Canada but block other countries? =

By default, Canada is always blocked for restricted items. You can use the `wc_cib_blocked_countries` filter to customize this behavior programmatically.

= Does this affect unrestricted products? =

No! If a customer's cart contains only unrestricted products, they can checkout from any country without issues.

= Is this compatible with custom checkout plugins? =

The plugin uses standard WooCommerce hooks. Most checkout plugins should work, but we recommend testing with your specific setup.

= Does this support WooCommerce Blocks? =

Yes! The plugin is compatible with the WooCommerce Cart and Checkout blocks.

= How do I restrict specific products? =

You have two options:
1. Assign products to a restricted category (e.g., "service" or "epus")
2. Add the product's SKU to the "Target SKUs" field in settings

= Can I see why an order was blocked? =

Enable "Debug Mode" in settings to log country detection and restriction checks to your error log.

== Screenshots ==

1. Admin settings page with country and product configuration
2. Product page showing restriction notice for blocked countries
3. Cart page banner explaining shipping restrictions
4. Checkout blocked with clear error message
5. Mini-cart warning badge for restricted items

== Changelog ==

= 1.0.0 - 2025-01-XX =
* Initial release
* Country-based checkout blocking
* Category and SKU-based product targeting
* Configurable admin settings
* HPOS compatibility
* Translation ready

== Upgrade Notice ==

= 1.0.0 =
Initial release. Please configure settings after activation.

== Developer Documentation ==

= Filters =

**Override country detection:**
```php
add_filter( 'wc_cib_detected_country', function( $country, $method ) {
    // Your logic here
    return $country;
}, 10, 2 );
```

**Modify blocked countries:**
```php
add_filter( 'wc_cib_blocked_countries', function( $countries ) {
    $countries[] = 'GB'; // Add United Kingdom
    return $countries;
} );
```

**Override product restriction:**
```php
add_filter( 'wc_cib_is_product_restricted', function( $is_restricted, $product_id ) {
    if ( 123 === $product_id ) {
        return false; // Allow product ID 123
    }
    return $is_restricted;
}, 10, 2 );
```

= Actions =

**Log restriction events:**
```php
add_action( 'wc_cib_restriction_triggered', function( $country, $cart_items, $context ) {
    error_log( "Restriction triggered for {$country}" );
}, 10, 3 );
```

See full documentation at: https://github.com/yourusername/wc-conditional-intl-blocker

== Privacy Policy ==

This plugin does not collect, store, or transmit any personal data. Country detection uses:
* Customer-entered addresses (stored by WooCommerce)
* IP-based geolocation (via WooCommerce's built-in geolocation)

No data is sent to external services.

== Support ==

For support requests, please use the [WordPress.org support forum](https://wordpress.org/support/plugin/wc-conditional-intl-blocker/).

For bug reports and feature requests, visit our [GitHub repository](https://github.com/yourusername/wc-conditional-intl-blocker/issues).