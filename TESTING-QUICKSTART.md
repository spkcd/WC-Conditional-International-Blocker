# Testing Quick Start Guide

Get started with testing WC Conditional International Blocker in 5 minutes.

---

## 🚀 Quick Setup (3 Commands)

### 1. Install Dependencies

```bash
composer install
```

### 2. Setup WordPress Test Environment

```bash
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

**Parameters:**
- `wordpress_test` = Database name
- `root` = MySQL user
- `''` = MySQL password (empty for local dev)
- `localhost` = MySQL host
- `latest` = WordPress version

### 3. Run Tests

```bash
composer test
```

**Expected output:**
```
PHPUnit 9.5.x by Sebastian Bergmann and contributors.

....................................................... 59 / 59 (100%)

Time: 00:00:45, Memory: 128.00 MB

OK (59 tests, 180 assertions)
```

✅ **You're done!** All tests should pass.

---

## 📊 Quick Commands

```bash
# Run all tests
composer test

# Run specific test file
vendor/bin/phpunit tests/test-country-blocking.php

# Run specific test method
vendor/bin/phpunit --filter test_us_is_allowed

# Generate coverage report
composer test:coverage

# View coverage
open coverage/index.html
```

---

## 🧪 Write Your First Test

### Example: Test New Blocking Rule

1. **Create test file**: `tests/test-my-feature.php`

```php
<?php
namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

class Test_My_Feature extends WC_Intl_Blocker_Test_Case {

    public function test_my_blocking_rule() {
        // Arrange
        $product = $this->test_factory->create_service_product();
        $this->set_customer_shipping_country( 'CA' );
        
        // Act
        $this->add_product_to_cart( $product->get_id() );
        $rules  = Plugin::instance()->rules;
        $result = $rules->should_block_checkout();
        
        // Assert
        $this->assertTrue( $result['blocked'] );
    }
}
```

2. **Run your test**:

```bash
vendor/bin/phpunit tests/test-my-feature.php
```

3. **See it pass** ✅

---

## 🎯 Test Template

Copy-paste this template for new tests:

```php
<?php
namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

/**
 * Tests for [Feature Name]
 */
class Test_Feature_Name extends WC_Intl_Blocker_Test_Case {

    public function test_feature_description() {
        // Arrange: Set up test data
        $product = $this->test_factory->create_service_product();
        
        // Act: Perform action
        $result = Plugin::instance()->targets->product_matches_targets( $product );
        
        // Assert: Verify result
        $this->assertTrue( $result );
    }
}
```

---

## 🛠️ Common Test Patterns

### Test Country Blocking

```php
// Set country
$this->set_customer_shipping_country( 'CA' );

// Check if blocked
$this->assertCountryBlocked( 'CA', true );
```

### Test Product Targeting

```php
// Create product
$product = $this->test_factory->create_service_product();

// Check if matched
$targets = Plugin::instance()->targets;
$this->assertTrue( $targets->product_matches_targets( $product ) );
```

### Test Cart Restrictions

```php
// Add products
$this->add_product_to_cart( $service_product->get_id() );
$this->add_product_to_cart( $normal_product->get_id() );

// Check cart
$this->assertCartHasRestrictedProducts( true );
```

### Test Settings

```php
// Update setting
$this->set_setting( 'always_block_canada', 'no' );

// Verify
$this->assertEquals( 'no', $this->get_setting( 'always_block_canada' ) );
```

### Test HPOS

```php
// Enable HPOS
$this->enable_hpos();

// Run tests...

// Disable HPOS
$this->disable_hpos();
```

---

## 📋 Available Test Helpers

### Factory Methods

```php
// Categories
$this->test_factory->create_service_category();
$this->test_factory->create_epus_category();
$this->test_factory->create_default_category();

// Products
$this->test_factory->create_service_product();
$this->test_factory->create_epus_product();
$this->test_factory->create_normal_product();
$this->test_factory->create_product_with_sku( 'SKU123' );

// Variable products
$variable = $this->test_factory->create_service_variable_product();
$parent = $variable['parent'];
$variations = $variable['variations'];
```

### Settings Helpers

```php
$this->set_setting( $key, $value );
$this->get_setting( $key );
$this->reset_settings_to_defaults();
```

### Customer Helpers

```php
$this->set_customer_shipping_country( 'US' );
$this->set_customer_billing_country( 'CA' );
$this->clear_customer_country();
$customer = $this->create_customer_with_country( 'FR' );
```

### Cart Helpers

```php
$this->add_product_to_cart( $product_id, $quantity );
WC()->cart->empty_cart();
```

### Custom Assertions

```php
$this->assertCartHasRestrictedProducts( true );
$this->assertCountryBlocked( 'CA', true );
```

---

## 🔍 Debugging Tests

### Enable Debug Output

```php
public function test_debug_example() {
    $product = $this->test_factory->create_service_product();
    
    // Print product data
    var_dump( $product->get_id() );
    var_dump( $product->get_category_ids() );
    
    $result = Plugin::instance()->targets->product_matches_targets( $product );
    
    // Print result
    var_dump( $result );
    
    $this->assertTrue( $result );
}
```

### Check Plugin State

```php
// Print settings
var_dump( Settings::get_all() );

// Print cart contents
var_dump( WC()->cart->get_cart() );

// Print customer country
$rules = Plugin::instance()->rules;
var_dump( $rules->get_customer_country() );
```

### Use PHPUnit Options

```bash
# Verbose output
vendor/bin/phpunit --verbose

# Stop on failure
vendor/bin/phpunit --stop-on-failure

# Only show failures
vendor/bin/phpunit --no-coverage
```

---

## 🎓 Test-Driven Development (TDD) Workflow

### 1. Write Failing Test

```php
public function test_new_feature() {
    $result = Plugin::instance()->my_component->my_new_method();
    $this->assertTrue( $result );
}
```

Run: `composer test` → ❌ Fails (method doesn't exist)

### 2. Implement Minimum Code

```php
public function my_new_method() {
    return true; // Simplest implementation
}
```

Run: `composer test` → ✅ Passes

### 3. Refactor & Improve

```php
public function my_new_method() {
    // Real implementation
    return $this->some_logic();
}
```

Run: `composer test` → ✅ Still passes

---

## 📚 Manual Testing Checklist

After automated tests pass, run these manual checks:

### Critical Path (15 minutes)

- [ ] 1. Add SERVICE product to cart
- [ ] 2. Set shipping country to Canada
- [ ] 3. Navigate to cart - see banner
- [ ] 4. Navigate to checkout - see error
- [ ] 5. Change country to US
- [ ] 6. Checkout completes successfully

### Full Manual Suite (2-3 hours)

See `docs/testing.md` for complete scenarios:
- Product page notices
- Cart banner behavior
- Checkout blocking
- Mini-cart warnings
- Blocks checkout validation

---

## 🐛 Common Test Failures & Fixes

### "Class not found: WC_Unit_Test_Case"

**Fix**: Install WordPress test suite:
```bash
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
export WP_PHPUNIT__DIR=/tmp/wordpress-tests-lib
```

### "Database connection failed"

**Fix**: Check MySQL is running:
```bash
mysql -u root -p -e "SHOW DATABASES;"
```

### "Call to undefined function WC()"

**Fix**: WooCommerce not loaded. Check `tests/bootstrap.php`:
```php
require_once dirname( __DIR__ ) . '/vendor/woocommerce/woocommerce/woocommerce.php';
```

### Tests pass locally, fail in CI

**Fix**: Environment differences. Check:
- PHP version consistency
- MySQL version
- WordPress version
- Environment variables

---

## ✅ Daily Testing Routine

### Before Committing

```bash
# 1. Run tests
composer test

# 2. Check code style
composer phpcs

# 3. Auto-fix code style
composer phpcbf
```

### Before Pushing

```bash
# Full test suite with coverage
composer test:coverage

# Review coverage report
open coverage/index.html
```

### Before Releasing

1. Run automated tests: `composer test`
2. Generate coverage: `composer test:coverage`
3. Review coverage report (target: 80%+)
4. Execute manual test scenarios
5. Fill out test sign-off table in `docs/testing.md`

---

## 🎯 Test Coverage Goals

| Component | Current | Goal | Status |
|-----------|---------|------|--------|
| Rules | - | 95% | 🎯 Target |
| Targets | - | 95% | 🎯 Target |
| Settings | - | 90% | 🎯 Target |
| Checker | - | 85% | 🎯 Target |
| Notices | - | 70% | 🎯 Target |
| **Overall** | - | **80%** | 🎯 **Target** |

---

## 📖 More Resources

- **Comprehensive Guide**: `TEST-SUITE-SUMMARY.md`
- **Test Documentation**: `tests/README.md`
- **Manual Testing**: `docs/testing.md`
- **PHPUnit Docs**: https://phpunit.de/documentation.html

---

## 💡 Pro Tips

1. **Run specific tests during development**
   ```bash
   vendor/bin/phpunit --filter test_name_here
   ```

2. **Use `--stop-on-failure` to catch first error**
   ```bash
   vendor/bin/phpunit --stop-on-failure
   ```

3. **Generate coverage for specific class**
   ```bash
   vendor/bin/phpunit --coverage-filter includes/class-rules.php
   ```

4. **Write test names that describe the scenario**
   - ✅ Good: `test_canada_blocked_when_always_block_canada_enabled`
   - ❌ Bad: `test_canada_1`

5. **Keep tests fast**
   - Use factory methods (cached)
   - Don't sleep or wait
   - Mock external APIs

6. **Test one thing at a time**
   - Each test should have ONE assertion
   - If testing multiple scenarios, write multiple tests

---

## 🚀 You're Ready!

Start testing with:

```bash
composer test
```

Questions? Check:
1. `TEST-SUITE-SUMMARY.md` - Overview
2. `tests/README.md` - Detailed docs
3. `docs/testing.md` - Manual testing
4. Existing test files - Examples

**Happy Testing!** 🎉