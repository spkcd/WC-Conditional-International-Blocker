# Settings: Defaults, Copy, and Validation

## Overview
Comprehensive settings defaults and strict validation implementation for the WC Conditional International Blocker plugin.

---

## ✅ Defaults Implemented

### Blocking Rules
- **Block all except US**: `true` (yes)
- **Always block Canada**: `true` (yes)
- **Additional blocked countries**: `[]` (empty array)

### Target Configuration
- **Target categories**: `['SERVICE', 'EPUS']`
- **Target SKUs**: Empty string

### Behavior
- **Mixed cart mode**: `'block'` (Block entire order - Option A)

### Messages (Translatable)

#### Product Notice
```
"This service isn't available in your country. Please <a href="[contact_url]">contact us</a> to order."
```

#### Cart Banner
```
"One or more items can't be purchased for your country. Remove them or <a href="[contact_url]">contact us</a>."
```

#### Checkout Error
```
"Your cart includes items we cannot sell to your country. Please remove restricted items or <a href="[contact_url]">contact us</a>."
```

#### Contact URL
```
/contact/
```

---

## ✅ Strict Validation Implemented

### 1. Country Code Validation
- ✅ All country codes validated against WooCommerce's official country list
- ✅ Must be valid ISO 2-letter codes
- ✅ Invalid codes automatically removed
- ✅ Admin notice shown: *"Invalid country code(s) removed: XX, YY. Please use valid ISO 2-letter codes."*

**Implementation:**
```php
$valid_countries = array_keys( WC()->countries->get_countries() );
// Validate each country code
// Show admin notice for rejected codes
```

### 2. Category Validation & Normalization
- ✅ Categories resolved by slug first, then by name
- ✅ All categories normalized to slugs for consistency
- ✅ Unresolvable categories filtered out
- ✅ Admin warning shown: *"The following categories could not be found and were not saved: X, Y. Please check category names/slugs."*

**Implementation:**
```php
private function resolve_category_term( $input ) {
    // Try by slug first
    $term = get_term_by( 'slug', $input, 'product_cat' );
    // Fallback to name
    if ( ! $term ) {
        $term = get_term_by( 'name', $input, 'product_cat' );
    }
    return $term;
}
```

### 3. SKU Validation & Normalization
- ✅ All SKUs trimmed (whitespace removed)
- ✅ All SKUs converted to UPPERCASE
- ✅ Empty strings filtered out
- ✅ Duplicates automatically removed (unique only)
- ✅ Stored as comma-separated string

**Implementation:**
```php
$skus = wc_cib_parse_csv( $input['target_skus'] );
$skus = array_map( 'trim', $skus );
$skus = array_map( 'strtoupper', $skus );
$skus = array_filter( $skus ); // Remove empties
$skus = array_unique( $skus ); // De-duplicate
```

### 4. Message HTML Validation
- ✅ Limited HTML tags allowed: `a`, `strong`, `em`, `br`
- ✅ Allowed attributes for links: `href`, `title`, `class`
- ✅ All other HTML stripped via `wp_kses()`
- ✅ Empty messages replaced with defaults
- ✅ Admin warning shown: *"Message field 'X' cannot be empty. Default value restored."*

**Allowed HTML:**
```php
$allowed_html = array(
    'a'      => array(
        'href'  => array(),
        'title' => array(),
        'class' => array(),
    ),
    'strong' => array(),
    'em'     => array(),
    'br'     => array(),
);
```

### 5. Contact URL Validation
- ✅ Accepts relative paths (e.g., `/contact/`)
- ✅ Accepts absolute URLs (e.g., `https://example.com/contact`)
- ✅ Accepts mailto links (e.g., `mailto:support@example.com`)
- ✅ Invalid formats rejected with default fallback
- ✅ Admin warning shown: *"Invalid contact URL format. Default value restored. Use relative path (/contact/) or full URL (https://...)"*

**Implementation:**
```php
// Validate URL format
if ( 0 === strpos( $url, '/' ) || 
     0 === strpos( $url, 'http' ) || 
     0 === strpos( $url, 'mailto:' ) ) {
    $sanitized['contact_link_url'] = esc_url_raw( $url, array( 'http', 'https', 'mailto' ) );
} else {
    // Invalid - restore default
}
```

---

## Admin Notice Types

### Success Notices
- ✅ Settings saved successfully
- ✅ Settings reset to defaults

### Warning Notices
- ⚠️ Invalid country codes removed
- ⚠️ Categories not found and not saved
- ⚠️ Empty message fields restored to defaults
- ⚠️ Invalid contact URL restored to default

All notices display at the top of the settings page using WordPress Settings API's `add_settings_error()`.

---

## Shortcode Support in Messages

Messages support the following shortcodes:

- `[contact_url]` - Replaced with the configured contact URL
- `[cart_link]` - Generates link to cart page

Example usage in messages:
```html
<a href="[contact_url]">contact us</a>
```

---

## Cache Management

- ✅ All caches cleared automatically after settings save
- ✅ Uses `wc_cib_clear_all_caches()` helper function
- ✅ Ensures fresh data after configuration changes

---

## Files Modified

### `/includes/class-settings.php`
1. **Updated `get_defaults()` method** - New defaults and message copy
2. **Enhanced `sanitize_settings()` method** - Strict validation with admin notices
3. **Added `resolve_category_term()` private method** - Category validation helper

---

## Testing Checklist

- [ ] Save settings with valid data - should succeed
- [ ] Try invalid country codes (e.g., "ZZ", "ABC") - should show warning and remove them
- [ ] Try non-existent category names - should show warning and exclude them
- [ ] Enter SKUs with mixed case and spaces - should normalize to uppercase, trimmed
- [ ] Enter duplicate SKUs - should de-duplicate automatically
- [ ] Try to save empty message fields - should restore defaults with warning
- [ ] Enter message with script tags - should strip them (only a, strong, em, br allowed)
- [ ] Try invalid contact URL (e.g., "contact") - should show warning and restore default
- [ ] Try valid relative URL ("/help/") - should save correctly
- [ ] Try valid mailto URL ("mailto:help@site.com") - should save correctly
- [ ] Reset to defaults - should restore all default values

---

## Technical Notes

### Category Resolution Strategy
1. **First attempt**: Match by slug (case-sensitive)
2. **Second attempt**: Match by name (case-sensitive)
3. **Result**: Store as normalized slug or exclude if not found

This allows admins to enter either "SERVICE" (name) or "service" (slug) and both resolve to the same term.

### SKU Normalization Benefits
- Prevents duplicate entries (e.g., "ABC123" and "abc123")
- Simplifies comparison logic (always uppercase)
- Removes accidental whitespace issues
- Ensures data consistency across sessions

### Security Considerations
- All text fields sanitized with `sanitize_text_field()`
- URLs sanitized with `esc_url_raw()` with allowed protocols
- HTML content filtered with `wp_kses()` and strict allowlist
- Country codes validated against WooCommerce's official list
- Category terms validated through WordPress term API

---

## Related Documentation
- [SETTINGS-GUIDE.md](SETTINGS-GUIDE.md) - User-facing settings documentation
- [TECHNICAL-SPEC.md](TECHNICAL-SPEC.md) - Full technical specification
- [ADMIN-SETTINGS-UPDATE.md](ADMIN-SETTINGS-UPDATE.md) - Admin interface details