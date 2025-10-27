# Settings Guide - WC Conditional International Blocker

This document provides a comprehensive guide to configuring the WC Conditional International Blocker plugin through the admin interface.

## 📍 Accessing Settings

**Location**: WordPress Admin → **WooCommerce → Intl. Blocker**

**Alternative**: On the Plugins page, click **Settings** under the plugin name.

**Permissions**: Requires `manage_woocommerce` capability (typically Shop Manager or Administrator).

---

## 🎛️ Settings Sections

### 1. Blocking Rules

Define which countries are blocked from purchasing restricted items.

#### Block all countries except US
- **Type**: Checkbox
- **Default**: ✅ Checked (enabled)
- **Description**: When enabled, only United States customers can purchase restricted items. All other countries are blocked.
- **Use Case**: Simplest configuration for US-only products/services.

#### Always block Canada
- **Type**: Checkbox
- **Default**: ✅ Checked (enabled)
- **Description**: Canada will always be blocked, regardless of other settings. This works in combination with the US-only rule.
- **Use Case**: Common for products with specific Canada export/licensing restrictions.

#### Additional blocked countries
- **Type**: Multiselect dropdown (with search)
- **Default**: Empty
- **Description**: Select additional countries to block beyond the rules above. Uses WooCommerce's country list.
- **Features**:
  - Searchable dropdown (powered by SelectWoo/Select2)
  - Multiple selections allowed
  - Country names displayed in full (e.g., "United Kingdom", "Germany")
  - Stores ISO 2-letter codes internally (e.g., "GB", "DE")
- **Use Case**: Block specific countries while allowing others (e.g., block EU countries for GDPR reasons).

**Example Configuration**:
- ✅ Block all except US
- ✅ Always block Canada
- Additional: `["GB", "FR", "DE"]` (United Kingdom, France, Germany)

**Result**: Only US customers can purchase restricted items. Canada, UK, France, and Germany are always blocked.

---

### 2. Targets

Specify which products should be subject to blocking rules.

#### Target categories
- **Type**: Tag-like text input
- **Default**: `service,epus`
- **Description**: Enter category slugs or names separated by commas.
- **Features**:
  - Accepts both slugs and full category names
  - Auto-trims whitespace on blur
  - De-duplicates entries automatically
  - Shows **Resolved categories** below field with term IDs
  - Example display: `Service (ID: 42), EPUS (ID: 58)`
- **Input Examples**:
  ```
  service, epus
  service,epus,consultation
  Digital Products, Services
  ```
- **How It Works**:
  1. Plugin first tries to match by slug
  2. If no match, tries to match by category name
  3. Only matched categories are used for restriction checks
  4. Child products inherit parent category restrictions

**Best Practices**:
- Use slugs for consistency (slugs don't change with language)
- Check the "Resolved categories" output to verify matches
- If a category isn't resolving, check its slug in **Products → Categories**

#### Target SKUs
- **Type**: Textarea (CSV format)
- **Default**: Empty (optional)
- **Description**: Enter product SKUs separated by commas. Works in addition to category targeting.
- **Features**:
  - Automatically **trimmed** (removes whitespace)
  - Automatically **uppercased** (converts to UPPERCASE)
  - Automatically **de-duplicated** (removes duplicates on save)
  - Supports newlines and commas as separators
- **Input Example**:
  ```
  srv-001, srv-002, srv-003
  EPUS-BASIC
  consultation-premium, CONSULTATION-GOLD
  ```
- **Saved As**: `SRV-001,SRV-002,SRV-003,EPUS-BASIC,CONSULTATION-PREMIUM,CONSULTATION-GOLD`

**Use Case**: Target specific products that may not be in a category, or add extra precision to category rules.

---

### 3. Behavior

Configure how the plugin handles mixed carts (carts with both restricted and unrestricted items).

#### Mixed cart handling
- **Type**: Radio buttons (exclusive choice)
- **Options**:
  1. **Block entire order** (default)
     - Customer cannot proceed to checkout at all
     - Must manually remove restricted items from cart
     - Shows clear error message with removal instructions
     - Best for: Strict compliance scenarios
  
  2. **Require removal of restricted items**
     - Customer can view checkout page
     - Checkout is blocked until restricted items are removed
     - May auto-remove items on checkout attempt (requires Compat class implementation)
     - Best for: Better UX when allowing partial orders

**Example Scenario**:

Cart contents:
- T-shirt (unrestricted) - $20
- Consulting service (restricted) - $500

Customer location: Canada (blocked)

**With "Block entire order"**:
- Checkout button disabled
- Banner shown: "Remove restricted items to proceed"
- Customer must manually remove consulting service

**With "Require removal"**:
- Checkout page accessible
- Error at payment: "Please remove restricted items"
- Option for automatic removal (implementation-dependent)

---

### 4. Messages

Customize the text shown to customers when restrictions apply.

#### Product notice
- **Type**: Textarea
- **Default**: `"This service isn't available for your country. Please contact us to order."`
- **Where Shown**: On individual product pages for restricted products
- **Allowed HTML**: Basic formatting (uses `wp_kses_post()`)
- **Available Shortcodes**: `[contact_link]...[/contact_link]`
- **Example**:
  ```
  ⚠️ Shipping Restriction: This item ships to U.S. addresses only.
  Questions? [contact_link]Contact our team[/contact_link].
  ```

#### Cart banner
- **Type**: Textarea
- **Default**: `"One or more items can't be purchased for your country. Please remove them or [contact_link]contact us[/contact_link]."`
- **Where Shown**: At the top of the cart page (prominent banner)
- **Allowed HTML**: Basic formatting
- **Available Shortcodes**: `[contact_link]...[/contact_link]`
- **Example**:
  ```
  Some items in your cart are restricted for your location.
  Please remove them to continue, or [contact_link]reach out for assistance[/contact_link].
  ```

#### Checkout error
- **Type**: Textarea
- **Default**: `"Your cart includes items we cannot ship/sell to your country. Please remove restricted items or [contact_link]contact us[/contact_link]."`
- **Where Shown**: Blocks checkout form submission (shown as error notice)
- **Allowed HTML**: Basic formatting
- **Available Shortcodes**: `[contact_link]...[/contact_link]`
- **Example**:
  ```
  🚫 Checkout blocked: Your cart contains items not available in your region.
  Remove restricted items or [contact_link]contact support[/contact_link] for alternatives.
  ```

#### Contact link URL
- **Type**: Text input (URL field)
- **Default**: `/contact`
- **Description**: URL used when `[contact_link]` shortcode is used in messages above.
- **Supported Formats**:
  - Relative path: `/contact-us`, `/support`
  - Absolute URL: `https://example.com/contact`
  - Mailto link: `mailto:support@example.com`
  - Phone link: `tel:+1-555-123-4567`
- **Validation**: Uses `esc_url_raw()` for sanitization
- **Example Shortcode Usage**:
  ```
  [contact_link]Contact our sales team[/contact_link]
  ```
  Renders as:
  ```html
  <a href="/contact">Contact our sales team</a>
  ```

**Message Best Practices**:
- Keep messages friendly and helpful
- Always provide a contact option for exceptions
- Explain *why* the restriction exists (compliance, licensing, etc.)
- Use `[contact_link]` for consistent branding
- Test messages on mobile devices (keep them concise)

---

## 🔄 Reset to Defaults

**Location**: Bottom of settings page (below Save Settings button)

**Button**: Red secondary button labeled "Reset to Defaults"

**Behavior**:
1. Clicking shows JavaScript confirmation prompt:
   ```
   "Are you sure you want to reset all settings to defaults?
   This cannot be undone."
   ```
2. If confirmed, submits POST request to `admin-post.php`
3. Verifies nonce for security
4. Resets ALL settings to plugin defaults
5. Clears all caches (country detection, product restrictions)
6. Redirects back to settings page with success message

**Use Cases**:
- Undo complex configuration changes
- Start fresh after testing
- Restore after import/export gone wrong

**What Gets Reset**:
| Setting | Default Value |
|---------|---------------|
| Block all except US | ✅ Yes |
| Always block Canada | ✅ Yes |
| Additional blocked countries | (empty) |
| Target categories | `service,epus` |
| Target SKUs | (empty) |
| Mixed cart mode | Block entire order |
| Product notice | Default message |
| Cart banner | Default message |
| Checkout error | Default message |
| Contact link URL | `/contact` |

---

## 💾 Data Storage

**Option Key**: `wc_intl_blocker_settings`

**Storage Format**: Serialized array in `wp_options` table

**Sample Data Structure**:
```php
array(
    'block_all_except_us' => 'yes',
    'always_block_canada' => 'yes',
    'additional_blocked_countries' => array( 'GB', 'FR' ),
    'target_categories' => 'service,epus',
    'target_skus' => 'SRV-001,SRV-002',
    'mixed_cart_mode' => 'block',
    'msg_product_notice' => 'This service isn't available...',
    'msg_cart_banner' => 'One or more items...',
    'msg_checkout_error' => 'Your cart includes items...',
    'contact_link_url' => '/contact',
)
```

**Retrieval**:
```php
// Get all settings
$settings = \WCIntlBlocker\Settings::get_all();

// Get single setting
$blocked_countries = \WCIntlBlocker\Settings::get( 'additional_blocked_countries', array() );

// Update single setting
\WCIntlBlocker\Settings::update( 'contact_link_url', '/support' );
```

---

## 🔒 Security & Validation

### Nonces
- Save action: Uses WordPress Settings API nonces automatically
- Reset action: Uses custom nonce `wc_intl_blocker_reset_nonce`

### Sanitization
| Field | Sanitization Method |
|-------|---------------------|
| Checkboxes | `'yes'` or `'no'` (WooCommerce convention) |
| Multiselect countries | `array_map('sanitize_text_field')` |
| Category slugs | `sanitize_text_field()` |
| SKUs | `strtoupper()` + `array_unique()` |
| Messages | `wp_kses_post()` (allows safe HTML) |
| Contact URL | `esc_url_raw()` |

### Validation
- Empty required messages are replaced with defaults (shows warning)
- Invalid country codes are rejected (must be 2-letter ISO codes)
- Category slugs must match existing terms (verified on render)

---

## 🎨 UI/UX Features

### Modern Admin Styling
- **WooCommerce-inspired design** - Matches native WooCommerce settings aesthetic
- **Responsive layout** - Mobile-friendly (stacks on narrow screens)
- **Dark mode support** - Respects `prefers-color-scheme: dark`
- **Help text** - Contextual descriptions under each field
- **Visual feedback** - Success/error notices after save/reset

### Tag Input Enhancement
- Auto-formats on blur (adds spacing after commas)
- Shows resolved categories with term IDs
- Blue highlight box for resolved terms
- Placeholder text: `service, epus`

### Multiselect Enhancement
- Powered by SelectWoo (WooCommerce's Select2 fork)
- Search functionality (type to filter countries)
- Clear button for easy deselection
- Alphabetically sorted country list

### Reset Button Styling
- Red color to indicate destructive action
- Confirmation prompt prevents accidents
- Separated from Save button to avoid confusion

---

## 🧪 Testing Your Configuration

### Test Checklist

1. **Verify Country Detection**:
   - Add restricted product to cart
   - Go to checkout
   - Enter a blocked country in shipping/billing
   - Should see error message

2. **Verify Category Targeting**:
   - Check "Resolved categories" shows correct term IDs
   - Add product from that category to cart
   - Verify restriction applies

3. **Verify SKU Targeting**:
   - Add product with matching SKU to cart
   - Verify restriction applies
   - Check SKU matching is case-insensitive

4. **Test Mixed Cart**:
   - Add restricted + unrestricted products
   - Verify behavior matches selected mode

5. **Test Messages**:
   - Verify product notice on single product page
   - Verify cart banner when restricted items present
   - Verify checkout error blocks completion
   - Verify contact link URL works

6. **Test Reset**:
   - Change all settings
   - Click Reset to Defaults
   - Confirm all values restored

### Testing Tips
- Use VPN or browser dev tools to simulate different countries
- Test with guest checkout (no logged-in user)
- Test with multiple restricted items
- Check mobile responsive display
- Verify translations if using WPML/Polylang

---

## 🚀 Common Configurations

### Configuration 1: US-Only (Default)
```
✅ Block all except US
✅ Always block Canada
Additional countries: (none)
Categories: service,epus
```
**Result**: Only US customers can purchase service/epus category items.

---

### Configuration 2: North America Only
```
⬜ Block all except US
⬜ Always block Canada
Additional countries: (all except US, CA, MX)
Categories: service,epus
```
**Result**: US, Canada, and Mexico customers can purchase.

---

### Configuration 3: Block Specific Countries
```
⬜ Block all except US
⬜ Always block Canada
Additional countries: RU, CN, KP (Russia, China, North Korea)
Categories: software,digital-downloads
```
**Result**: All countries can purchase except Russia, China, North Korea.

---

### Configuration 4: SKU-Specific Restrictions
```
✅ Block all except US
✅ Always block Canada
Categories: (empty)
SKUs: CONSULT-PREMIUM,SVC-ENTERPRISE
```
**Result**: Only specific SKUs are restricted, not entire categories.

---

## 🐛 Troubleshooting

### Settings Not Saving
- **Check permissions**: User must have `manage_woocommerce` capability
- **Check PHP errors**: Enable `WP_DEBUG` in `wp-config.php`
- **Check browser console**: Look for JavaScript errors
- **Verify nonce**: Ensure form has valid nonce field

### Categories Not Resolving
- **Check slug**: Go to **Products → Categories** and verify exact slug
- **Check spelling**: Slugs are case-sensitive
- **Try name instead**: Plugin supports both slugs and names
- **Check term exists**: Ensure category actually exists in database

### Multiselect Not Working
- **Check SelectWoo loaded**: Verify `selectWoo` script is enqueued
- **Check JavaScript errors**: Open browser console for errors
- **Try disabling plugins**: Check for JavaScript conflicts
- **Clear browser cache**: Hard refresh the page

### Reset Button Not Working
- **Check JavaScript**: Confirm `admin.js` is loaded
- **Check nonce verification**: Look for POST errors in server logs
- **Check file permissions**: Ensure WordPress can write to database

### Messages Not Displaying
- **Check country detection**: Verify customer country is actually blocked
- **Check product targeting**: Verify product is in target category/SKU
- **Check template**: Some themes override WooCommerce templates
- **Check CSS**: Verify `.wc-cib-notice` styles are loaded

---

## 📞 Support & Documentation

- **Technical Specification**: See `TECHNICAL-SPEC.md` for algorithm details
- **Developer Guide**: See `README.md` for filters/actions
- **Code Standards**: Plugin follows WordPress Coding Standards (PHPCS)
- **Translations**: Use `.pot` file in `/languages` directory

---

**Last Updated**: 2024
**Plugin Version**: 1.0.0
**Minimum Requirements**: WordPress 5.8+, WooCommerce 8.0+, PHP 7.4+