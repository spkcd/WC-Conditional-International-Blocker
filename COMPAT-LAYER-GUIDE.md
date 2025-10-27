# Compatibility Layer Guide

## Overview

The WC Conditional International Blocker plugin includes a comprehensive compatibility layer (`class-compat.php`) that provides seamless integration with:

- **WooCommerce Blocks** (Cart & Checkout blocks)
- **Store API** validation for headless/decoupled themes
- **REST API** endpoint for real-time evaluation
- **Mini-cart fragments** for AJAX updates
- **HPOS** (High-Performance Order Storage)

---

## Table of Contents

1. [WooCommerce Blocks Integration](#woocommerce-blocks-integration)
2. [Store API Validation](#store-api-validation)
3. [REST API Endpoint](#rest-api-endpoint)
4. [Mini-Cart Fragment Updates](#mini-cart-fragment-updates)
5. [Headless/Decoupled Theme Integration](#headless-decoupled-theme-integration)
6. [Testing Guide](#testing-guide)
7. [Developer Hooks](#developer-hooks)

---

## WooCommerce Blocks Integration

### Overview

The plugin automatically detects and integrates with WooCommerce Blocks (Cart & Checkout blocks) without requiring any configuration.

### How It Works

When WooCommerce Blocks are active:

1. **Checkout Block**: Prevents order submission when restricted items are in cart
2. **Cart Block**: Shows warnings for restricted items
3. **Store API**: Validates cart items during checkout process

### Validation Flow

```
User clicks "Place Order" in Checkout Block
    ↓
Store API: woocommerce_store_api_checkout_update_order_from_request
    ↓
validate_store_api_checkout() evaluates cart
    ↓
If blocked: throws Exception with error message
    ↓
Checkout Block displays error to customer
```

### Example Error Message

When checkout is blocked, the customer sees:

```
❌ Some items in your cart cannot be purchased from your location. 
   Please remove them to proceed.
```

---

## Store API Validation

### Checkout Validation Hook

**Hook**: `woocommerce_store_api_checkout_update_order_from_request`

**Method**: `validate_store_api_checkout( $order, $request )`

**Purpose**: Blocks order creation when restrictions apply.

**Behavior**:
- Evaluates cart using `Checker::evaluate_cart()`
- If status is `'block'`, throws `Exception` with error message
- Fires action `wc_cib_store_api_checkout_blocked` for logging/tracking

**Example**:

```php
// Hook into Store API checkout block event
add_action( 'wc_cib_store_api_checkout_blocked', function( $country, $restricted_lines, $evaluation ) {
    error_log( sprintf( 
        'Blocked checkout for %s with %d items', 
        $country, 
        count( $restricted_lines ) 
    ) );
}, 10, 3 );
```

### Cart Item Validation Hook

**Hook**: `woocommerce_store_api_product_quantity_limit`

**Method**: `store_api_validate_cart_item( $limit, $cart_item, $cart_key )`

**Purpose**: Optionally limit quantities for restricted products.

**Behavior**:
- Checks if product is restricted for current customer
- Fires filter `wc_cib_store_api_quantity_limit` to modify limit
- Default: returns unchanged limit (restriction shown at checkout)

**Example - Prevent Adding Restricted Products**:

```php
add_filter( 'wc_cib_store_api_quantity_limit', function( $limit, $product, $cart_item ) {
    // Return 0 to prevent adding more restricted items
    return 0;
}, 10, 3 );
```

---

## REST API Endpoint

### Endpoint Details

**URL**: `GET /wp-json/wc-intl-blocker/v1/evaluate`

**Authentication**: None required (uses WooCommerce session)

**Purpose**: Provides real-time cart evaluation for headless/decoupled themes

### Response Format

```json
{
  "status": "block",
  "is_blocked": true,
  "country": {
    "code": "CA",
    "name": "Canada",
    "is_blocked": true
  },
  "restricted_items": [
    {
      "product_id": 123,
      "variation_id": 0,
      "name": "Premium Service Package",
      "quantity": 1,
      "sku": "SERV-001",
      "permalink": "https://example.com/product/premium-service"
    }
  ],
  "restricted_count": 1,
  "messages": {
    "checkout_error": "Sorry, you cannot complete this purchase from Canada.",
    "cart_notice": "Some items in your cart are not available in your location.",
    "minicart_notice": "Some items cannot be purchased from your location."
  },
  "settings": {
    "block_all_except_us": "yes",
    "always_block_canada": "yes",
    "mixed_cart_behavior": "block"
  },
  "timestamp": "2024-01-15 10:30:45"
}
```

### Response Fields

| Field | Type | Description |
|-------|------|-------------|
| `status` | string | `'block'` or `'ok'` |
| `is_blocked` | boolean | `true` if checkout is blocked |
| `country.code` | string | ISO2 country code (e.g., `'CA'`) |
| `country.name` | string | Full country name (e.g., `'Canada'`) |
| `country.is_blocked` | boolean | Whether country is in block list |
| `restricted_items` | array | List of restricted products in cart |
| `restricted_count` | integer | Number of restricted items |
| `messages` | object | Configured messages for different contexts |
| `settings` | object | Current plugin settings |
| `timestamp` | string | Current server time |

### Usage Examples

#### JavaScript (Fetch API)

```javascript
// Fetch evaluation status
fetch('/wp-json/wc-intl-blocker/v1/evaluate')
  .then(response => response.json())
  .then(data => {
    if (data.is_blocked) {
      console.log(`Checkout blocked: ${data.restricted_count} items`);
      console.log(`Country: ${data.country.name}`);
      
      // Display warning to customer
      showWarning(data.messages.cart_notice);
      
      // List restricted items
      data.restricted_items.forEach(item => {
        console.log(`- ${item.name} (SKU: ${item.sku})`);
      });
    }
  });
```

#### React Hook

```javascript
import { useEffect, useState } from 'react';

function useCartEvaluation() {
  const [evaluation, setEvaluation] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const fetchEvaluation = async () => {
      try {
        const response = await fetch('/wp-json/wc-intl-blocker/v1/evaluate');
        const data = await response.json();
        setEvaluation(data);
      } catch (error) {
        console.error('Failed to fetch evaluation:', error);
      } finally {
        setLoading(false);
      }
    };

    fetchEvaluation();
  }, []);

  return { evaluation, loading };
}

// Usage in component
function CheckoutButton() {
  const { evaluation, loading } = useCartEvaluation();

  if (loading) return <button disabled>Loading...</button>;

  if (evaluation?.is_blocked) {
    return (
      <div className="checkout-blocked">
        <p>{evaluation.messages.checkout_error}</p>
        <button disabled>Checkout Blocked</button>
      </div>
    );
  }

  return <button onClick={handleCheckout}>Proceed to Checkout</button>;
}
```

#### Vue.js Composable

```javascript
import { ref, onMounted } from 'vue';

export function useCartRestrictions() {
  const evaluation = ref(null);
  const loading = ref(true);

  const fetchEvaluation = async () => {
    try {
      const response = await fetch('/wp-json/wc-intl-blocker/v1/evaluate');
      evaluation.value = await response.json();
    } catch (error) {
      console.error('Evaluation failed:', error);
    } finally {
      loading.value = false;
    }
  };

  onMounted(fetchEvaluation);

  return {
    evaluation,
    loading,
    isBlocked: computed(() => evaluation.value?.is_blocked ?? false),
    restrictedCount: computed(() => evaluation.value?.restricted_count ?? 0)
  };
}
```

#### PHP (Server-Side)

```php
// Make request from PHP
$response = wp_remote_get( home_url( '/wp-json/wc-intl-blocker/v1/evaluate' ) );

if ( ! is_wp_error( $response ) ) {
    $body = wp_remote_retrieve_body( $response );
    $data = json_decode( $body, true );
    
    if ( $data['is_blocked'] ) {
        // Handle blocked status
        echo '<div class="woocommerce-error">' . esc_html( $data['messages']['cart_notice'] ) . '</div>';
    }
}
```

### Filtering Response Data

You can customize the response using the `wc_cib_rest_evaluate_response` filter:

```php
add_filter( 'wc_cib_rest_evaluate_response', function( $response_data, $evaluation, $request ) {
    // Add custom data
    $response_data['custom_field'] = 'custom_value';
    
    // Add geolocation confidence score
    $response_data['geo_confidence'] = 0.85;
    
    // Remove sensitive settings
    unset( $response_data['settings'] );
    
    return $response_data;
}, 10, 3 );
```

---

## Mini-Cart Fragment Updates

### Overview

The plugin provides AJAX fragment updates for mini-cart widgets, ensuring real-time restriction warnings appear when products are added to cart.

### Fragments Provided

The `add_cart_fragments()` method adds the following fragments:

| Fragment Key | Type | Description |
|--------------|------|-------------|
| `wc_cib_cart_blocked` | boolean | `true` if cart is blocked |
| `wc_cib_country` | string | Customer's country code |
| `wc_cib_restricted_count` | integer | Number of restricted items |
| `.wc-cib-minicart-fragment` | HTML | Warning message markup |

### JavaScript Usage

```javascript
// Access fragments after cart update
jQuery(document.body).on('wc_fragments_refreshed', function() {
  const isBlocked = window.wc_cart_fragments?.wc_cib_cart_blocked || false;
  const country = window.wc_cart_fragments?.wc_cib_country || '';
  const restrictedCount = window.wc_cart_fragments?.wc_cib_restricted_count || 0;

  if (isBlocked) {
    console.log(`Cart blocked: ${restrictedCount} items restricted in ${country}`);
  }
});
```

### HTML Markup

The fragment HTML includes:

```html
<div class="wc-cib-minicart-fragment woocommerce-warning" role="alert" aria-live="polite">
  <strong>Checkout Restricted</strong>
  <p>Some items in your cart cannot be purchased from your location.</p>
  <small>2 restricted items in cart.</small>
</div>
```

**Accessibility Features**:
- `role="alert"` for screen readers
- `aria-live="polite"` for dynamic updates
- Semantic HTML structure

### Theme Integration

To display the mini-cart warning, add this to your mini-cart template:

```php
<!-- In your theme's mini-cart widget -->
<div class="widget_shopping_cart_content">
    <?php woocommerce_mini_cart(); ?>
    
    <!-- Add this placeholder for restriction warning -->
    <div class="wc-cib-minicart-fragment"></div>
</div>
```

The placeholder will be automatically populated via AJAX when cart changes.

---

## Headless/Decoupled Theme Integration

### Overview

For headless WordPress setups (e.g., Next.js, Gatsby, Nuxt), use the REST API endpoint to retrieve evaluation status.

### Architecture

```
Frontend (React/Vue/etc.)
    ↓ HTTP GET
/wp-json/wc-intl-blocker/v1/evaluate
    ↓
WordPress REST API
    ↓
Compat::rest_evaluate_cart()
    ↓
Checker::evaluate_cart()
    ↓
JSON Response
    ↓
Frontend renders warnings/blocks checkout
```

### Next.js Example

```typescript
// lib/cart-evaluation.ts
export interface CartEvaluation {
  status: 'block' | 'ok';
  is_blocked: boolean;
  country: {
    code: string;
    name: string;
    is_blocked: boolean;
  };
  restricted_items: Array<{
    product_id: number;
    name: string;
    sku: string;
  }>;
  restricted_count: number;
  messages: {
    checkout_error: string;
    cart_notice: string;
  };
}

export async function fetchCartEvaluation(): Promise<CartEvaluation> {
  const res = await fetch(`${process.env.NEXT_PUBLIC_WP_URL}/wp-json/wc-intl-blocker/v1/evaluate`, {
    credentials: 'include', // Important: include cookies for session
  });
  
  if (!res.ok) {
    throw new Error('Failed to fetch evaluation');
  }
  
  return res.json();
}
```

```typescript
// components/CheckoutGuard.tsx
import { useQuery } from '@tanstack/react-query';
import { fetchCartEvaluation } from '@/lib/cart-evaluation';

export function CheckoutGuard({ children }: { children: React.ReactNode }) {
  const { data: evaluation, isLoading } = useQuery({
    queryKey: ['cart-evaluation'],
    queryFn: fetchCartEvaluation,
  });

  if (isLoading) {
    return <LoadingSpinner />;
  }

  if (evaluation?.is_blocked) {
    return (
      <div className="checkout-blocked">
        <AlertCircle className="icon" />
        <h3>Checkout Not Available</h3>
        <p>{evaluation.messages.checkout_error}</p>
        
        <div className="restricted-items">
          <h4>Restricted Items ({evaluation.restricted_count})</h4>
          <ul>
            {evaluation.restricted_items.map(item => (
              <li key={item.product_id}>
                {item.name} <span className="sku">({item.sku})</span>
              </li>
            ))}
          </ul>
        </div>
      </div>
    );
  }

  return <>{children}</>;
}
```

### Gatsby Example

```javascript
// src/hooks/useCartEvaluation.js
import { useState, useEffect } from 'react';

export function useCartEvaluation() {
  const [evaluation, setEvaluation] = useState(null);
  const [error, setError] = useState(null);

  useEffect(() => {
    fetch(`${process.env.GATSBY_WP_URL}/wp-json/wc-intl-blocker/v1/evaluate`, {
      credentials: 'include',
    })
      .then(res => res.json())
      .then(setEvaluation)
      .catch(setError);
  }, []);

  return { evaluation, error };
}
```

---

## Testing Guide

### Manual Testing

#### 1. Test WooCommerce Blocks Checkout

**Setup**:
1. Activate WooCommerce Blocks
2. Create page with Checkout Block
3. Add restricted product to cart (e.g., SERVICE category)
4. Change country to Canada (or other blocked country)

**Expected Result**:
- Checkout Block displays error: "Some items in your cart cannot be purchased from your location"
- "Place Order" button is disabled or shows error on click

#### 2. Test REST API Endpoint

**Test Request**:

```bash
curl -X GET 'https://your-site.com/wp-json/wc-intl-blocker/v1/evaluate' \
  -H 'Cookie: wordpress_logged_in_xxx=...' \
  -H 'Accept: application/json'
```

**Expected Response** (when blocked):

```json
{
  "status": "block",
  "is_blocked": true,
  "country": {
    "code": "CA",
    "name": "Canada",
    "is_blocked": true
  },
  "restricted_items": [...],
  "restricted_count": 1
}
```

#### 3. Test Mini-Cart Fragments

**Setup**:
1. Open site in browser
2. Open browser console
3. Add restricted product to cart via AJAX (click "Add to Cart")

**Expected Console Output**:

```javascript
console.log(window.wc_cart_fragments);
// Output:
{
  wc_cib_cart_blocked: true,
  wc_cib_country: "CA",
  wc_cib_restricted_count: 1,
  ".wc-cib-minicart-fragment": "<div class='wc-cib-minicart-fragment'>...</div>"
}
```

**Expected UI**:
- Mini-cart widget shows warning message
- Warning updates in real-time after adding/removing items

### Automated Testing

Add to your PHPUnit test suite:

```php
/**
 * Test REST API endpoint.
 */
public function test_rest_api_evaluate_endpoint() {
    // Create restricted product.
    $product = $this->test_factory->create_service_product();
    
    // Add to cart.
    WC()->cart->add_to_cart( $product->get_id() );
    
    // Set customer to Canada.
    WC()->customer->set_billing_country( 'CA' );
    WC()->customer->set_shipping_country( 'CA' );
    
    // Make REST request.
    $request = new \WP_REST_Request( 'GET', '/wc-intl-blocker/v1/evaluate' );
    $response = rest_do_request( $request );
    
    // Assert response.
    $this->assertEquals( 200, $response->get_status() );
    
    $data = $response->get_data();
    $this->assertEquals( 'block', $data['status'] );
    $this->assertTrue( $data['is_blocked'] );
    $this->assertEquals( 'CA', $data['country']['code'] );
    $this->assertEquals( 1, $data['restricted_count'] );
}

/**
 * Test Store API checkout validation.
 */
public function test_store_api_checkout_validation() {
    // Create restricted product.
    $product = $this->test_factory->create_service_product();
    WC()->cart->add_to_cart( $product->get_id() );
    
    // Set customer to Canada.
    WC()->customer->set_billing_country( 'CA' );
    
    // Create order.
    $order = wc_create_order();
    
    // Simulate Store API checkout.
    $request = new \WP_REST_Request();
    
    $compat = new Compat( Plugin::instance()->checker );
    
    // Should throw exception.
    $this->expectException( \Exception::class );
    $compat->validate_store_api_checkout( $order, $request );
}
```

---

## Developer Hooks

### Actions

#### `wc_cib_store_api_checkout_blocked`

Fires when Store API checkout is blocked.

**Parameters**:
- `string $country` - Country code
- `array $restricted_lines` - Restricted cart items
- `array $evaluation` - Full evaluation result

**Example**:

```php
add_action( 'wc_cib_store_api_checkout_blocked', function( $country, $restricted_lines, $evaluation ) {
    // Log to external service
    error_log( sprintf( 'Blocked: %s (%d items)', $country, count( $restricted_lines ) ) );
    
    // Send analytics event
    if ( function_exists( 'send_analytics_event' ) ) {
        send_analytics_event( 'checkout_blocked', [
            'country' => $country,
            'item_count' => count( $restricted_lines ),
        ] );
    }
}, 10, 3 );
```

### Filters

#### `wc_cib_store_api_quantity_limit`

Filters quantity limit for restricted products in Store API.

**Parameters**:
- `int $limit` - Current quantity limit
- `\WC_Product $product` - Product object
- `array $cart_item` - Cart item data

**Example**:

```php
// Prevent adding restricted products entirely
add_filter( 'wc_cib_store_api_quantity_limit', function( $limit, $product, $cart_item ) {
    return 0; // Don't allow adding more
}, 10, 3 );
```

#### `wc_cib_rest_evaluate_response`

Filters REST API evaluation response data.

**Parameters**:
- `array $response_data` - Response data
- `array $evaluation` - Evaluation result
- `\WP_REST_Request $request` - Request object

**Example**:

```php
add_filter( 'wc_cib_rest_evaluate_response', function( $response_data, $evaluation, $request ) {
    // Add custom metadata
    $response_data['custom_data'] = [
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
    ];
    
    return $response_data;
}, 10, 3 );
```

---

## Troubleshooting

### Issue: REST API Returns 503 Error

**Cause**: Cart not initialized for the session.

**Solution**: Ensure cookies are sent with request:

```javascript
fetch('/wp-json/wc-intl-blocker/v1/evaluate', {
  credentials: 'include', // Include cookies
})
```

### Issue: Store API Validation Not Working

**Cause**: WooCommerce Blocks not active or outdated version.

**Solution**:
1. Ensure WooCommerce 8.0+ is installed
2. Verify Blocks are enabled in WooCommerce > Settings
3. Check for JavaScript errors in browser console

### Issue: Mini-Cart Fragment Not Updating

**Cause**: Theme doesn't have fragment placeholder.

**Solution**: Add placeholder to mini-cart template:

```php
<div class="wc-cib-minicart-fragment"></div>
```

---

## Summary

The compatibility layer provides:

✅ **WooCommerce Blocks** - Full Cart & Checkout block support  
✅ **Store API** - Validation hooks for headless checkout  
✅ **REST API** - Read-only endpoint for evaluation status  
✅ **Mini-Cart** - AJAX fragment updates with accessibility  
✅ **HPOS** - High-Performance Order Storage compatible  
✅ **Developer Hooks** - Extensible actions and filters  

For additional support, see:
- [Testing Quickstart](TESTING-QUICKSTART.md)
- [Technical Specification](TECHNICAL-SPEC.md)
- [Implementation Summary](IMPLEMENTATION-SUMMARY.md)