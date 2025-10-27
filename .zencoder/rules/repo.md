---
description: Repository Information Overview
alwaysApply: true
---

# WC-Conditional-International-Blocker Information

## Summary
A WordPress/WooCommerce plugin that blocks checkout for restricted products based on customer country. Designed to prevent international sales of specific products (e.g., services that are US-only) with full HPOS compatibility.

## Core Features
- **Country-based blocking**: Block purchases from non-US countries or Canada
- **Product targeting**: Target products by category slugs/names or SKU
- **Smart detection**: Uses shipping address, billing address, or geolocation
- **Mixed cart handling**: Block entire order or require item removal
- **Custom messaging**: Translatable messages with contact link shortcodes
- **Admin settings page**: Full WordPress Settings API integration with validation

## Technical Stack
- **Language**: PHP 7.4+ (WordPress/WooCommerce plugin)
- **Framework**: WordPress plugin architecture with namespaces
- **WooCommerce**: 8.0+ (tested up to 9.0)
- **Features**: HPOS-compatible, WooCommerce Blocks support, session-based geolocation

## File Structure
```
/includes/
  - class-plugin.php       # Main plugin orchestrator
  - class-settings.php     # Settings page with validation (COMPLETE)
  - class-targets.php      # Product targeting logic (COMPLETE)
  - class-rules.php        # Country blocking rules (COMPLETE)
  - class-checker.php      # Cart/checkout validation
  - class-notices.php      # Customer-facing notices
  - class-compat.php       # Third-party compatibility
  - class-blocks-integration.php  # WooCommerce Blocks support
  - helpers.php            # Utility functions
/assets/                   # CSS/JS for admin and frontend
/languages/               # Translation files (.pot)
```

## Key Implementation Details

### Settings (class-settings.php)
- **Defaults**: Block US-only, Always block Canada, Categories: SERVICE/EPUS
- **Validation**: ISO2 country codes, category slug normalization, SKU uppercase/unique
- **Messages**: Limited HTML (a, strong, em, br), shortcode support ([contact_url])
- **Admin notices**: Shows warnings for invalid data (countries, categories, URLs)

### Targeting (class-targets.php)
- **Caching**: 6-hour transients with MD5 cache keys for term ID lookups
- **Dual lookup**: Category by slug then name, case-insensitive SKU matching
- **Inheritance**: Variations automatically inherit parent categories
- **Cache invalidation**: Auto-clear when categories are edited

### Blocking Rules (class-rules.php)
- **Precedence**: Canada block → US-only → Additional countries → Allow
- **Detection priority**: Shipping → Billing → Geolocation → Unknown
- **Virtual products**: Use billing country instead of shipping
- **Privacy**: Session-based geolocation (not persisted to database)
- **Edge cases**: Unknown country soft warnings, mixed carts, AJAX validation

## Repository Status
Plugin is in **active development** with core functionality complete:
- ✅ Settings with validation and defaults
- ✅ Product targeting with caching
- ✅ Country blocking logic with edge cases
- ✅ Checker integration (complete)
- ✅ Customer-facing notices (complete)
- ✅ Compatibility layer (complete - Blocks, Store API, REST endpoint, fragments)
- ✅ PHPUnit test suite (59 tests)
- ✅ Manual testing guide (37 scenarios)