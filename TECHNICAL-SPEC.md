# WC Conditional International Blocker - Technical Specification

**Plugin Name:** WC Conditional International Blocker  
**Slug:** `wc-conditional-intl-blocker`  
**Version:** 1.0.0  
**Requires WooCommerce:** 8.0+  
**Requires PHP:** 7.4+  
**License:** GPL v3

---

## 1. Executive Summary

This plugin blocks checkout and payment for customers from restricted countries when their cart contains specific "restricted items". Restricted items are identified by:
- Product categories (default: SERVICE, EPUS)
- Product SKUs (configurable CSV list)

Default behavior blocks all countries except US, and always blocks Canada even if the user tries to manipulate settings.

---

## 2. Features List

### 2.1 Core Features
- ✅ **Conditional Checkout Blocking**: Prevent order completion when cart contains restricted items AND customer is from a blocked country
- ✅ **Multi-Criteria Product Detection**: Identify restricted products by category slug or SKU
- ✅ **Intelligent Country Detection**: Use shipping country (preferred), billing country (for virtual/service), or geolocation (fallback)
- ✅ **Real-Time Validation**: Check restrictions on cart updates, checkout page load, and order placement
- ✅ **Clear User Feedback**: Display contextual notices on Product page, Cart, Checkout, and Mini-cart
- ✅ **Mixed Cart Handling**: Two modes - block entire order (default) or force item removal

### 2.2 Admin Features
- ✅ **Dedicated Settings Page**: WooCommerce → Settings → Conditional Blocker
- ✅ **Country Control Toggles**: 
  - Block all except US (default: ON)
  - Always block Canada (default: ON)
  - Additional blocked countries (multi-select)
- ✅ **Product Targeting Configuration**:
  - Target category slugs (default: service, epus)
  - Target SKUs (CSV input)
- ✅ **Customizable Messages**: Edit all user-facing notices
- ✅ **Mixed Cart Behavior**: Choose between blocking or forcing removal
- ✅ **Settings Import/Export**: JSON-based configuration backup
- ✅ **Debug Mode**: Log country detection and restriction checks

### 2.3 Technical Features
- ✅ **HPOS Compatible**: Full support for High-Performance Order Storage
- ✅ **Performance Optimized**: Cached country lookups, minimal DB queries
- ✅ **Translation Ready**: All strings wrapped in `__()`, `.pot` file included
- ✅ **PHPCS Clean**: WordPress Coding Standards compliant
- ✅ **Hook-Based Architecture**: Extensible via filters and actions
- ✅ **No External Dependencies**: Pure PHP/WooCommerce implementation
- ✅ **Multisite Compatible**: Network activatable with per-site settings

---

## 3. Data Model

### 3.1 Options Structure

Single option key: `wc_cib_settings` (serialized array)

```php
[
    // Country Blocking
    'block_all_except_us' => true,           // bool, default: true
    'always_block_canada' => true,           // bool, default: true
    'additional_blocked_countries' => [],    // array of ISO2 codes, default: empty
    
    // Product Targeting
    'target_categories' => 'service,epus',   // string (CSV), default: 'service,epus'
    'target_skus' => '',                     // string (CSV), default: empty
    
    // Mixed Cart Behavior
    'mixed_cart_mode' => 'block',            // string: 'block' or 'force_remove', default: 'block'
    
    // User Messages
    'msg_product_notice' => 'This item has shipping restrictions. U.S. customers only (excluding Canada).',
    'msg_cart_banner' => 'Your cart contains items that cannot ship to your location. Please update your shipping country or remove restricted items.',
    'msg_checkout_error' => 'We cannot complete your order. Some items in your cart are restricted for your shipping destination.',
    'msg_minicart_notice' => 'Cart contains restricted items',
    
    // Advanced
    'enable_debug_mode' => false,            // bool, default: false
    'country_detection_priority' => 'shipping,billing,geo', // string, default priority order
    'cache_country_detection' => true,       // bool, default: true
]
```

### 3.2 Transient Caches

```php
// User-specific country detection cache (60 minutes)
'wc_cib_country_' . get_current_user_id() => 'US'

// Product restriction cache (24 hours)
'wc_cib_restricted_product_' . $product_id => true|false
```

### 3.3 Admin Capabilities

Required capability: `manage_woocommerce`

---

## 4. Primary Hooks & Filters

### 4.1 WooCommerce Hooks (Used)

```php
// Cart Validation
add_action( 'woocommerce_check_cart_items', 'wc_cib_validate_cart' );
add_action( 'woocommerce_after_checkout_validation', 'wc_cib_validate_checkout', 10, 2 );

// Checkout Blocking
add_filter( 'woocommerce_checkout_process', 'wc_cib_block_checkout_if_restricted' );

// User Notices
add_action( 'woocommerce_before_cart', 'wc_cib_show_cart_banner' );
add_action( 'woocommerce_before_checkout_form', 'wc_cib_show_checkout_banner', 5 );
add_action( 'woocommerce_single_product_summary', 'wc_cib_show_product_notice', 25 );
add_action( 'woocommerce_widget_shopping_cart_before_buttons', 'wc_cib_show_minicart_notice' );

// Country Detection
add_filter( 'woocommerce_checkout_update_order_review', 'wc_cib_clear_country_cache' );
add_action( 'woocommerce_calculated_shipping', 'wc_cib_clear_country_cache' );

// Admin
add_filter( 'woocommerce_get_settings_pages', 'wc_cib_add_settings_page' );

// Performance
add_action( 'woocommerce_cart_loaded_from_session', 'wc_cib_preload_cart_restrictions' );
```

### 4.2 Plugin-Specific Filters (Provided)

```php
// Allow developers to override country detection
apply_filters( 'wc_cib_detected_country', $country, $method );

// Modify blocked countries list
apply_filters( 'wc_cib_blocked_countries', $countries );

// Override restriction check for specific product
apply_filters( 'wc_cib_is_product_restricted', $is_restricted, $product_id );

// Modify cart validation result
apply_filters( 'wc_cib_cart_validation_result', $result, $cart_items, $country );

// Customize notice messages dynamically
apply_filters( 'wc_cib_notice_message', $message, $context, $product_id );

// Override mixed cart behavior
apply_filters( 'wc_cib_mixed_cart_behavior', $behavior, $cart );
```

### 4.3 Plugin-Specific Actions (Provided)

```php
// Fired when restriction is triggered
do_action( 'wc_cib_restriction_triggered', $country, $cart_items, $context );

// Fired when settings are saved
do_action( 'wc_cib_settings_saved', $old_settings, $new_settings );

// Fired when country is detected
do_action( 'wc_cib_country_detected', $country, $method, $user_id );
```

---

## 5. Cart Evaluation Algorithm

### 5.1 Flowchart

```
START
  ↓
┌─────────────────────────┐
│ Get Customer Country    │
│ (see §5.2)             │
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ Is Country Blocked?     │
│ (see §5.3)             │
└───────────┬─────────────┘
            ↓
       [NO] ├─→ ALLOW CHECKOUT
            ↓
          [YES]
            ↓
┌─────────────────────────┐
│ Get Cart Items          │
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ Check Each Item:        │
│ - Is in target category?│
│ - Is SKU in target list?│
└───────────┬─────────────┘
            ↓
┌─────────────────────────┐
│ Any Restricted Items?   │
└───────────┬─────────────┘
            ↓
       [NO] ├─→ ALLOW CHECKOUT
            ↓
          [YES]
            ↓
┌─────────────────────────┐
│ Mixed Cart Mode?        │
└───────────┬─────────────┘
            ↓
    'block' ├─→ BLOCK ENTIRE CHECKOUT
            ↓
  'force_remove'
            ↓
┌─────────────────────────┐
│ Show Remove Items UI    │
└───────────┬─────────────┘
            ↓
          [END]
```

### 5.2 Country Detection Algorithm

```php
/**
 * Priority: Shipping Country → Billing Country → Geolocation
 * Returns: ISO2 country code (e.g., 'US', 'CA', 'GB')
 */
function wc_cib_get_customer_country() {
    // Check cache first
    $user_id = get_current_user_id();
    if ( $user_id > 0 ) {
        $cached = get_transient( 'wc_cib_country_' . $user_id );
        if ( false !== $cached ) {
            return $cached;
        }
    }
    
    $country = null;
    $cart = WC()->cart;
    
    // Step 1: Check if cart has virtual/service items only
    $all_virtual = wc_cib_cart_is_all_virtual( $cart );
    
    // Step 2: Try shipping country (preferred for physical items)
    if ( ! $all_virtual && WC()->customer ) {
        $country = WC()->customer->get_shipping_country();
    }
    
    // Step 3: Fallback to billing country
    if ( empty( $country ) && WC()->customer ) {
        $country = WC()->customer->get_billing_country();
    }
    
    // Step 4: Fallback to geolocation
    if ( empty( $country ) ) {
        $location = WC_Geolocation::geolocate_ip();
        $country = isset( $location['country'] ) ? $location['country'] : '';
    }
    
    // Step 5: Final fallback to store base country
    if ( empty( $country ) ) {
        $country = WC()->countries->get_base_country();
    }
    
    // Cache for 60 minutes
    if ( $user_id > 0 && ! empty( $country ) ) {
        set_transient( 'wc_cib_country_' . $user_id, $country, HOUR_IN_SECONDS );
    }
    
    do_action( 'wc_cib_country_detected', $country, $method, $user_id );
    
    return apply_filters( 'wc_cib_detected_country', $country, $method );
}
```

### 5.3 Country Blocking Check

```php
/**
 * Check if a country is blocked based on settings
 * 
 * @param string $country ISO2 country code
 * @return bool True if country is blocked
 */
function wc_cib_is_country_blocked( $country ) {
    if ( empty( $country ) ) {
        return true; // Block if country cannot be determined
    }
    
    $settings = get_option( 'wc_cib_settings', [] );
    
    // Check 1: Always block Canada
    if ( $settings['always_block_canada'] && 'CA' === $country ) {
        return true;
    }
    
    // Check 2: Block all except US
    if ( $settings['block_all_except_us'] ) {
        return 'US' !== $country;
    }
    
    // Check 3: Additional blocked countries
    $additional = $settings['additional_blocked_countries'] ?? [];
    if ( in_array( $country, $additional, true ) ) {
        return true;
    }
    
    return false;
}
```

### 5.4 Product Restriction Check

```php
/**
 * Check if a product is restricted
 * 
 * @param int|WC_Product $product Product ID or object
 * @return bool True if product is restricted
 */
function wc_cib_is_product_restricted( $product ) {
    $product = wc_get_product( $product );
    if ( ! $product ) {
        return false;
    }
    
    $product_id = $product->get_id();
    
    // Check cache
    $cached = get_transient( 'wc_cib_restricted_product_' . $product_id );
    if ( false !== $cached ) {
        return (bool) $cached;
    }
    
    $is_restricted = false;
    $settings = get_option( 'wc_cib_settings', [] );
    
    // Check 1: Category match
    $target_cats = wc_cib_parse_csv( $settings['target_categories'] ?? 'service,epus' );
    $product_cats = wc_cib_get_product_category_slugs( $product );
    
    if ( ! empty( array_intersect( $target_cats, $product_cats ) ) ) {
        $is_restricted = true;
    }
    
    // Check 2: SKU match
    if ( ! $is_restricted ) {
        $target_skus = wc_cib_parse_csv( $settings['target_skus'] ?? '' );
        $product_sku = $product->get_sku();
        
        if ( ! empty( $product_sku ) && in_array( $product_sku, $target_skus, true ) ) {
            $is_restricted = true;
        }
    }
    
    // Cache for 24 hours
    set_transient( 'wc_cib_restricted_product_' . $product_id, $is_restricted, DAY_IN_SECONDS );
    
    return apply_filters( 'wc_cib_is_product_restricted', $is_restricted, $product_id );
}
```

### 5.5 Cart Validation

```php
/**
 * Validate entire cart against restrictions
 * 
 * @return array ['blocked' => bool, 'restricted_items' => array, 'country' => string]
 */
function wc_cib_validate_cart() {
    $country = wc_cib_get_customer_country();
    $is_country_blocked = wc_cib_is_country_blocked( $country );
    
    $result = [
        'blocked' => false,
        'restricted_items' => [],
        'country' => $country,
    ];
    
    // If country is not blocked, allow checkout
    if ( ! $is_country_blocked ) {
        return $result;
    }
    
    // Check each cart item
    foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
        $product_id = $cart_item['product_id'];
        
        if ( wc_cib_is_product_restricted( $product_id ) ) {
            $result['restricted_items'][] = [
                'key' => $cart_item_key,
                'product_id' => $product_id,
                'name' => $cart_item['data']->get_name(),
            ];
        }
    }
    
    // If restricted items found, set blocked flag
    if ( ! empty( $result['restricted_items'] ) ) {
        $result['blocked'] = true;
    }
    
    return apply_filters( 'wc_cib_cart_validation_result', $result, WC()->cart->get_cart(), $country );
}
```

---

## 6. UX Copy Defaults

### 6.1 Product Page Notice
```
⚠️ Shipping Restriction: This item ships to U.S. addresses only (excluding Canada).
```

**Context:** Displayed below "Add to Cart" button  
**Dismissible:** No  
**Style:** Warning notice (yellow/orange background)

### 6.2 Cart Page Banner
```
🚫 Shipping Restriction Active

Your cart contains items that cannot be shipped to [COUNTRY_NAME]. 

Options:
• Change your shipping country to United States
• Remove restricted items to proceed

[View Restricted Items ↓]
```

**Context:** Top of cart page  
**Dismissible:** No  
**Style:** Error notice (red background)  
**Dynamic:** Replace [COUNTRY_NAME] with detected country

### 6.3 Checkout Page Error
```
Unable to Complete Order

We cannot process your order because some items in your cart have shipping restrictions for your destination.

Please return to your cart to:
1. Update your shipping address to a valid location
2. Remove the restricted items

[← Return to Cart]
```

**Context:** Top of checkout page, blocks payment methods  
**Dismissible:** No  
**Style:** Error notice (red background)

### 6.4 Mini-Cart Notice
```
⚠️ Cart contains restricted items
```

**Context:** Above mini-cart buttons  
**Dismissible:** No  
**Style:** Small warning badge

### 6.5 Admin Settings Help Text

**Block All Except US:**
```
When enabled, all countries except the United States will be blocked for restricted items.
```

**Always Block Canada:**
```
Canada will always be blocked for restricted items, regardless of other settings.
```

**Mixed Cart Behavior:**
```
Block entire order: Prevent checkout until customer changes country or removes items.
Force item removal: Automatically remove restricted items at checkout.
```

---

## 7. Edge Cases

### 7.1 Identified Edge Cases

| # | Scenario | Expected Behavior | Implementation Notes |
|---|----------|-------------------|---------------------|
| 1 | User has VPN/proxy masking location | Use billing/shipping country from checkout, ignore geolocation | Geolocation is lowest priority |
| 2 | Guest user with no address entered | Block checkout, show notice to enter shipping country | Fallback to geolocation, treat as blocked if uncertain |
| 3 | Cart has mix of restricted + unrestricted items | Depends on `mixed_cart_mode` setting | Default: block entire cart |
| 4 | User changes country mid-checkout | Clear country cache, re-validate | Hook: `woocommerce_checkout_update_order_review` |
| 5 | Product category changed after item in cart | Re-validate on checkout, clear product cache | Cache invalidation on product save |
| 6 | Admin places order on behalf of customer | Respect same rules, no admin bypass | Admin must manually override if needed |
| 7 | Subscription renewal orders (WC Subscriptions) | Apply same validation to renewals | Hook: `woocommerce_subscription_renewal_payment_complete` |
| 8 | Multiple billing addresses (B2B plugins) | Use shipping address if available, billing otherwise | Standard priority logic applies |
| 9 | Digital/virtual products only | Use billing country only, skip shipping | Detect with `$product->is_virtual()` |
| 10 | User in US but billing country is CA | Block (billing country used for virtual, shipping for physical) | Cart composition determines priority |
| 11 | REST API orders | Validate country via API, return error response | Hook: `woocommerce_rest_pre_insert_shop_order` |
| 12 | Cart caching plugins (e.g., LiteSpeed) | Clear restriction cache when cart cache clears | Document cache exclusions |
| 13 | SKU changed on product | Clear transient cache for that product | Hook: `woocommerce_update_product` |
| 14 | User disables "Always Block Canada" then enables "Block All Except US" | Canada still blocked (both rules apply) | Logic: OR condition, not AND |
| 15 | Multisite: different settings per site | Each site has independent settings | Use `get_option()` not `get_site_option()` |
| 16 | Product variations with different SKUs | Check parent and variation SKU | Check both IDs for restrictions |
| 17 | Bundled products (WC Product Bundles) | Check each bundle component | Iterate through `$bundled_items` |
| 18 | User checks out with US proxy, ships to CA | Shipping address takes precedence, block order | Always prioritize shipping address |
| 19 | AJAX add-to-cart (themes) | Show notice immediately in mini-cart | Hook: `woocommerce_add_to_cart_fragments` |
| 20 | Payment gateway redirects (PayPal) | Validate before redirect, not after return | Hook on `woocommerce_checkout_process` |

### 7.2 Out of Scope (Not Handled)

- Tax calculation adjustments
- Dynamic shipping method filtering
- Refund automation for blocked orders
- Email notifications to admin when blocks occur
- Analytics/reporting of blocked checkouts

---

## 8. Test Plan

### 8.1 Unit Tests (PHPUnit)

**File:** `tests/test-wc-cib-core.php`

```php
class Test_WC_CIB_Core extends WP_UnitTestCase {
    
    // Country Detection
    test_get_customer_country_with_shipping_address()
    test_get_customer_country_with_billing_only()
    test_get_customer_country_fallback_geolocation()
    test_get_customer_country_cache_mechanism()
    
    // Country Blocking
    test_is_country_blocked_canada_always()
    test_is_country_blocked_block_all_except_us()
    test_is_country_blocked_additional_countries()
    test_is_country_blocked_us_allowed()
    
    // Product Restrictions
    test_is_product_restricted_by_category()
    test_is_product_restricted_by_sku()
    test_is_product_restricted_cache()
    test_is_product_restricted_variation()
    
    // Cart Validation
    test_validate_cart_blocked_country_restricted_items()
    test_validate_cart_allowed_country()
    test_validate_cart_blocked_country_unrestricted_items()
    test_validate_cart_mixed_items()
    
    // Filters
    test_filter_override_country_detection()
    test_filter_override_blocked_countries()
    test_filter_override_product_restriction()
}
```

**File:** `tests/test-wc-cib-admin.php`

```php
class Test_WC_CIB_Admin extends WP_UnitTestCase {
    
    // Settings
    test_save_settings_validation()
    test_get_default_settings()
    test_sanitize_csv_input()
    test_settings_export_import()
    
    // Capabilities
    test_settings_page_capability_check()
}
```

### 8.2 Integration Tests

**File:** `tests/integration/test-wc-cib-checkout.php`

```php
// Full checkout flow tests
test_checkout_blocked_for_canada_with_restricted_item()
test_checkout_allowed_for_us_with_restricted_item()
test_checkout_allowed_for_canada_with_unrestricted_items()
test_checkout_country_change_clears_cache()
test_checkout_validation_on_order_submit()
```

### 8.3 Manual Test Cases

#### Test Case 1: Basic Restriction (Canada + SERVICE category)
**Steps:**
1. Add product with category "SERVICE" to cart
2. Go to checkout
3. Enter Canadian shipping address
4. Attempt to place order

**Expected:** Order blocked, error notice shown

**Actual:** ___________

---

#### Test Case 2: Allowed Country (US + SERVICE category)
**Steps:**
1. Add product with category "SERVICE" to cart
2. Go to checkout
3. Enter US shipping address
4. Complete order

**Expected:** Order completes successfully

**Actual:** ___________

---

#### Test Case 3: SKU-Based Restriction
**Steps:**
1. Add "restricted-sku-001" to target SKU list
2. Add product with that SKU to cart
3. Enter UK shipping address
4. Attempt checkout

**Expected:** Order blocked (UK not allowed by default)

**Actual:** ___________

---

#### Test Case 4: Mixed Cart (Block Mode)
**Steps:**
1. Set mixed cart mode to "block"
2. Add 1 restricted item + 1 unrestricted item
3. Enter Canadian address
4. Attempt checkout

**Expected:** Entire order blocked, notice explains restricted items

**Actual:** ___________

---

#### Test Case 5: Virtual Product (Billing Country)
**Steps:**
1. Add virtual product with SERVICE category
2. Go to checkout (no shipping fields)
3. Enter Canadian billing address
4. Attempt order

**Expected:** Order blocked based on billing country

**Actual:** ___________

---

#### Test Case 6: Country Change Mid-Checkout
**Steps:**
1. Add restricted item
2. Enter Canadian address
3. See error notice
4. Change to US address
5. Attempt order

**Expected:** Error clears, order completes

**Actual:** ___________

---

#### Test Case 7: Product Page Notice
**Steps:**
1. View product with SERVICE category
2. Check for restriction notice

**Expected:** Warning notice below Add to Cart button

**Actual:** ___________

---

#### Test Case 8: Mini-Cart Notice
**Steps:**
1. Add restricted item to cart
2. Open mini-cart widget
3. Check for notice

**Expected:** Small warning badge shown

**Actual:** ___________

---

#### Test Case 9: Admin Settings Save
**Steps:**
1. Go to WC Settings → Conditional Blocker
2. Change target categories to "service,custom-cat"
3. Save settings
4. Reload page

**Expected:** Settings persist correctly

**Actual:** ___________

---

#### Test Case 10: Cache Invalidation
**Steps:**
1. Add restricted item to cart with CA address (blocked)
2. Remove restricted item
3. Check checkout

**Expected:** Checkout now allowed

**Actual:** ___________

---

### 8.4 Performance Tests

**Benchmarks:**
- Country detection: < 50ms
- Product restriction check: < 20ms per product
- Cart validation (10 items): < 200ms
- Settings page load: < 300ms

**Tools:**
- Query Monitor plugin
- Xdebug profiler
- WP CLI `wp profile`

---

## 9. File Structure

```
wc-conditional-intl-blocker/
├── wc-conditional-intl-blocker.php          # Main plugin file
├── readme.txt                                # WordPress.org readme
├── LICENSE                                   # GPL v3 license
├── composer.json                             # PHPCS dev dependencies
├── phpcs.xml                                 # PHP CodeSniffer rules
├── .github/
│   └── workflows/
│       └── phpcs.yml                         # CI for code standards
├── includes/
│   ├── class-wc-cib-core.php                # Core restriction logic
│   ├── class-wc-cib-country-detector.php    # Country detection
│   ├── class-wc-cib-product-checker.php     # Product restriction checks
│   ├── class-wc-cib-cart-validator.php      # Cart validation
│   ├── class-wc-cib-notices.php             # User-facing notices
│   ├── class-wc-cib-settings.php            # Settings page
│   └── class-wc-cib-cache.php               # Cache management
├── admin/
│   ├── views/
│   │   └── settings-page.php                # Settings page template
│   └── assets/
│       ├── css/
│       │   └── admin.css                    # Admin styles
│       └── js/
│           └── admin.js                     # Admin scripts
├── assets/
│   ├── css/
│   │   └── frontend.css                     # Frontend notice styles
│   └── js/
│       └── frontend.js                      # AJAX handlers
├── languages/
│   └── wc-conditional-intl-blocker.pot      # Translation template
└── tests/
    ├── bootstrap.php                         # PHPUnit bootstrap
    ├── test-wc-cib-core.php
    ├── test-wc-cib-admin.php
    └── integration/
        └── test-wc-cib-checkout.php
```

---

## 10. Rollout Checklist

### 10.1 Pre-Launch

- [ ] **Code Quality**
  - [ ] All functions documented with PHPDoc
  - [ ] PHPCS passes with WordPress standards
  - [ ] No PHP warnings/notices on PHP 7.4, 8.0, 8.1, 8.2
  - [ ] All strings wrapped in translation functions
  - [ ] Nonces on all forms and AJAX requests
  - [ ] Input sanitization and output escaping

- [ ] **Testing**
  - [ ] All unit tests pass
  - [ ] All integration tests pass
  - [ ] Manual test cases completed (see §8.3)
  - [ ] Tested on WooCommerce 8.0, 8.5, 9.0
  - [ ] Tested with HPOS enabled and disabled
  - [ ] Tested with popular themes (Storefront, Astra, Kadence)
  - [ ] Performance benchmarks met (see §8.4)

- [ ] **Compatibility**
  - [ ] Works with WooCommerce Subscriptions
  - [ ] Works with WooCommerce Product Bundles
  - [ ] Works with popular cache plugins (WP Rocket, LiteSpeed)
  - [ ] Works with popular checkout plugins (CheckoutWC, CartFlows)
  - [ ] Multisite tested

- [ ] **Documentation**
  - [ ] User documentation written (setup, configuration)
  - [ ] Developer documentation written (hooks, filters)
  - [ ] FAQ section prepared
  - [ ] Video tutorial recorded (optional)
  - [ ] Screenshots prepared for WordPress.org

- [ ] **Security**
  - [ ] Capability checks on all admin functions
  - [ ] CSRF protection via nonces
  - [ ] SQL injection prevention (using $wpdb->prepare)
  - [ ] XSS prevention (escaping output)
  - [ ] No direct file access (check for ABSPATH)

### 10.2 Launch

- [ ] **Repository Setup**
  - [ ] GitHub repository created and pushed
  - [ ] Version tagged (1.0.0)
  - [ ] readme.txt formatted for WordPress.org
  - [ ] Assets (icons, banners) uploaded to SVN

- [ ] **WordPress.org Submission**
  - [ ] Plugin submitted for review
  - [ ] All review feedback addressed
  - [ ] Plugin approved and live

- [ ] **Deployment**
  - [ ] Staging environment deployed
  - [ ] Production deployment scheduled
  - [ ] Rollback plan prepared

### 10.3 Post-Launch

- [ ] **Monitoring**
  - [ ] Error logs monitored (first 48 hours)
  - [ ] Support tickets monitored
  - [ ] User feedback collected
  - [ ] Performance metrics tracked

- [ ] **Marketing**
  - [ ] Announcement blog post published
  - [ ] Social media posts scheduled
  - [ ] Email to existing customers sent

- [ ] **Iteration**
  - [ ] Bug fixes prioritized
  - [ ] Feature requests logged
  - [ ] Roadmap for v1.1 created

### 10.4 Maintenance

- [ ] **Regular Updates**
  - [ ] Test with new WooCommerce releases
  - [ ] Update compatibility tags
  - [ ] Security patches applied promptly
  - [ ] Translation files updated

- [ ] **Support**
  - [ ] Response time SLA defined (e.g., 24 hours)
  - [ ] Support documentation maintained
  - [ ] Common issues added to FAQ

---

## 11. Development Priorities

### Phase 1: Core Functionality (MVP)
1. Country detection system
2. Product restriction checking (category + SKU)
3. Cart validation logic
4. Checkout blocking
5. Basic admin settings page

**Timeline:** Week 1-2  
**Testing:** Unit tests + manual smoke tests

### Phase 2: User Experience
1. All user-facing notices (product, cart, checkout, mini-cart)
2. Customizable message settings
3. Mixed cart behavior modes
4. Frontend styling

**Timeline:** Week 3  
**Testing:** Integration tests + UX review

### Phase 3: Performance & Polish
1. Caching system
2. Cache invalidation hooks
3. Debug mode
4. PHPCS cleanup
5. Translation files

**Timeline:** Week 4  
**Testing:** Performance benchmarks

### Phase 4: Documentation & Launch
1. User documentation
2. Developer documentation
3. WordPress.org assets
4. Final testing

**Timeline:** Week 5  
**Testing:** Full regression testing

---

## 12. Known Limitations

1. **Geolocation Accuracy**: IP-based geolocation can be inaccurate (VPNs, proxies). Mitigation: Require address entry before checkout.

2. **Cache Conflicts**: Some aggressive cache plugins may cache notices. Mitigation: Document recommended cache exclusions.

3. **Third-Party Checkouts**: Custom checkout solutions may bypass hooks. Mitigation: Document required hooks for compatibility.

4. **Performance with Large Catalogs**: Checking 1000+ categories per product may slow down. Mitigation: Use caching, limit category checks to direct parents.

5. **No Automatic Refunds**: If a customer bypasses restrictions (e.g., manipulating requests), the plugin doesn't automatically refund. Mitigation: Log restriction violations for admin review.

---

## 13. Future Enhancements (Post-1.0)

- 🔮 **Email Notifications**: Alert admin when restrictions block a checkout
- 🔮 **Analytics Dashboard**: Track blocked checkouts by country/product
- 🔮 **Dynamic Messaging**: Different messages per country/product
- 🔮 **Product-Level Override**: Allow specific products to ignore rules
- 🔮 **Time-Based Rules**: Restrict countries based on date ranges
- 🔮 **Shipping Method Integration**: Block specific shipping methods instead of entire checkout
- 🔮 **REST API Endpoint**: Expose restriction checking via API
- 🔮 **Bulk Product Tools**: Quickly assign restrictions to multiple products
- 🔮 **Customer Whitelist**: Allow specific users to bypass restrictions
- 🔮 **Integration with WC Shipping Zones**: Auto-detect shipping zones instead of country lists

---

## 14. Support & Resources

**Developer Contact:** [Your Email]  
**Documentation:** [URL when available]  
**Support Forum:** WordPress.org plugin support  
**Issue Tracker:** GitHub Issues  
**Slack Channel:** [If applicable]

---

## Appendix A: Sample Code Snippets

### Override Country Detection

```php
// In your theme's functions.php or custom plugin
add_filter( 'wc_cib_detected_country', function( $country, $method ) {
    // Force US for testing
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
        return 'US';
    }
    return $country;
}, 10, 2 );
```

### Add Custom SKUs Programmatically

```php
add_filter( 'wc_cib_is_product_restricted', function( $is_restricted, $product_id ) {
    // Always restrict product ID 123
    if ( 123 === $product_id ) {
        return true;
    }
    return $is_restricted;
}, 10, 2 );
```

### Log Restriction Events

```php
add_action( 'wc_cib_restriction_triggered', function( $country, $cart_items, $context ) {
    error_log( sprintf(
        'WC CIB: Restriction triggered for %s in context %s with %d items',
        $country,
        $context,
        count( $cart_items )
    ) );
}, 10, 3 );
```

---

## Appendix B: Database Queries

The plugin minimizes database queries:

**Per Page Load:**
- 1 query: Get settings (`get_option`)
- 1 query: Get user country (cached after first load)
- N queries: Get product categories (cached by WooCommerce)
- 0 queries: Get product SKUs (cached by WooCommerce)

**Total average:** 3-5 queries per checkout flow (with caching)

**Transients:**
- `wc_cib_country_{user_id}`: 60 minutes
- `wc_cib_restricted_product_{product_id}`: 24 hours

**Cleanup:** Transients auto-expire, no manual cleanup needed.

---

**Document Version:** 1.0  
**Last Updated:** 2025  
**Next Review:** After Phase 1 completion

---

**End of Technical Specification**