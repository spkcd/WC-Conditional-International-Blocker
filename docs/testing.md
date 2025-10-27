# Manual Testing Guide

Complete manual testing scenarios for WC Conditional International Blocker plugin.

---

## Prerequisites

### Test Environment Setup

1. **WordPress Installation**
   - WordPress 5.8 or higher
   - PHP 7.4 or higher
   - WooCommerce 8.0+ installed and activated

2. **Test Data**
   - Product categories: `SERVICE`, `EPUS`, `DEFAULT`
   - At least 5 test products:
     - 2 in SERVICE category (1 physical, 1 virtual)
     - 1 in EPUS category
     - 2 normal products (DEFAULT category)
   - 1 variable product with variations in SERVICE category
   - Products with specific SKUs for SKU-based targeting

3. **Plugin Configuration**
   - Install and activate WC Conditional International Blocker
   - Navigate to WooCommerce → Intl. Blocker
   - Use default settings unless test specifies otherwise

4. **Test User Accounts**
   - Admin account (for settings)
   - Customer account (for checkout testing)
   - Guest user (logged out testing)

---

## Test Scenarios

### Scenario 1: Product Page Notice

**Objective**: Verify restricted product notice appears only when customer is from blocked country.

#### Steps:

1. **Setup**
   - Ensure default settings (Block all except US: ON, Always block Canada: ON)
   - Have SERVICE category product available
   - Clear browser cache and cookies

2. **Test A: US Customer (Allowed)**
   - Go to site as guest
   - Manually set shipping country to US (add `?wc_country=US` to URL or use cart)
   - Navigate to SERVICE product page
   - **Expected**: ❌ No restriction notice shown
   - **Expected**: ✅ "Add to Cart" button is visible and enabled

3. **Test B: Canadian Customer (Blocked)**
   - Clear cart and cookies
   - Set shipping country to Canada
   - Navigate to SERVICE product page
   - **Expected**: ✅ Restriction notice displayed
   - **Expected**: Notice text matches `msg_product_notice` setting
   - **Expected**: Notice contains contact link (if configured)
   - **Expected**: "Add to Cart" button may still be visible (blocking happens at cart/checkout)

4. **Test C: French Customer (Blocked - Non-US)**
   - Set shipping country to France
   - Navigate to SERVICE product page
   - **Expected**: ✅ Restriction notice displayed
   - **Expected**: Same behavior as Canada test

5. **Test D: Normal Product (Not Restricted)**
   - Set shipping country to Canada
   - Navigate to DEFAULT category product page
   - **Expected**: ❌ No restriction notice (product not targeted)
   - **Expected**: ✅ Can add to cart normally

6. **Test E: Unknown Country**
   - Clear all customer data (new session, no country set)
   - Navigate to SERVICE product page
   - **Expected**: ⚠️ Soft warning may appear (implementation-dependent)
   - **Expected**: Should not hard-block product view

#### Pass Criteria:
- [ ] Notice appears only for blocked countries
- [ ] Notice does not appear for allowed countries
- [ ] Notice does not appear for non-restricted products
- [ ] Notice text matches settings
- [ ] Contact link works (if configured)

---

### Scenario 2: Cart Banner & Line Item Notices

**Objective**: Verify cart page shows banner with restricted items listed and remove buttons work.

#### Steps:

1. **Setup**
   - Log in as customer or use guest checkout
   - Set shipping country to Canada (blocked)
   - Empty cart

2. **Test A: Cart with Restricted Item**
   - Add SERVICE category product to cart
   - Navigate to cart page
   - **Expected**: ✅ Banner at top of cart with restriction message
   - **Expected**: Banner text matches `msg_cart_banner` setting
   - **Expected**: Restricted product line item highlighted or marked
   - **Expected**: Remove button present on restricted item

3. **Test B: Remove Restricted Item**
   - Click "Remove" button on restricted product
   - **Expected**: ✅ Item removed from cart
   - **Expected**: Banner disappears (no restricted items left)
   - **Expected**: Cart updates via AJAX (no page reload)

4. **Test C: Mixed Cart (Restricted + Normal)**
   - Add SERVICE product to cart
   - Add DEFAULT category product to cart
   - Navigate to cart page
   - **Expected**: ✅ Banner displayed (has restricted items)
   - **Expected**: Only SERVICE product marked as restricted
   - **Expected**: DEFAULT product not marked
   - **Expected**: Can remove either item

5. **Test D: Multiple Restricted Items**
   - Add SERVICE product to cart
   - Add EPUS product to cart
   - Navigate to cart page
   - **Expected**: ✅ Banner lists all restricted items
   - **Expected**: Each restricted item has remove button

6. **Test E: Change Country to Allowed**
   - Have SERVICE product in cart (restricted for CA)
   - On cart page, change shipping country to US
   - Update cart
   - **Expected**: ❌ Banner disappears (US is allowed)
   - **Expected**: Restricted item no longer marked

7. **Test F: Cart Totals Update**
   - Add mixed cart (restricted + normal)
   - Remove restricted item
   - **Expected**: ✅ Cart totals recalculate correctly
   - **Expected**: Shipping calculator updates if needed

#### Pass Criteria:
- [ ] Banner appears when restricted items in cart
- [ ] Banner text matches settings
- [ ] Contact link in banner works
- [ ] Restricted items are clearly identified
- [ ] Remove buttons work for restricted items
- [ ] Banner disappears when no restricted items
- [ ] AJAX updates work without page reload
- [ ] Cart totals update correctly

---

### Scenario 3: Checkout Hard Error

**Objective**: Verify checkout is completely blocked when restrictions apply.

#### Steps:

1. **Setup**
   - Add SERVICE product to cart
   - Set shipping country to Canada (blocked)
   - Proceed to checkout page

2. **Test A: Traditional Checkout (Shortcode)**
   - Navigate to `/checkout/`
   - **Expected**: ✅ Error message displayed at top
   - **Expected**: Error text matches `msg_checkout_error` setting
   - **Expected**: "Place Order" button disabled or checkout form hidden
   - **Expected**: Cannot proceed to payment

3. **Test B: Try to Submit Order**
   - If "Place Order" button is visible, attempt to click it
   - **Expected**: ❌ Order submission fails
   - **Expected**: Error message shown (AJAX or page refresh)
   - **Expected**: No order created in WooCommerce

4. **Test C: Change Country to Allowed**
   - On checkout page, change shipping country to US
   - Update checkout
   - **Expected**: ❌ Error message disappears
   - **Expected**: ✅ "Place Order" button enabled
   - **Expected**: Can complete checkout normally

5. **Test D: Remove Restricted Item**
   - Add mixed cart (restricted + normal)
   - Set country to Canada
   - Go to checkout
   - **Expected**: Error shown
   - Return to cart and remove restricted item
   - Return to checkout
   - **Expected**: ❌ Error gone, can checkout

6. **Test E: Virtual Product (Billing Country)**
   - Add virtual SERVICE product to cart
   - Set billing country to Canada
   - Set shipping country to US
   - Go to checkout
   - **Expected**: ✅ Blocked (virtual uses billing country)

7. **Test F: Unknown Country Soft Warning**
   - Clear all customer data
   - Add SERVICE product to cart
   - Go to checkout (no country set yet)
   - **Expected**: ⚠️ Soft warning shown
   - **Expected**: Warning indicates country needed
   - **Expected**: May allow proceeding (soft block, not hard)

8. **Test G: Error Persistence**
   - Set country to Canada with restricted items
   - Go to checkout (error shown)
   - Navigate away and back to checkout
   - **Expected**: ✅ Error still shown (persistent)

#### Pass Criteria:
- [ ] Hard error blocks checkout for restricted items + blocked country
- [ ] Error message matches settings
- [ ] Cannot submit order while blocked
- [ ] Error clears when restrictions removed
- [ ] Virtual products use billing country
- [ ] Unknown country shows soft warning
- [ ] Error persists across page loads

---

### Scenario 4: Mini-Cart Notice & Fragment Refresh

**Objective**: Verify mini-cart widget shows warning and updates via AJAX.

#### Steps:

1. **Setup**
   - Ensure theme has mini-cart widget (sidebar or header)
   - Set shipping country to Canada
   - Empty cart

2. **Test A: Add Restricted Item via AJAX**
   - On product page, click "Add to Cart" (AJAX add)
   - **Expected**: ✅ Mini-cart updates (item count increases)
   - **Expected**: Mini-cart shows restriction warning
   - **Expected**: Warning text matches `msg_minicart_notice` setting

3. **Test B: Mini-Cart Warning Content**
   - Open/hover mini-cart widget
   - **Expected**: ✅ Warning banner/notice visible
   - **Expected**: Notice is compact (suitable for widget)
   - **Expected**: Contains link to cart page (if `[cart_link]` used)

4. **Test C: Add Normal Item**
   - Add DEFAULT category product via AJAX
   - **Expected**: Mini-cart updates
   - **Expected**: Warning still visible (has restricted items)

5. **Test D: Remove Restricted Item from Mini-Cart**
   - In mini-cart widget, remove SERVICE product
   - **Expected**: ✅ Mini-cart updates via AJAX
   - **Expected**: ❌ Warning disappears (no restricted items)
   - **Expected**: Normal item remains in cart

6. **Test E: Change Country Triggers Fragment Refresh**
   - Add SERVICE product to cart
   - Mini-cart shows warning
   - Change shipping country to US (via cart page)
   - **Expected**: Mini-cart refreshes automatically
   - **Expected**: ❌ Warning disappears (country allowed)

7. **Test F: Multiple Page Loads**
   - Add restricted item to cart (warning shown)
   - Navigate to different pages
   - Check mini-cart on each page
   - **Expected**: ✅ Warning consistently shown on all pages

8. **Test G: Empty Cart**
   - Have restricted item with warning shown
   - Remove all items from cart
   - **Expected**: Mini-cart shows "Empty cart" message
   - **Expected**: ❌ No restriction warning (cart empty)

#### Pass Criteria:
- [ ] Mini-cart warning appears for restricted items
- [ ] Warning text matches settings
- [ ] AJAX add-to-cart triggers warning
- [ ] Removing restricted items clears warning
- [ ] Cart link in notice works
- [ ] Fragment refresh updates mini-cart automatically
- [ ] Warning appears consistently across site

---

### Scenario 5: WooCommerce Blocks Checkout Validation

**Objective**: Verify Store API validation prevents orders in Blocks checkout.

#### Steps:

1. **Setup**
   - Create checkout page using WooCommerce Checkout Block
   - **Note**: This requires WooCommerce 8.0+ with Blocks support
   - Alternatively, use cart block on separate page

2. **Test A: Blocks Checkout with Restriction**
   - Add SERVICE product to cart
   - Set shipping country to Canada
   - Navigate to Blocks checkout page
   - Fill in all required fields
   - Click "Place Order"
   - **Expected**: ❌ Order submission fails
   - **Expected**: Error message displayed in checkout block
   - **Expected**: Error matches plugin settings
   - **Expected**: No order created

3. **Test B: Store API Validation**
   - Open browser DevTools → Network tab
   - Add restricted item, set blocked country
   - Attempt checkout in Blocks
   - **Expected**: API request to `/wp-json/wc/store/v1/checkout`
   - **Expected**: Response status 400 or error status
   - **Expected**: Response body contains error message
   - **Expected**: Order not created

4. **Test C: Change Country in Blocks Checkout**
   - On Blocks checkout with restriction error
   - Change shipping country to US
   - Checkout form updates
   - **Expected**: ❌ Error clears automatically
   - **Expected**: ✅ Can submit order
   - **Expected**: Order created successfully

5. **Test D: Cart Block Notice**
   - Create page with Cart Block
   - Add restricted item, set blocked country
   - Navigate to Cart Block page
   - **Expected**: ✅ Restriction notice shown in block
   - **Expected**: Notice styled appropriately for block theme

6. **Test E: Remove Item in Blocks Cart**
   - In Cart Block, click remove on restricted item
   - **Expected**: Item removed via AJAX
   - **Expected**: Notice disappears
   - **Expected**: Block updates without page reload

7. **Test F: Mixed Cart in Blocks**
   - Add SERVICE + normal product
   - Set country to Canada
   - Go to Blocks checkout
   - Attempt to place order
   - **Expected**: ❌ Blocked (has restricted item)
   - Remove restricted item from cart
   - **Expected**: ✅ Can now place order

8. **Test G: Virtual Product in Blocks**
   - Add virtual SERVICE product
   - Set billing to Canada, shipping to US
   - Attempt Blocks checkout
   - **Expected**: ✅ Blocked (virtual uses billing)

#### Pass Criteria:
- [ ] Blocks checkout validates restrictions via Store API
- [ ] Order submission fails with appropriate error
- [ ] Error message matches plugin settings
- [ ] No orders created when blocked
- [ ] Changing country updates validation
- [ ] Cart Block shows notices correctly
- [ ] AJAX operations work in blocks
- [ ] Virtual product logic applies

---

## Additional Test Cases

### Test: SKU-Based Targeting

1. Configure plugin to target SKU `RESTRICTED-SKU-001`
2. Create product with that SKU (not in restricted category)
3. Add to cart, set blocked country
4. **Expected**: Blocked at checkout (SKU match)

### Test: Variable Products

1. Create variable product in SERVICE category
2. Add variation to cart (not parent)
3. Set blocked country
4. **Expected**: Blocked (variation inherits parent category)

### Test: Coupons in Mixed Cart

1. Add restricted + normal products
2. Apply coupon
3. Set blocked country
4. **Expected**: Cart shows restriction, coupon still applied

### Test: Shipping Methods

1. Add physical restricted product
2. Set blocked country
3. **Expected**: Shipping calculator still works (shows error at checkout)

### Test: Payment Gateway Compatibility

1. Configure multiple payment gateways
2. Add restricted item, go to checkout with blocked country
3. **Expected**: Error shown before payment selection
4. **Expected**: Payment fields disabled/hidden

### Test: Multiple Language (WPML/Polylang)

1. Configure multiple languages
2. Translate restriction messages
3. Switch language
4. **Expected**: Translated messages shown

### Test: Cache Plugins

1. Install caching plugin (WP Super Cache, W3 Total Cache)
2. Enable page caching
3. Test cart/checkout restrictions
4. **Expected**: Restrictions work (cart not cached)

### Test: Debug Mode

1. Enable `WP_DEBUG` and plugin debug mode
2. Perform restricted actions
3. Check `wp-content/debug.log`
4. **Expected**: Detailed logging of restriction checks

---

## Performance Testing

### Test: Page Load Times

1. Install Query Monitor plugin
2. Navigate to cart with restrictions
3. Check query count and load time
4. **Expected**: Minimal performance impact (<100ms overhead)

### Test: Cache Effectiveness

1. Add products to categories
2. Check restriction status multiple times
3. Verify cache hits in logs
4. **Expected**: Category term ID cache working (6-hour TTL)

### Test: Large Carts

1. Add 50+ items to cart (mix of restricted/normal)
2. Navigate to cart and checkout
3. **Expected**: Restrictions evaluated efficiently
4. **Expected**: No timeouts or errors

---

## Browser Compatibility

Test in the following browsers:

- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Safari (latest)
- [ ] Edge (latest)
- [ ] Mobile Safari (iOS)
- [ ] Chrome Mobile (Android)

**Key checks for each browser:**
- AJAX add-to-cart with restrictions
- Mini-cart fragment refresh
- Checkout error display
- Remove buttons functionality

---

## Accessibility Testing

### Screen Reader Compatibility

1. Use screen reader (NVDA, JAWS, VoiceOver)
2. Navigate to cart with restrictions
3. **Expected**: Restriction notices announced
4. **Expected**: Proper ARIA labels on buttons
5. **Expected**: Error messages associated with form fields

### Keyboard Navigation

1. Navigate cart/checkout using only keyboard
2. **Expected**: All interactive elements focusable
3. **Expected**: Can remove restricted items with Enter/Space
4. **Expected**: Error messages keyboard-accessible

---

## Regression Testing Checklist

After plugin updates, verify:

- [ ] Default settings still correct
- [ ] Existing configurations preserved
- [ ] Category term ID cache still works
- [ ] SKU matching still case-insensitive
- [ ] Virtual product detection works
- [ ] Variation inheritance works
- [ ] HPOS compatibility maintained
- [ ] Blocks checkout validation works
- [ ] All notices display correctly
- [ ] Contact links work
- [ ] Debug logging functions
- [ ] Settings validation works
- [ ] Cache clearing works

---

## Test Data Setup Script

```php
// Add to functions.php for quick test data generation

function wc_cib_create_test_data() {
    if ( ! current_user_can( 'manage_woocommerce' ) ) {
        return;
    }
    
    // Create categories
    $service_cat = wp_insert_term( 'SERVICE', 'product_cat', array( 'slug' => 'service' ) );
    $epus_cat    = wp_insert_term( 'EPUS', 'product_cat', array( 'slug' => 'epus' ) );
    $default_cat = wp_insert_term( 'DEFAULT', 'product_cat', array( 'slug' => 'default' ) );
    
    // Create products
    $products = array(
        array(
            'name'     => 'US-Only Service (Virtual)',
            'price'    => 99.99,
            'cat'      => $service_cat['term_id'],
            'virtual'  => true,
        ),
        array(
            'name'     => 'US-Only Service (Physical)',
            'price'    => 149.99,
            'cat'      => $service_cat['term_id'],
            'virtual'  => false,
        ),
        array(
            'name'     => 'EPUS Product',
            'price'    => 79.99,
            'cat'      => $epus_cat['term_id'],
            'virtual'  => false,
        ),
        array(
            'name'     => 'Normal Product 1',
            'price'    => 29.99,
            'cat'      => $default_cat['term_id'],
            'virtual'  => false,
        ),
        array(
            'name'     => 'Normal Product 2',
            'price'    => 39.99,
            'cat'      => $default_cat['term_id'],
            'virtual'  => false,
        ),
    );
    
    foreach ( $products as $prod_data ) {
        $product = new WC_Product_Simple();
        $product->set_name( $prod_data['name'] );
        $product->set_regular_price( $prod_data['price'] );
        $product->set_category_ids( array( $prod_data['cat'] ) );
        $product->set_virtual( $prod_data['virtual'] );
        $product->save();
    }
    
    echo 'Test data created successfully!';
}

// Run once: wc_cib_create_test_data();
```

---

## Reporting Issues

When reporting bugs, include:

1. **Environment**
   - WordPress version
   - WooCommerce version
   - PHP version
   - Active theme
   - Other active plugins

2. **Steps to Reproduce**
   - Exact steps followed
   - Expected behavior
   - Actual behavior

3. **Screenshots/Videos**
   - Error messages
   - Console errors (browser DevTools)
   - Network tab (for AJAX issues)

4. **Debug Log**
   - Enable WP_DEBUG
   - Include relevant log entries

---

## Test Sign-Off

| Test Scenario | Date Tested | Tester | Status | Notes |
|---------------|-------------|--------|--------|-------|
| Product Page Notice | | | ⬜ Pass ⬜ Fail | |
| Cart Banner | | | ⬜ Pass ⬜ Fail | |
| Checkout Error | | | ⬜ Pass ⬜ Fail | |
| Mini-Cart Notice | | | ⬜ Pass ⬜ Fail | |
| Blocks Checkout | | | ⬜ Pass ⬜ Fail | |
| SKU Targeting | | | ⬜ Pass ⬜ Fail | |
| Virtual Products | | | ⬜ Pass ⬜ Fail | |
| Variable Products | | | ⬜ Pass ⬜ Fail | |
| Settings Validation | | | ⬜ Pass ⬜ Fail | |
| HPOS Compatibility | | | ⬜ Pass ⬜ Fail | |

---

**Document Version**: 1.0  
**Last Updated**: [Date]  
**Maintained By**: WC Conditional International Blocker Team