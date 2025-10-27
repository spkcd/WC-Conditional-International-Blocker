# Frequently Asked Questions (FAQ)

## 📖 Table of Contents

1. [General Questions](#general-questions)
2. [Country Detection & Geolocation](#country-detection--geolocation)
3. [Virtual & Downloadable Products](#virtual--downloadable-products)
4. [Canada Blocking](#canada-blocking)
5. [Product Targeting](#product-targeting)
6. [Cart & Checkout Behavior](#cart--checkout-behavior)
7. [Compatibility](#compatibility)
8. [Performance](#performance)
9. [Troubleshooting](#troubleshooting)

---

## General Questions

### What does this plugin do?

The WC Conditional International Blocker prevents customers from completing checkout when their cart contains restricted products and they are shipping to blocked countries. It's designed for stores that have certain products (like services or export-restricted items) that can only be sold to US customers.

### Do I need any other plugins?

No. The plugin works with:
- ✅ WordPress 6.6+
- ✅ WooCommerce 8.0+
- ✅ PHP 7.4 - 8.3

No additional plugins are required.

### Is it compatible with HPOS (High-Performance Order Storage)?

Yes! The plugin is **fully HPOS-compatible** and has been tested with WooCommerce's new order storage system.

### Does it work with WooCommerce Blocks?

Yes! The plugin supports:
- ✅ Cart Block
- ✅ Checkout Block
- ✅ Mini-Cart Block
- ✅ Store API validation

### What happens to existing orders?

The plugin only affects **new checkouts**. Existing orders and subscriptions are not affected.

---

## Country Detection & Geolocation

### How does the plugin detect a customer's country?

The plugin uses a **priority-based detection system** in this order:

```
1. Shipping Address (highest priority)
   ↓ If not available...
2. Billing Address
   ↓ If not available...
3. Geolocation (IP-based via WooCommerce)
   ↓ If not available...
4. Store Base Country (fallback)
```

### Why does shipping address take priority over billing?

For **physical products**, the shipping address determines where the item will be delivered, which is what matters for export restrictions. The billing address might be different (e.g., company billing address vs. home delivery).

**Example:**
```
Customer A:
- Billing: US (company office)
- Shipping: Canada (home address)
→ Blocked (shipping determines restriction)

Customer B:
- Billing: Canada (home)
- Shipping: US (US office)
→ Allowed (shipping to US)
```

### What is geolocation and when is it used?

**Geolocation** uses the customer's IP address to estimate their country. It's used as a **fallback** when:

- Customer hasn't entered any address yet
- Customer is browsing product pages before cart/checkout
- You want to show proactive warnings on product pages

**Important:** Geolocation is **not reliable** for enforcement because:
- VPNs can change the detected country
- IP databases are not 100% accurate
- Shared networks (offices, universities) may show wrong country

That's why shipping/billing addresses (entered by customer) **always override** geolocation at checkout.

### Can customers bypass restrictions using a VPN?

**No.** While geolocation (IP-based) can be fooled by VPNs, the plugin **prioritizes the shipping/billing address** the customer enters at checkout. The address they provide determines the restriction.

**Example:**
```
Customer in Canada using US VPN:
- Geolocation detects: US (from VPN)
- Product page warning: May not show (thinks they're in US)
- At checkout, enters shipping address: Canada
→ BLOCKED (shipping address overrides geolocation)
```

### How accurate is geolocation?

WooCommerce uses MaxMind's GeoLite2 database, which is:
- ✅ ~99% accurate at country level
- ⚠️ ~80-90% accurate at city level
- ❌ Can be wrong with VPNs, proxies, corporate networks

For this reason, geolocation is only used for:
- Early warnings on product pages
- Fallback when no address is available

**Final enforcement always uses the entered shipping/billing address.**

### Can I force geolocation to always be used?

No, and you shouldn't. Using geolocation for final enforcement would:
- ❌ Block legitimate customers due to IP database errors
- ❌ Be easily bypassed with VPNs
- ❌ Create false positives (e.g., business travelers)

The shipping/billing address is the **legal delivery address** and is what matters for compliance.

### What happens if the country cannot be detected?

If all detection methods fail (no address, no geolocation), the plugin:
- Uses **store base country** as fallback
- Shows a soft warning: "Unable to determine your location"
- Allows checkout (better than blocking legitimate customers)

You can change this behavior with a filter:

```php
add_filter( 'wc_cib_unknown_country_behavior', function( $behavior ) {
    return 'block'; // Options: 'allow' (default), 'block', 'warn'
} );
```

### Does the plugin store geolocation data in the database?

**No.** Geolocation data is only stored in the **session** (temporary, cookie-based) and is never written to the database. This respects customer privacy and GDPR compliance.

### Can I override the detected country for testing?

Yes! Add this to your `wp-config.php`:

```php
define( 'WC_CIB_TEST_COUNTRY', 'CA' ); // Force Canada for testing
```

Or use a filter in your theme's `functions.php`:

```php
add_filter( 'wc_cib_detected_country', function( $country ) {
    if ( is_admin() && current_user_can( 'manage_woocommerce' ) ) {
        return 'GB'; // Test with UK
    }
    return $country;
} );
```

---

## Virtual & Downloadable Products

### Are virtual/downloadable products treated differently?

**Yes!** Virtual and downloadable products use **billing address** instead of shipping address because there's no physical shipment.

**Logic:**
```php
if ( product is virtual or downloadable ) {
    Use billing address
} else {
    Use shipping address (preferred) or billing (fallback)
}
```

### Why do virtual products use billing address?

Virtual products (software, services, memberships) don't have a shipping destination. The billing address represents:
- Where the customer is located
- Where they'll "consume" the digital product
- The legal jurisdiction for the transaction

### Can I restrict a subscription product?

Yes! Subscriptions are treated like any other product:
- If the subscription is **virtual**: Uses billing address
- If it includes **physical items**: Uses shipping address

Renewals will also check restrictions (but typically the address won't change).

### What about mixed carts (physical + virtual)?

If a cart contains both:
- Physical products → Check shipping address
- Virtual products → Check billing address

If **either** is restricted, the entire cart may be blocked (depending on your "Mixed Cart Handling" setting).

**Example:**
```
Cart:
- Widget (physical) → Shipping to US ✅
- Premium Service (virtual) → Billing address is CA ❌

Result: Blocked (virtual item has restricted billing address)
```

### Can I treat virtual products the same as physical?

Yes, with a filter:

```php
add_filter( 'wc_cib_virtual_use_shipping', '__return_true' );
```

This forces virtual products to also check shipping address (if available).

---

## Canada Blocking

### Why is Canada always blocked by default?

The plugin's default configuration is based on a common use case:
- Many US-based service businesses can only operate in the US
- Canada is geographically close but legally separate jurisdiction
- Export restrictions often exclude Canada

**Default rules:**
```
Block all except US: ✅ ON
Always block Canada: ✅ ON
→ Result: Only US allowed, Canada explicitly blocked
```

### Can I unblock Canada?

Yes, but you need to **disable both rules**:

1. Go to **WooCommerce** → **Intl. Blocker**
2. Uncheck ☐ "Block all countries except US"
3. Uncheck ☐ "Always block Canada"
4. Save changes

**Result:** Canada (and all countries) will be allowed unless you add them to "Additional blocked countries."

### Why are there TWO separate Canada settings?

The "Always block Canada" rule acts as a **safety override** that takes precedence even if you modify other settings.

**Evaluation Order:**
```
1. Is "Always block Canada" enabled AND country is CA?
   → BLOCK (regardless of other settings)
2. Is "Block all except US" enabled AND country is not US?
   → BLOCK
3. Is country in "Additional blocked countries"?
   → BLOCK
4. Otherwise → ALLOW
```

**Example Scenarios:**

| Block All Except US | Always Block Canada | Result for Canada |
|---------------------|---------------------|-------------------|
| ✅ Enabled | ✅ Enabled | ❌ **Blocked** |
| ✅ Enabled | ☐ Disabled | ❌ **Blocked** (by rule 1) |
| ☐ Disabled | ✅ Enabled | ❌ **Blocked** (safety override) |
| ☐ Disabled | ☐ Disabled | ✅ **Allowed** |

### I disabled "Block all except US" but Canada is still blocked. Why?

Because "Always block Canada" is still enabled. You must disable **both** checkboxes.

### Can I allow Canada but block other countries?

Yes:

1. Uncheck ☐ "Block all countries except US"
2. Uncheck ☐ "Always block Canada"
3. Add countries to block in "Additional blocked countries" (e.g., MX, GB, FR)

**Result:**
- US: ✅ Allowed
- Canada: ✅ Allowed
- Mexico, UK, France: ❌ Blocked

### Is there a filter to customize Canada blocking?

Yes:

```php
// Disable the "Always block Canada" rule programmatically
add_filter( 'wc_cib_always_block_canada', '__return_false' );
```

Or customize the entire blocking logic:

```php
add_filter( 'wc_cib_is_country_blocked', function( $is_blocked, $country ) {
    if ( 'CA' === $country ) {
        return false; // Allow Canada
    }
    return $is_blocked;
}, 10, 2 );
```

### Why is blocking Canada the default behavior?

The plugin was originally built for a US-based service business that couldn't operate in Canada due to:
- Licensing restrictions
- Legal/regulatory differences
- Lack of infrastructure in Canada

This is a common scenario, so it became the default. You can easily change it!

---

## Product Targeting

### How do I choose between category and SKU targeting?

| Method | Best For | Example Use Case |
|--------|----------|------------------|
| **Categories** | Groups of products | All services, all US-only items |
| **SKUs** | Individual products | Specific product codes from ERP |
| **Both** | Maximum control | Services category + specific high-value items |

You can use both methods simultaneously. A product is restricted if it matches **either** categories **or** SKUs.

### Are variations automatically restricted?

**Yes!** Variations inherit restrictions from their parent product:

- **Categories:** Variations inherit parent product categories
- **SKUs:** You can target parent SKU, variation SKU, or both

**Example:**
```
Product: T-Shirt (parent)
- Category: SERVICE ✅ Restricted
- Variations:
  - Small (Red) → Restricted (inherits category)
  - Medium (Blue) → Restricted (inherits category)
  - Large (Green) → Restricted (inherits category)
```

### Can I restrict only specific variations?

Yes, by using **variation SKUs**:

```
Product: Subscription (parent)
- SKU: SUB-BASE (not in target list)
- Variation: Monthly
  - SKU: SUB-MONTHLY-US (add to target SKUs)
- Variation: Annual
  - SKU: SUB-ANNUAL (not in target list)

Result:
- Monthly variation: ❌ Restricted
- Annual variation: ✅ Allowed
```

### What if a product has multiple categories?

If a product is in **multiple categories**, it's restricted if **any** category matches:

```
Product: Widget
- Categories: Electronics ✅, SERVICE ❌
- Target categories: service

Result: Restricted (SERVICE matches)
```

### Are category names case-sensitive?

**No.** The plugin matches categories **case-insensitively**:

```
Target input: "service", "EPUS", "Us-Only"
Matches:
- service ✅
- Service ✅
- SERVICE ✅
- epus ✅
- EPUS ✅
- us-only ✅
- US-Only ✅
```

### Should I use slugs or names for categories?

**Best practice:** Use **slugs** for reliability.

| Input Type | Reliability | Example |
|------------|-------------|---------|
| **Slug** | ✅ High (unique, stable) | `service` |
| **Name** | ⚠️ Medium (can change, may have spaces) | `Premium Services` |

**Why slugs are better:**
- Slugs are unique and stable
- Names can be changed by admin
- Slugs have no spaces/special characters

**Tip:** Check slug in **Products → Categories** → edit a category → see "Slug" field.

### Can I use category IDs instead of slugs?

Not directly in the UI, but yes via a filter:

```php
add_filter( 'wc_cib_target_category_ids', function( $ids ) {
    $ids[] = 123; // Add category ID 123
    $ids[] = 456; // Add category ID 456
    return $ids;
} );
```

### What happens if I misspell a category slug?

The plugin will:
- Log a warning in Debug Mode: "Could not resolve 'serrvice' to a term ID"
- Ignore that slug
- Continue using other valid slugs

**Tip:** Enable Debug Mode to verify all categories are resolved correctly.

---

## Cart & Checkout Behavior

### What's the difference between "Block entire order" and "Allow removal"?

| Setting | Block Entire Order | Allow Removal |
|---------|-------------------|---------------|
| **Checkout Blocked?** | ✅ Yes | ✅ Yes (initially) |
| **Shows Remove Button?** | ❌ No | ✅ Yes |
| **Customer Can Remove Restricted Items?** | Manually | One-click button |
| **Checkout After Removal?** | ❌ No (must remove manually) | ✅ Yes (automatic) |
| **Use Case** | Strict compliance | Better UX |

### Can customers manually remove items in "Block entire order" mode?

Yes! In both modes, customers can:
- Remove items manually from cart
- Update quantities to zero
- Empty entire cart

The difference is the "Allow removal" mode provides a **one-click button** to remove all restricted items at once.

### What does the "Remove Restricted Items" button do?

When clicked:
1. Identifies all restricted items in cart
2. Removes them via AJAX (no page reload)
3. Updates cart totals
4. Re-checks if checkout is now allowed
5. Shows success message: "Restricted items have been removed."

### Is the removal action reversible?

Yes and no:
- Removed items are gone from cart
- But WooCommerce has a "Restore" feature for recently removed items
- The restoration is at the bottom of the cart page

### Can I customize the removal button text?

Yes, with a filter:

```php
add_filter( 'wc_cib_bulk_remove_button_text', function( $text ) {
    return __( 'Clear Restricted Products', 'your-text-domain' );
} );
```

### Can I add a confirmation dialog before removal?

Yes! In your theme's `functions.php`:

```php
add_filter( 'wc_cib_confirm_bulk_remove', '__return_true' );

add_filter( 'wc_cib_confirm_bulk_remove_text', function( $text ) {
    return __( 'Are you sure you want to remove all restricted items?', 'your-text-domain' );
} );
```

---

## Compatibility

### Does it work with my theme?

The plugin uses **standard WooCommerce hooks** and should work with any properly-coded theme. Tested with:
- ✅ Storefront
- ✅ Astra
- ✅ OceanWP
- ✅ GeneratePress
- ✅ Divi
- ✅ Flatsome

If your theme heavily customizes WooCommerce templates, test thoroughly.

### Is it compatible with checkout plugins (e.g., Checkout Field Editor)?

Yes, most checkout plugins work fine because the validation happens at the **WooCommerce level** (before custom fields).

Tested and compatible with:
- ✅ WooCommerce Checkout Field Editor
- ✅ WooCommerce Stripe Gateway
- ✅ WooCommerce PayPal
- ✅ YITH WooCommerce Checkout Manager

### Does it work with subscription plugins?

Yes! Compatible with:
- ✅ WooCommerce Subscriptions
- ✅ WooCommerce Memberships
- ✅ Restrictions apply to initial purchase and renewals

### Does it work with multi-currency plugins?

Yes. The plugin doesn't interact with pricing, so multi-currency plugins work normally:
- ✅ WooCommerce Multi-Currency
- ✅ WPML WooCommerce Multilingual
- ✅ Currency Switcher

### Can I use it with Page Builders?

Yes, if you're using WooCommerce shortcodes or blocks:
- ✅ Elementor (with WooCommerce widgets)
- ✅ Beaver Builder
- ✅ Gutenberg (native blocks)

The plugin injects notices via WooCommerce hooks, so they'll appear where WooCommerce renders content.

### Does it work with caching plugins?

Yes, with considerations:

| Plugin | Compatibility | Notes |
|--------|--------------|-------|
| **WP Rocket** | ✅ Compatible | Exclude cart/checkout from cache |
| **W3 Total Cache** | ✅ Compatible | Enable object caching for transients |
| **WP Super Cache** | ✅ Compatible | Don't cache logged-in users |
| **LiteSpeed Cache** | ✅ Compatible | Exclude WooCommerce pages |

**Best practice:** Exclude WooCommerce cart/checkout from page caching.

---

## Performance

### Will this plugin slow down my site?

No. The plugin is optimized with:
- ✅ **Transient caching** (6-hour cache for category lookups)
- ✅ **Static caching** (request-level cache for repeated checks)
- ✅ **Conditional loading** (only loads on WooCommerce pages)
- ✅ **Minimal queries** (uses WooCommerce's existing data)

### How many database queries does it add?

On cart/checkout page:
- **Without cache:** ~3-5 queries (category term lookups)
- **With cache (after first load):** 0-1 queries (cache hit)

The plugin uses **transients** which are stored in:
- `wp_options` table (default)
- Object cache (if Redis/Memcached is configured)

### Should I use Redis or Memcached?

Recommended but not required:
- **Without object cache:** Transients are fast enough for most sites
- **With object cache:** Even faster, especially with many categories

If you have high traffic (1000+ visitors/day), object caching helps.

### Does it add any JavaScript to the frontend?

Yes, a small script (`frontend.js`, ~2KB minified) that:
- Handles the "Remove Restricted Items" button click
- Shows confirmation dialogs (if enabled)
- Updates cart via AJAX

Only loads on cart/checkout pages.

---

## Troubleshooting

### Why aren't restrictions working?

**Checklist:**

1. ✅ Is the product in a target category or has a target SKU?
2. ✅ Is the customer's country blocked by your rules?
3. ✅ Is the shipping/billing address entered correctly?
4. ✅ Are there any PHP errors? (Check error log)
5. ✅ Are caching plugins interfering? (Clear all caches)

**Enable Debug Mode** (Settings → Developer Settings) to see detailed logs.

### I see "Unable to determine your location" warning

This happens when:
- Customer hasn't entered any address yet
- Geolocation failed (IP not in database)
- Customer is using a VPN or proxy

**Solution:** The warning will disappear once customer enters shipping/billing address at checkout.

### The plugin says Canada is blocked, but my settings show it's allowed

Check **both** checkboxes:
- ☐ "Block all countries except US" must be **disabled**
- ☐ "Always block Canada" must be **disabled**

If either is enabled, Canada will be blocked.

### Messages are not displaying correctly

1. **Clear template cache:**
   - WooCommerce → Status → Tools
   - "Clear template cache" → Clear

2. **Check theme compatibility:**
   - Test with a default theme (Twenty Twenty-Three)
   - If it works, your theme may have customized WooCommerce templates

3. **Verify message content:**
   - Settings → Messages
   - Ensure fields are not empty
   - Check for HTML syntax errors

### "Remove Restricted Items" button doesn't work

1. **Check JavaScript errors:**
   - Open browser console (F12)
   - Look for errors
   - Common issue: jQuery not loaded

2. **Clear browser cache:**
   - Hard refresh: Ctrl+F5 (Windows) or Cmd+Shift+R (Mac)

3. **Test with default theme:**
   - Switch to Storefront or Twenty Twenty-Three
   - If it works, your theme has a JS conflict

### Checkout succeeds even though items should be restricted

**Possible causes:**

1. **Country not detected correctly:**
   - Enable Debug Mode
   - Check log for: "Customer country detected: XX"
   - Verify the country code matches expectations

2. **Product not matched:**
   - Check category slugs are correct
   - Verify SKUs match exactly (case-insensitive)

3. **Caching issue:**
   - Clear all plugin transients
   - Clear object cache (if using Redis/Memcached)

4. **Another plugin interfering:**
   - Disable all other plugins temporarily
   - Test if restriction works
   - Re-enable plugins one by one to find conflict

---

## Still Have Questions?

### Documentation

- **Admin Guide:** `/docs/admin-guide.md` (step-by-step setup)
- **Compatibility Guide:** `/COMPAT-LAYER-GUIDE.md` (headless/blocks integration)
- **Technical Spec:** `/TECHNICAL-SPEC.md` (architecture details)

### Support

- **GitHub Issues:** [Report a bug or request a feature](https://github.com/yourusername/wc-conditional-intl-blocker/issues)
- **WordPress.org Forum:** [Community support](https://wordpress.org/support/plugin/wc-conditional-intl-blocker/)
- **Email:** your.email@example.com (Premium customers only)

### Contributing

Want to improve the plugin?
- Fork the repository
- Submit a pull request
- Report issues on GitHub

---

**Last Updated:** January 2025 | **Version:** 1.0.0