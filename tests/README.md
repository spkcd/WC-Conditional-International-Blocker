# WC Conditional International Blocker - Test Suite

PHPUnit tests for the WC Conditional International Blocker WordPress plugin.

---

## Requirements

- PHP 7.4 or higher
- Composer
- WordPress test suite
- WooCommerce test suite

---

## Installation

### 1. Install Dependencies

```bash
composer install
```

### 2. Setup WordPress Test Suite

Install the WordPress testing library:

```bash
bash bin/install-wp-tests.sh wordpress_test root '' localhost latest
```

**Parameters:**
- `wordpress_test` - Database name
- `root` - Database user
- `''` - Database password (empty for local)
- `localhost` - Database host
- `latest` - WordPress version (or specific version like `6.4`)

### 3. Configure Environment

Set the `WP_PHPUNIT__DIR` environment variable:

```bash
export WP_PHPUNIT__DIR=/tmp/wordpress-tests-lib
```

Or create a `.env` file in the plugin root:

```
WP_PHPUNIT__DIR=/tmp/wordpress-tests-lib
```

---

## Running Tests

### Run All Tests

```bash
composer test
```

Or directly with PHPUnit:

```bash
vendor/bin/phpunit
```

### Run Specific Test File

```bash
vendor/bin/phpunit tests/test-country-blocking.php
```

### Run Specific Test Method

```bash
vendor/bin/phpunit --filter test_us_is_allowed
```

### Run Tests with Coverage

```bash
vendor/bin/phpunit --coverage-html coverage/
```

Then open `coverage/index.html` in your browser.

---

## Test Structure

```
tests/
├── bootstrap.php                          # Test bootstrap file
├── framework/                             # Test framework classes
│   ├── class-wc-intl-blocker-test-case.php   # Base test case
│   └── class-test-data-factory.php           # Test data factory
├── test-country-blocking.php              # Country blocking tests
├── test-product-targeting.php             # Product targeting tests
├── test-mixed-cart.php                    # Mixed cart behavior tests
├── test-virtual-products.php              # Virtual product tests
├── test-settings.php                      # Settings validation tests
└── test-hpos.php                          # HPOS compatibility tests
```

---

## Test Coverage

### Country Blocking (`test-country-blocking.php`)

Tests country blocking logic with various settings:
- ✅ US allowed by default
- ✅ Canada blocked by default
- ✅ "Block all except US" functionality
- ✅ Additional blocked countries
- ✅ Blocking precedence order
- ✅ Unknown country handling (soft warning)

### Product Targeting (`test-product-targeting.php`)

Tests product matching by category and SKU:
- ✅ Category-based targeting (SERVICE, EPUS)
- ✅ SKU-based targeting (case-insensitive)
- ✅ Product variation inheritance
- ✅ Mixed cart detection
- ✅ Category resolution (slug vs name)

### Mixed Cart (`test-mixed-cart.php`)

Tests cart with restricted and unrestricted items:
- ✅ Mixed cart blocks in "block" mode
- ✅ Cart with only normal products
- ✅ Multiple restricted items
- ✅ Restricted items in allowed country
- ✅ Empty cart handling
- ✅ Variable product restrictions

### Virtual Products (`test-virtual-products.php`)

Tests country detection for virtual/downloadable products:
- ✅ Virtual products use billing country
- ✅ Physical products use shipping country
- ✅ All-virtual cart uses billing
- ✅ Mixed virtual/physical uses shipping
- ✅ Fallback behavior when billing empty

### Settings (`test-settings.php`)

Tests settings validation and persistence:
- ✅ Default settings correctness
- ✅ Settings persistence
- ✅ SKU sanitization (uppercase, trim, unique)
- ✅ Country code validation (ISO 2-letter)
- ✅ Category validation and normalization
- ✅ HTML sanitization in messages
- ✅ Empty message restoration
- ✅ Contact URL validation
- ✅ Mixed cart mode validation

### HPOS Compatibility (`test-hpos.php`)

Tests High-Performance Order Storage compatibility:
- ✅ Plugin functionality with HPOS enabled
- ✅ Plugin functionality with HPOS disabled
- ✅ Country detection in both modes
- ✅ Product targeting in both modes
- ✅ Cart operations in both modes
- ✅ Customer data access
- ✅ Variations and virtual products

---

## Test Data Factory

The `Test_Data_Factory` class provides methods to create test data:

### Categories

```php
$service_cat_id = $this->test_factory->create_service_category();
$epus_cat_id    = $this->test_factory->create_epus_category();
$default_cat_id = $this->test_factory->create_default_category();
```

### Products

```php
// Simple product in SERVICE category
$product = $this->test_factory->create_service_product();

// Simple product in EPUS category
$product = $this->test_factory->create_epus_product();

// Normal (unrestricted) product
$product = $this->test_factory->create_normal_product();

// Product with specific SKU
$product = $this->test_factory->create_product_with_sku( 'TEST-SKU-001' );

// Variable product with variations
$variable_data = $this->test_factory->create_service_variable_product();
$parent        = $variable_data['parent'];
$variations    = $variable_data['variations'];
```

---

## Base Test Case

All tests extend `WC_Intl_Blocker_Test_Case` which provides:

### Setup/Teardown

- Resets settings to defaults before each test
- Clears cart before each test
- Clears all caches after each test

### Helper Methods

```php
// Settings
$this->set_setting( 'always_block_canada', 'no' );
$value = $this->get_setting( 'always_block_canada' );
$this->reset_settings_to_defaults();

// HPOS
$this->enable_hpos();
$this->disable_hpos();

// Customer Country
$this->set_customer_shipping_country( 'CA' );
$this->set_customer_billing_country( 'US' );
$this->clear_customer_country();

// Cart
$this->add_product_to_cart( $product_id, $quantity );

// Assertions
$this->assertCartHasRestrictedProducts( true );
$this->assertCountryBlocked( 'CA', true );
```

---

## Writing New Tests

### Example Test

```php
<?php
namespace WCIntlBlocker\Tests;

use WCIntlBlocker\Plugin;

class Test_My_Feature extends WC_Intl_Blocker_Test_Case {

    public function test_my_feature() {
        // Arrange
        $product = $this->test_factory->create_service_product();
        $this->set_customer_shipping_country( 'CA' );
        
        // Act
        $this->add_product_to_cart( $product->get_id() );
        $rules  = Plugin::instance()->rules;
        $result = $rules->should_block_checkout();
        
        // Assert
        $this->assertTrue( $result['blocked'] );
        $this->assertEquals( 'hard', $result['type'] );
    }
}
```

### Best Practices

1. **Follow AAA Pattern**: Arrange, Act, Assert
2. **One assertion per test**: Test one thing at a time
3. **Use descriptive names**: `test_canada_is_blocked_by_default`
4. **Clean up after yourself**: Use tearDown or factory cleanup
5. **Don't depend on other tests**: Each test should be independent
6. **Use assertions**: Don't just check for exceptions
7. **Test edge cases**: Empty values, null, invalid input

---

## Continuous Integration

### GitHub Actions Example

Create `.github/workflows/tests.yml`:

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    
    services:
      mysql:
        image: mysql:5.7
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: wordpress_test
        ports:
          - 3306:3306
        options: --health-cmd="mysqladmin ping" --health-interval=10s --health-timeout=5s --health-retries=3
    
    steps:
      - uses: actions/checkout@v2
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '7.4'
          extensions: mysqli
          coverage: xdebug
      
      - name: Install dependencies
        run: composer install
      
      - name: Install WordPress tests
        run: bash bin/install-wp-tests.sh wordpress_test root root 127.0.0.1 latest
      
      - name: Run tests
        run: vendor/bin/phpunit
      
      - name: Upload coverage
        uses: codecov/codecov-action@v2
        with:
          files: ./coverage.xml
```

---

## Troubleshooting

### "Class not found" Errors

**Solution**: Ensure bootstrap is loading correctly:

```php
require_once dirname( __DIR__ ) . '/vendor/autoload.php';
```

### Database Connection Errors

**Solution**: Check database credentials in `install-wp-tests.sh`:

```bash
bash bin/install-wp-tests.sh wordpress_test root 'your_password' localhost latest
```

### "WooCommerce not loaded" Errors

**Solution**: Ensure WooCommerce is in vendor directory or installed globally:

```bash
composer require --dev woocommerce/woocommerce
```

### Test Isolation Issues

**Solution**: Ensure tearDown is resetting state:

```php
public function tearDown(): void {
    $this->reset_settings_to_defaults();
    WC()->cart->empty_cart();
    parent::tearDown();
}
```

### Timeout Issues

**Solution**: Increase PHPUnit timeout in `phpunit.xml.dist`:

```xml
<phpunit
    processTimeout="120"
    timeoutForLargeTests="60"
>
```

---

## Code Coverage

### Generate Coverage Report

```bash
vendor/bin/phpunit --coverage-html coverage/
```

### View Coverage

Open `coverage/index.html` in browser.

### Coverage Goals

- **Overall**: 80%+
- **Critical classes** (Rules, Targets): 95%+
- **Settings**: 90%+
- **Notices**: 70%+ (UI-dependent)

---

## Performance Testing

### Benchmark Tests

```bash
vendor/bin/phpunit --group benchmark
```

### Profile Memory Usage

```bash
php -d memory_limit=256M vendor/bin/phpunit
```

---

## Resources

- [WordPress Testing Handbook](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/)
- [WooCommerce Testing Guide](https://github.com/woocommerce/woocommerce/tree/trunk/tests)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [WP Mock Documentation](https://wp-mock.gitbook.io/)

---

## Contributing

When adding new features:

1. Write tests first (TDD approach)
2. Ensure all tests pass
3. Maintain coverage above 80%
4. Document test scenarios in `/docs/testing.md`
5. Update this README if adding new test categories

---

## Support

For issues with tests:

1. Check troubleshooting section above
2. Review error messages carefully
3. Check WordPress/WooCommerce version compatibility
4. Open an issue with full error output

---

**Last Updated**: [Date]  
**Maintained By**: WC Conditional International Blocker Team