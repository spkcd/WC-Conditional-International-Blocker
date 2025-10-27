# Compatibility Layer - Quick Start Guide

## 5-Minute Integration Guide

### For Traditional WordPress Themes

#### 1. Add Mini-Cart Warning Fragment

```php
// In your theme's mini-cart widget (e.g., header.php)
<div class="widget_shopping_cart_content">
    <?php woocommerce_mini_cart(); ?>
    
    <!-- This div will be auto-populated via AJAX -->
    <div class="wc-cib-minicart-fragment"></div>
</div>
```

#### 2. Access Fragment Data in JavaScript

```javascript
// After cart updates
jQuery(document.body).on('wc_fragments_refreshed', function() {
  const fragments = window.wc_cart_fragments || {};
  
  if (fragments.wc_cib_cart_blocked) {
    console.log(`Cart blocked in ${fragments.wc_cib_country}`);
    console.log(`${fragments.wc_cib_restricted_count} items restricted`);
  }
});
```

---

### For Headless / Decoupled Themes

#### 1. Test REST Endpoint

```bash
curl -X GET 'https://your-site.com/wp-json/wc-intl-blocker/v1/evaluate' \
  -H 'Accept: application/json'
```

#### 2. React Integration (3 steps)

```typescript
// Step 1: Create hook
import { useQuery } from '@tanstack/react-query';

function useCartRestrictions() {
  return useQuery({
    queryKey: ['cart-restrictions'],
    queryFn: async () => {
      const res = await fetch('/wp-json/wc-intl-blocker/v1/evaluate', {
        credentials: 'include', // IMPORTANT: Include session cookies
      });
      return res.json();
    },
  });
}

// Step 2: Use in component
function CheckoutButton() {
  const { data } = useCartRestrictions();
  
  if (data?.is_blocked) {
    return <button disabled>Checkout Blocked</button>;
  }
  
  return <button>Proceed to Checkout</button>;
}

// Step 3: Show restricted items
function RestrictedItemsList() {
  const { data } = useCartRestrictions();
  
  if (!data?.restricted_items?.length) return null;
  
  return (
    <div className="restricted-items-alert">
      <h4>Cannot Ship to {data.country.name}</h4>
      <ul>
        {data.restricted_items.map(item => (
          <li key={item.product_id}>{item.name}</li>
        ))}
      </ul>
    </div>
  );
}
```

---

### For WooCommerce Blocks

**No setup required!** The plugin automatically:
- ✅ Validates Cart Block
- ✅ Blocks Checkout Block when restrictions apply
- ✅ Shows error messages

---

## REST API Response Example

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
      "name": "Premium Service",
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
  }
}
```

---

## Testing Checklist

### Manual Tests

- [ ] **Test 1**: Add restricted product, verify mini-cart shows warning
- [ ] **Test 2**: Open Cart Block, verify warning displays
- [ ] **Test 3**: Try checkout in Checkout Block, verify error prevents order
- [ ] **Test 4**: Call REST endpoint, verify JSON response
- [ ] **Test 5**: Change country, verify warnings update

### Browser Console Tests

```javascript
// Test 1: Check fragments after adding to cart
console.log(window.wc_cart_fragments);
// Should show: wc_cib_cart_blocked, wc_cib_country, etc.

// Test 2: Fetch evaluation
fetch('/wp-json/wc-intl-blocker/v1/evaluate', { credentials: 'include' })
  .then(r => r.json())
  .then(console.log);
// Should return evaluation object
```

---

## Common Use Cases

### Use Case 1: Show Warning Before Checkout

```javascript
// Fetch and display warning
async function checkRestrictions() {
  const res = await fetch('/wp-json/wc-intl-blocker/v1/evaluate', {
    credentials: 'include',
  });
  const data = await res.json();
  
  if (data.is_blocked) {
    document.getElementById('checkout-warning').innerHTML = `
      <div class="alert alert-warning">
        ${data.messages.cart_notice}
      </div>
    `;
    document.getElementById('checkout-btn').disabled = true;
  }
}
```

### Use Case 2: Track Blocked Checkouts

```php
// Add analytics tracking
add_action('wc_cib_store_api_checkout_blocked', function($country, $items, $eval) {
    error_log("Blocked checkout: {$country} with " . count($items) . " items");
}, 10, 3);
```

### Use Case 3: Custom Quantity Limits

```php
// Prevent adding restricted products
add_filter('wc_cib_store_api_quantity_limit', function($limit, $product, $item) {
    return 0; // Don't allow adding more
}, 10, 3);
```

---

## Troubleshooting

### Problem: REST endpoint returns 503

**Solution**: Cart not initialized. Ensure cookies are sent:

```javascript
fetch('/wp-json/wc-intl-blocker/v1/evaluate', {
  credentials: 'include', // ← Add this
})
```

### Problem: Mini-cart fragment not updating

**Solution**: Add placeholder div to your theme:

```html
<div class="wc-cib-minicart-fragment"></div>
```

### Problem: Checkout Block not blocking

**Solution**: 
1. Ensure WooCommerce 8.0+ installed
2. Verify blocks are active
3. Check browser console for errors

---

## Next Steps

- 📖 Read [Full Compatibility Guide](COMPAT-LAYER-GUIDE.md) for detailed examples
- 🧪 See [Testing Guide](docs/testing.md) for comprehensive test scenarios
- 🔧 Review [Implementation Summary](COMPAT-IMPLEMENTATION-SUMMARY.md) for architecture

---

## Quick Links

- **REST Endpoint**: `/wp-json/wc-intl-blocker/v1/evaluate`
- **Store API Hooks**: `woocommerce_store_api_checkout_update_order_from_request`
- **Fragment Keys**: `wc_cib_cart_blocked`, `wc_cib_country`, `wc_cib_restricted_count`
- **Actions**: `wc_cib_store_api_checkout_blocked`
- **Filters**: `wc_cib_rest_evaluate_response`, `wc_cib_store_api_quantity_limit`

---

**Ready in 5 minutes!** 🚀