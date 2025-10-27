# Admin Guide - WC Conditional International Blocker

## 📖 Table of Contents

1. [Getting Started](#getting-started)
2. [Initial Configuration](#initial-configuration)
3. [Setting Up Product Categories](#setting-up-product-categories)
4. [Adding Specific SKUs](#adding-specific-skus)
5. [Customizing Messages](#customizing-messages)
6. [Mixed Cart Behavior Options](#mixed-cart-behavior-options)
7. [Advanced Settings](#advanced-settings)
8. [Testing Your Configuration](#testing-your-configuration)
9. [Troubleshooting](#troubleshooting)

---

## Getting Started

### Prerequisites

Before configuring the plugin, ensure you have:

- ✅ WordPress 6.6 or higher
- ✅ WooCommerce 8.0 or higher
- ✅ PHP 7.4 or higher
- ✅ Admin access with `manage_woocommerce` capability

### Accessing Settings

1. Log in to your WordPress admin dashboard
2. Navigate to **WooCommerce** → **Intl. Blocker**
3. You'll see the International Blocker Settings page

**Screenshot Placeholder:** `screenshot-01-menu-location.png`
```
[Screenshot showing: WordPress admin menu with WooCommerce expanded, 
highlighting "Intl. Blocker" menu item]
```

---

## Initial Configuration

### Default Settings

The plugin comes pre-configured with sensible defaults:

| Setting | Default Value | Description |
|---------|--------------|-------------|
| **Block all countries except US** | ✅ Enabled | Only US customers can purchase restricted items |
| **Always block Canada** | ✅ Enabled | Canada is blocked even if other settings allow it |
| **Target Categories** | `service, epus` | Categories to restrict |
| **Cart Behavior** | Block entire order | Prevent checkout when restricted items present |

**Screenshot Placeholder:** `screenshot-02-default-settings.png`
```
[Screenshot showing: Settings page with default configuration highlighted]
```

### Understanding Blocking Rules Priority

The plugin evaluates rules in this order:

```
1. Is customer from Canada? → BLOCK (if "Always block Canada" enabled)
2. Is "Block all except US" enabled? → BLOCK non-US
3. Is country in "Additional blocked countries"? → BLOCK
4. Otherwise → ALLOW
```

---

## Setting Up Product Categories

### Step 1: Create Your Restricted Categories

**Option A: Using Existing Categories**

If you already have categories like "Services" or "US-Only Products", skip to Step 2.

**Option B: Creating New Categories**

1. Go to **Products** → **Categories**
2. Create categories for restricted items:
   - **Name:** `SERVICE` (or "Services")
   - **Slug:** `service` (automatically generated, but verify)
   - Click **Add New Product Category**

3. Repeat for additional categories:
   - **Name:** `EPUS` (or "Export Prohibited US")
   - **Slug:** `epus`

**Screenshot Placeholder:** `screenshot-03-create-category.png`
```
[Screenshot showing: Products > Categories page with form to add new category,
highlighting Name and Slug fields]
```

**Important:** The plugin matches categories by **slug** first, then by **name** (case-insensitive).

### Step 2: Add Category Slugs to Plugin Settings

1. Navigate to **WooCommerce** → **Intl. Blocker**
2. Scroll to **Targets** section
3. Find **Target categories** field
4. Enter category slugs (comma-separated):
   ```
   service, epus, us-only-services
   ```

**Screenshot Placeholder:** `screenshot-04-target-categories.png`
```
[Screenshot showing: Target categories field with multiple slugs entered,
showing the tag-like input interface]
```

**Tips:**
- ✅ Use **slugs** (lowercase, hyphenated) for consistency
- ✅ You can also use category **names** (e.g., "Services")
- ✅ Both work, but slugs are more reliable
- ✅ Press Enter or comma to add multiple categories

### Step 3: Assign Products to Categories

1. Edit a product you want to restrict
2. In the **Product Categories** box (right sidebar):
   - Check the box next to `SERVICE` or `EPUS`
3. Click **Update**

**Screenshot Placeholder:** `screenshot-05-assign-category.png`
```
[Screenshot showing: Product edit page with Product Categories metabox,
showing "SERVICE" checkbox selected]
```

**For Variations:**
- Categories are inherited from the **parent product**
- You don't need to assign categories to individual variations
- All variations of a restricted parent product are automatically restricted

### Step 4: Verify Category Matching

To test if categories are correctly matched:

1. Add a restricted product to your cart
2. Change your shipping country to Canada (or any blocked country)
3. Go to the Cart page
4. You should see a warning notice:
   ```
   ⚠️ Some items in your cart cannot be shipped to your location.
   ```

**Screenshot Placeholder:** `screenshot-06-category-verification.png`
```
[Screenshot showing: Cart page with warning notice displayed]
```

---

## Adding Specific SKUs

### When to Use SKU Targeting

Use SKU targeting when:

- ✅ You have a small number of restricted products
- ✅ Products are in mixed categories (some restricted, some not)
- ✅ You want precise control without creating new categories
- ✅ Products are imported from external systems with specific SKUs

### Step 1: Ensure Products Have SKUs

1. Edit each product you want to restrict
2. In the **Product Data** panel:
   - Select **General** tab
   - Enter a unique **SKU** (e.g., `SVC-001`, `US-ONLY-123`)
3. Click **Update**

**Screenshot Placeholder:** `screenshot-07-product-sku.png`
```
[Screenshot showing: Product edit page, General tab, with SKU field highlighted
showing "SVC-001"]
```

**SKU Best Practices:**
- Use uppercase for consistency: `SVC-001` not `svc-001`
- Use alphanumeric characters and hyphens
- Keep SKUs unique across all products
- Document your SKU naming convention

### Step 2: Add SKUs to Plugin Settings

1. Navigate to **WooCommerce** → **Intl. Blocker**
2. Scroll to **Targets** section
3. Find **Target SKUs** textarea
4. Enter SKUs (one per line or comma-separated):

   ```
   SVC-001
   US-ONLY-123
   PREMIUM-SERVICE
   ```

   Or comma-separated:
   ```
   SVC-001, US-ONLY-123, PREMIUM-SERVICE
   ```

**Screenshot Placeholder:** `screenshot-08-target-skus.png`
```
[Screenshot showing: Target SKUs textarea with multiple SKUs entered,
one per line]
```

**Tips:**
- ✅ SKU matching is **case-insensitive** (`SVC-001` = `svc-001`)
- ✅ Leading/trailing spaces are automatically trimmed
- ✅ Empty lines are ignored
- ✅ Duplicate SKUs are automatically removed

### Step 3: Test SKU Matching

1. Add a product with a target SKU to your cart
2. Switch shipping country to a blocked country
3. Verify the restriction notice appears
4. Check that non-targeted SKUs are not restricted

---

## Customizing Messages

The plugin displays context-aware messages on different pages. You can customize all of them.

### Message Contexts

| Context | When Displayed | Default Audience |
|---------|---------------|------------------|
| **Product Page Notice** | On restricted product pages | Proactive warning |
| **Cart Notice** | Banner at top of cart | Informational |
| **Mini-cart Notice** | Mini-cart dropdown/widget | Quick alert |
| **Checkout Error** | Checkout validation failure | Blocking error |

### Step 1: Customize Checkout Error Message

This is the **most important** message as it blocks the order.

1. Go to **WooCommerce** → **Intl. Blocker**
2. Scroll to **Messages** section
3. Find **Checkout Error Message** field
4. Enter your custom message:

   ```html
   <strong>Sorry!</strong> Some items in your cart cannot be shipped to your location.
   Please remove restricted items or contact us for assistance.
   ```

**Screenshot Placeholder:** `screenshot-09-checkout-error-message.png`
```
[Screenshot showing: Messages section with Checkout Error Message field,
showing rich text editor with formatted message]
```

**Allowed HTML Tags:**
- `<strong>`, `<em>`, `<a>`, `<br>`
- Other tags will be stripped for security

### Step 2: Add Contact URL Shortcode

To dynamically insert your contact page URL:

1. Edit any message field
2. Use the `[contact_link]...[/contact_link]` shortcode:

   ```html
   Please [contact_link]contact us[/contact_link] for assistance.
   ```

3. In **Settings** section, set **Contact URL**:
   ```
   https://yoursite.com/contact
   ```

**Screenshot Placeholder:** `screenshot-10-contact-url.png`
```
[Screenshot showing: Settings section with Contact URL field highlighted,
showing example URL]
```

**Result:** `[contact_link]...[/contact_link]` will be replaced with a link:
```html
Please <a href="https://yoursite.com/contact" class="wc-cib-contact-link">contact us</a> for assistance.
```

### Step 3: Customize All Message Types

#### Product Page Notice
```html
⚠️ This item is only available for shipping within the United States 
(excluding Canada). [contact_link]Questions?[/contact_link]
```

#### Cart Notice
```html
<strong>Attention:</strong> Your cart contains items that cannot be shipped 
to certain locations. Please verify your shipping address at checkout.
```

#### Mini-cart Notice
```html
⚠️ Restricted items in cart. Cannot checkout to your location.
```

**Screenshot Placeholder:** `screenshot-11-all-messages.png`
```
[Screenshot showing: All four message fields with custom content entered]
```

### Message Variables

Currently supported shortcodes:

| Shortcode | Replaced With | Example |
|-----------|--------------|---------|
| `[contact_link]text[/contact_link]` | Contact page link with custom text | `<a href="/contact">text</a>` |
| `[cart_link]` | Link to cart page | `<a href="/cart">View Cart</a>` |

**Coming Soon:** `[country]`, `[restricted_count]`, `[item_names]`

---

## Mixed Cart Behavior Options

When a customer has **both restricted and unrestricted items** in their cart, you can choose how the plugin handles it.

### Option 1: Block Entire Order (Default)

**Setting:** `Cart Behavior` → `Block entire order`

**Behavior:**
- Customer **cannot checkout** at all
- Must remove all restricted items to proceed
- Strictest enforcement

**Use Case:**
- When compliance is critical
- Legal restrictions on specific products
- You want to prevent any confusion

**Screenshot Placeholder:** `screenshot-12-block-entire-order.png`
```
[Screenshot showing: Checkout page with error message preventing checkout,
cart contains both restricted and unrestricted items]
```

**Example:**
```
Cart:
- Widget (unrestricted) - $50
- Premium Service (restricted) - $100

Result: Cannot checkout to Canada
Message: "Please remove restricted items to continue."
```

### Option 2: Allow Removal of Restricted Items

**Setting:** `Cart Behavior` → `Allow checkout after removing restricted items`

**Behavior:**
- Shows a **"Remove Restricted Items"** button
- One-click removal of all restricted products
- Customer can then checkout with unrestricted items

**Use Case:**
- Mixed catalog (international + US-only)
- Better user experience
- Still enforces restrictions

**Screenshot Placeholder:** `screenshot-13-removal-button.png`
```
[Screenshot showing: Cart page with warning notice and 
"Remove Restricted Items" button prominently displayed]
```

**Example:**
```
Cart:
- Widget (unrestricted) - $50
- Premium Service (restricted) - $100

Customer clicks "Remove Restricted Items"
→ Premium Service removed
→ Cart now only has Widget ($50)
→ Checkout allowed
```

### Step-by-Step: Configure Cart Behavior

1. Go to **WooCommerce** → **Intl. Blocker**
2. Find **Mixed Cart Handling** section
3. Choose your option:
   - ☑️ **Block entire order** (strictest)
   - ☑️ **Allow checkout after removing restricted items** (flexible)
4. Click **Save Changes**

**Screenshot Placeholder:** `screenshot-14-mixed-cart-options.png`
```
[Screenshot showing: Mixed Cart Handling section with radio buttons
for the two options]
```

### Comparison Table

| Feature | Block Entire Order | Allow Removal |
|---------|-------------------|---------------|
| **Checkout Blocked** | ✅ Yes | ✅ Yes (initially) |
| **Removal Button** | ❌ No | ✅ Yes |
| **One-Click Removal** | ❌ Manual | ✅ Automatic |
| **Partial Order** | ❌ Not possible | ✅ Unrestricted items only |
| **Compliance** | 🔒 Maximum | ⚖️ Balanced |
| **UX** | ⚠️ Strictest | ✅ User-friendly |

---

## Advanced Settings

### Additional Blocked Countries

If you need to block countries beyond the default rules:

1. Go to **Blocking Rules** section
2. Find **Additional blocked countries** dropdown
3. Select countries to block (multi-select):
   - Hold `Ctrl` (Windows) or `Cmd` (Mac) to select multiple
   - Example: Add `GB`, `MX`, `FR`

**Screenshot Placeholder:** `screenshot-15-additional-countries.png`
```
[Screenshot showing: Additional blocked countries multi-select dropdown
with several countries selected]
```

**Use Cases:**
- Export restrictions to specific regions
- Temporarily block countries due to shipping issues
- Compliance with trade regulations

### Debug Mode

Enable logging to troubleshoot restriction issues:

1. Scroll to **Developer Settings** section
2. Check ☑️ **Enable Debug Mode**
3. Restrictions will be logged to your PHP error log

**Example Log Output:**
```
[2025-01-15 10:30:45] WC_CIB: Customer country detected: CA (via shipping address)
[2025-01-15 10:30:45] WC_CIB: Country CA is blocked (always block Canada rule)
[2025-01-15 10:30:45] WC_CIB: Product 123 matched target category: service
[2025-01-15 10:30:45] WC_CIB: Cart blocked with 1 restricted items
```

**Screenshot Placeholder:** `screenshot-16-debug-mode.png`
```
[Screenshot showing: Developer Settings section with Debug Mode checkbox enabled]
```

### Reset to Defaults

If your configuration isn't working or you want to start over:

1. Scroll to the bottom of the settings page
2. Click **Reset to Defaults** button
3. Confirm the action
4. All settings revert to plugin defaults

**⚠️ Warning:** This action cannot be undone!

**Screenshot Placeholder:** `screenshot-17-reset-button.png`
```
[Screenshot showing: Reset to Defaults button at bottom of settings page,
with warning message above it]
```

---

## Testing Your Configuration

### Test Checklist

Before going live, test each scenario:

#### ✅ Category Restrictions

- [ ] Add a product in target category to cart
- [ ] Change shipping country to Canada
- [ ] Verify warning appears on cart page
- [ ] Try to checkout → Should be blocked
- [ ] Change country to US → Should allow checkout

#### ✅ SKU Restrictions

- [ ] Add a product with target SKU to cart
- [ ] Change to blocked country
- [ ] Verify restriction applies
- [ ] Add product with non-target SKU
- [ ] Verify it's not restricted

#### ✅ Mixed Cart Behavior

- [ ] Add both restricted and unrestricted products
- [ ] Change to blocked country
- [ ] Verify correct behavior based on settings
- [ ] Test "Remove Restricted Items" button (if enabled)

#### ✅ Message Display

- [ ] Check product page notice on restricted items
- [ ] Verify cart notice displays correctly
- [ ] Test mini-cart warning in dropdown
- [ ] Confirm checkout error message shows

#### ✅ Country Detection

- [ ] Test with shipping address (primary)
- [ ] Test with only billing address
- [ ] Test virtual products (uses billing)
- [ ] Test with no address (geolocation fallback)

### Testing Tools

**1. Use WooCommerce Test Mode**

Enable test mode to simulate different countries without changing your account:

```php
// Add to wp-config.php temporarily
define( 'WC_CIB_TEST_COUNTRY', 'CA' );
```

**2. Browser Developer Tools**

Check for JavaScript errors in Console:
- Open DevTools (F12)
- Watch for errors when adding to cart
- Verify AJAX fragment updates work

**3. Check HPOS Compatibility**

If using High-Performance Order Storage:
- Go to **WooCommerce** → **Settings** → **Advanced** → **Features**
- Verify HPOS is enabled
- Test all scenarios with HPOS active

---

## Troubleshooting

### Common Issues and Solutions

#### ❓ Restrictions Not Applying

**Symptoms:** Customer can checkout despite being in blocked country

**Solutions:**

1. **Verify category slugs:**
   - Go to **Products** → **Categories**
   - Check exact slug matches what you entered in settings
   - Remember: `service` ≠ `services` (must match exactly)

2. **Check product assignment:**
   - Edit the product
   - Confirm category is checked in sidebar
   - For variations, check parent product

3. **Clear caches:**
   - WordPress object cache
   - Plugin transients: Delete transients starting with `wc_cib_term_ids_`
   - Browser cache

4. **Enable Debug Mode:**
   - Settings → Enable Debug Mode
   - Check error log for clues

#### ❓ Messages Not Displaying

**Symptoms:** No warnings shown on cart/checkout

**Solutions:**

1. **Check theme compatibility:**
   - Messages use standard WooCommerce hooks
   - Some custom themes may not implement these hooks
   - Try with a default theme (Storefront, Twenty Twenty-Three)

2. **Verify message content:**
   - Settings → Messages section
   - Ensure messages are not empty
   - Check for HTML errors

3. **JavaScript conflicts:**
   - Open browser console (F12)
   - Look for JavaScript errors
   - Disable other plugins temporarily

#### ❓ Canada Not Being Blocked

**Symptoms:** Canadian customers can checkout

**Solutions:**

1. **Verify "Always block Canada" is enabled:**
   - Settings → Blocking Rules
   - Checkbox should be checked ☑️

2. **Check country detection:**
   - Enable Debug Mode
   - Look for log line: `Customer country detected: CA`
   - If showing different country, address may be incorrect

3. **Customer address:**
   - Ask customer to verify they entered Canada (CA) as country
   - Check both shipping and billing addresses

#### ❓ Virtual Products Not Restricted

**Symptoms:** Virtual/downloadable products ignore restrictions

**Solutions:**

Virtual products use **billing address** instead of shipping:

1. Ensure customer has entered billing country
2. Check that billing address detection is working
3. Virtual products won't have shipping address

#### ❓ WooCommerce Blocks Not Working

**Symptoms:** Cart/Checkout blocks don't show restrictions

**Solutions:**

1. **Verify WooCommerce Blocks version:**
   - Requires WooCommerce 8.0+ with Blocks support
   - Update WooCommerce if needed

2. **Clear block cache:**
   - WooCommerce → Status → Tools
   - Click "Clear template cache"

3. **Check Store API:**
   - Plugin uses Store API for blocks
   - Ensure no security plugins are blocking REST API

#### ❓ Performance Issues

**Symptoms:** Slow cart page, long load times

**Solutions:**

1. **Check cache configuration:**
   - Transients should be enabled (default)
   - Verify 6-hour cache is working

2. **Reduce target categories:**
   - Too many categories = more queries
   - Use SKUs for small product sets instead

3. **Use object caching:**
   - Install Redis or Memcached
   - Improves transient performance

---

## Need Help?

### Support Resources

- **📖 Documentation:** [GitHub Repository](https://github.com/yourusername/wc-conditional-intl-blocker)
- **🐛 Bug Reports:** [GitHub Issues](https://github.com/yourusername/wc-conditional-intl-blocker/issues)
- **💬 Community Forum:** [WordPress.org Support](https://wordpress.org/support/plugin/wc-conditional-intl-blocker/)
- **📧 Email Support:** your.email@example.com (Premium customers)

### Before Contacting Support

Please provide:

1. WordPress version
2. WooCommerce version
3. PHP version
4. Active theme
5. List of active plugins
6. Debug log output (if enabled)
7. Steps to reproduce the issue
8. Screenshots demonstrating the problem

---

## Screenshots Reference

This guide references the following screenshots (to be created):

1. `screenshot-01-menu-location.png` - Admin menu location
2. `screenshot-02-default-settings.png` - Default settings overview
3. `screenshot-03-create-category.png` - Creating product categories
4. `screenshot-04-target-categories.png` - Target categories field
5. `screenshot-05-assign-category.png` - Assigning category to product
6. `screenshot-06-category-verification.png` - Cart warning notice
7. `screenshot-07-product-sku.png` - Product SKU field
8. `screenshot-08-target-skus.png` - Target SKUs textarea
9. `screenshot-09-checkout-error-message.png` - Checkout error customization
10. `screenshot-10-contact-url.png` - Contact URL setting
11. `screenshot-11-all-messages.png` - All message fields
12. `screenshot-12-block-entire-order.png` - Blocked checkout
13. `screenshot-13-removal-button.png` - Remove button interface
14. `screenshot-14-mixed-cart-options.png` - Mixed cart options
15. `screenshot-15-additional-countries.png` - Additional countries dropdown
16. `screenshot-16-debug-mode.png` - Debug mode setting
17. `screenshot-17-reset-button.png` - Reset to defaults button

---

**Last Updated:** January 2025 | **Version:** 1.0.0