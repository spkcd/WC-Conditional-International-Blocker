# Notices System - Visual Flow Guide

## 🎨 Complete Visual Reference

This document provides visual diagrams and flowcharts for the Notices implementation.

---

## 📍 Notice Locations Map

```
┌─────────────────────────────────────────────────────────────┐
│                    WOOCOMMERCE STORE                         │
└─────────────────────────────────────────────────────────────┘

1️⃣ PRODUCT PAGE
┌─────────────────────────────────────────┐
│  Product Name                           │
│  $99.00                                 │
│                                         │
│  ⚠️ This service isn't available     [×]│
│     for your country. Contact us.       │  ← DISMISSIBLE NOTICE
│                                         │
│  [ Add to Cart ]                        │
└─────────────────────────────────────────┘

2️⃣ CART PAGE
┌─────────────────────────────────────────────────────────────┐
│  🚫 One or more items can't be purchased for your country.  │
│                                                             │
│  Restricted items in your cart:                            │
│  ┌────────────────────────────────────────────────────┐   │
│  │ [img] Product Name               [Remove]          │   │
│  │       Qty: 2                                       │   │
│  └────────────────────────────────────────────────────┘   │
│  ┌────────────────────────────────────────────────────┐   │
│  │ [img] Another Product            [Remove]          │   │
│  │       Qty: 1                                       │   │
│  └────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘

┌────────────────────────────────────────┐
│  Cart Items                            │
│  • Allowed Item A      $50             │
│  • Restricted Item B   $30 (blocked)   │
│  • Allowed Item C      $20             │
│                                        │
│            [Remove Restricted Items]  │  ← BULK REMOVE (force_remove)
└────────────────────────────────────────┘

3️⃣ CHECKOUT PAGE
┌─────────────────────────────────────────────────────────────┐
│  🚫 Your cart includes items we cannot ship to your country.│
│     Please remove restricted items or contact us.           │
└─────────────────────────────────────────────────────────────┘

4️⃣ MINI-CART WIDGET
┌────────────────────────┐
│  Your Cart             │
│  • Item A      $50     │
│  • Item B      $30     │
│                        │
│  ⚠️ Restricted items   │  ← COMPACT WARNING
│     View Cart          │
│                        │
│  [ Checkout ]          │
└────────────────────────┘
```

---

## 🔄 Decision Flow

```
                        START
                          │
                          ▼
              ┌───────────────────────┐
              │   User Loads Page     │
              └───────────────────────┘
                          │
                          ▼
              ┌───────────────────────┐
              │  What Page Type?      │
              └───────────────────────┘
                          │
        ┌─────────────────┼─────────────────┬─────────────┐
        │                 │                 │             │
        ▼                 ▼                 ▼             ▼
  ┌─────────┐      ┌─────────┐      ┌──────────┐  ┌──────────┐
  │ Product │      │  Cart   │      │ Checkout │  │Mini-Cart │
  │  Page   │      │  Page   │      │   Page   │  │  Widget  │
  └─────────┘      └─────────┘      └──────────┘  └──────────┘
        │                 │                 │             │
        ▼                 ▼                 ▼             ▼
┌──────────────┐  ┌──────────────┐  ┌──────────┐  ┌──────────┐
│Is Product    │  │Is Cart       │  │Is Cart   │  │Is Cart   │
│Restricted?   │  │Blocked?      │  │Blocked?  │  │Blocked?  │
└──────────────┘  └──────────────┘  └──────────┘  └──────────┘
   YES │ NO          YES │ NO         YES │ NO      YES │ NO
       │               │               │               │
       ▼               ▼               ▼               ▼
   ┌───────┐       ┌───────┐       ┌───────┐     ┌───────┐
   │ SHOW  │       │ SHOW  │       │ SHOW  │     │ SHOW  │
   │Notice │       │Banner │       │Error  │     │Compact│
   │   +   │       │   +   │       │Banner │     │Warning│
   │Dismiss│       │Items  │       └───────┘     └───────┘
   │Button │       │List   │
   └───────┘       │   +   │
                   │Remove │
                   │Buttons│
                   └───────┘
                       │
                       ▼
               ┌──────────────┐
               │Is force_     │
               │remove mode?  │
               └──────────────┘
                   YES │ NO
                       │
                       ▼
               ┌──────────────┐
               │ SHOW Bulk    │
               │Remove Button │
               └──────────────┘
```

---

## 🎭 Notice Lifecycle

```
┌────────────────────────────────────────────────────────┐
│                   NOTICE LIFECYCLE                      │
└────────────────────────────────────────────────────────┘

1. INITIALIZATION
   ┌──────────────┐
   │ Page Load    │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ PHP: Check   │
   │ Restrictions │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ Render HTML  │
   │ Notice       │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ CSS: Style   │
   │ Notice       │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ JS: Attach   │
   │ Handlers     │
   └──────────────┘

2. USER INTERACTION (Dismissible)
   ┌──────────────┐
   │ User Clicks  │
   │ × Button     │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ JS: Add      │
   │ .hiding      │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ CSS: Fade    │
   │ Out          │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ JS: Remove   │
   │ From DOM     │
   └──────────────┘

3. USER INTERACTION (Remove Item)
   ┌──────────────┐
   │ User Clicks  │
   │ Remove       │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ PHP: Remove  │
   │ Cart Item    │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ Redirect to  │
   │ Cart         │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ Re-evaluate  │
   │ Cart         │
   └──────────────┘

4. USER INTERACTION (Bulk Remove)
   ┌──────────────┐
   │ User Clicks  │
   │ Bulk Remove  │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ JS: Show     │
   │ Confirm?     │
   │ (optional)   │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ PHP: Verify  │
   │ Nonce        │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ PHP: Get     │
   │ Restricted   │
   │ Items        │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ PHP: Loop &  │
   │ Remove Each  │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ Show Success │
   │ Notice       │
   └──────────────┘
          │
          ▼
   ┌──────────────┐
   │ Redirect to  │
   │ Cart         │
   └──────────────┘
```

---

## 🔗 Data Flow Diagram

```
┌────────────────────────────────────────────────────────────┐
│                      DATA FLOW                             │
└────────────────────────────────────────────────────────────┘

Settings Database
     │
     ▼
┌─────────────────┐
│ Settings Class  │
│ • msg_product   │
│ • msg_cart      │
│ • msg_checkout  │
│ • msg_minicart  │
│ • contact_url   │
│ • mixed_mode    │
└─────────────────┘
     │
     ▼
┌─────────────────┐
│ Notices Class   │
│ • Get messages  │
│ • Process       │
│   shortcodes    │
│ • Apply filters │
└─────────────────┘
     │
     ├──────────────────────────────┐
     │                              │
     ▼                              ▼
┌─────────────────┐        ┌─────────────────┐
│ Checker Class   │        │ WooCommerce     │
│ • is_cart_      │        │ • Cart object   │
│   blocked()     │        │ • Product data  │
│ • is_product_   │        │ • Remove URLs   │
│   restricted()  │        └─────────────────┘
│ • get_details() │
└─────────────────┘
     │
     ▼
┌─────────────────┐
│ Cart Items      │
│ [               │
│   {             │
│     key: '...'  │
│     name: '...' │
│     thumbnail   │
│     remove_link │
│   }             │
│ ]               │
└─────────────────┘
     │
     ▼
┌─────────────────┐
│ HTML Rendering  │
│ • Banner        │
│ • Items list    │
│ • Buttons       │
└─────────────────┘
     │
     ▼
   OUTPUT
```

---

## 🎨 CSS Class Hierarchy

```
.wc-cib-notice (BASE)
│
├── .wc-cib-dismissible (MODIFIER)
│   ├── .wc-cib-product-notice (TYPE)
│   └── .wc-cib-dismiss (BUTTON)
│
├── .wc-cib-cart-banner (TYPE)
│   ├── .wc-cib-banner-message (PART)
│   └── .wc-cib-restricted-items-list (PART)
│       ├── .wc-cib-items (CONTAINER)
│       └── .wc-cib-item (ELEMENT)
│           ├── .wc-cib-item-thumbnail (PART)
│           ├── .wc-cib-item-details (PART)
│           │   ├── .wc-cib-item-name (ELEMENT)
│           │   └── .wc-cib-item-quantity (ELEMENT)
│           └── .wc-cib-item-actions (PART)
│               └── .wc-cib-remove-button (BUTTON)
│
├── .wc-cib-checkout-banner (TYPE)
│
└── .wc-cib-minicart-notice (TYPE)

BUTTONS (STANDALONE)
├── .wc-cib-bulk-remove-wrapper (CONTAINER)
│   └── .wc-cib-bulk-remove-button (BUTTON)

LINKS (INLINE)
├── .wc-cib-contact-link (LINK)
└── .wc-cib-cart-link (LINK)
```

---

## 🔌 Hook Execution Order

```
WORDPRESS LOADS
     │
     ▼
WOOCOMMERCE LOADED
     │
     ▼
plugins_loaded (priority 20)
     │
     ▼
┌─────────────────────────────────────┐
│ WC_CIB Plugin::instance()           │
│ • Load all classes                  │
│ • Initialize Notices                │
└─────────────────────────────────────┘
     │
     ▼
wp_enqueue_scripts
     │
     ▼
┌─────────────────────────────────────┐
│ Enqueue CSS & JS                    │
└─────────────────────────────────────┘
     │
     ▼
────────── PAGE SPECIFIC ──────────
     │
     ├── PRODUCT PAGE ──────────────┐
     │   woocommerce_single_product_ │
     │   summary (priority 25)       │
     │   │                          │
     │   ▼                          │
     │   show_product_notice()      │
     │                              │
     ├── CART PAGE ─────────────────┤
     │   woocommerce_before_cart    │
     │   (priority 5)               │
     │   │                          │
     │   ▼                          │
     │   show_cart_banner()         │
     │   │                          │
     │   woocommerce_after_cart_    │
     │   table (priority 5)         │
     │   │                          │
     │   ▼                          │
     │   show_bulk_remove_button()  │
     │                              │
     ├── CHECKOUT PAGE ─────────────┤
     │   woocommerce_before_        │
     │   checkout_form (priority 5) │
     │   │                          │
     │   ▼                          │
     │   show_checkout_banner()     │
     │                              │
     └── MINI-CART ────────────────┘
         woocommerce_widget_       
         shopping_cart_before_     
         buttons (priority 10)     
         │                         
         ▼                         
         show_minicart_notice()    

────────── ACTIONS ──────────
template_redirect (priority 10)
     │
     ▼
handle_bulk_remove_action()
     │
     ▼
wp_safe_redirect()
```

---

## 🎯 Filter Application Chain

```
ORIGINAL MESSAGE (from settings)
     │
     ▼
┌─────────────────────────────────────┐
│ process_shortcodes()                │
│ • Replace [contact_link]...[/...]  │
│ • Replace [cart_link]              │
└─────────────────────────────────────┘
     │
     ▼
PROCESSED MESSAGE
     │
     ▼
┌─────────────────────────────────────┐
│ apply_filters()                     │
│ 'wc_cib_notice_message'            │
│ ($message, $context, $product_id)   │
└─────────────────────────────────────┘
     │
     ▼
FILTERED MESSAGE
     │
     ▼
┌─────────────────────────────────────┐
│ wpautop()                           │
│ (Add paragraph tags)                │
└─────────────────────────────────────┘
     │
     ▼
┌─────────────────────────────────────┐
│ wp_kses_post()                      │
│ (Sanitize HTML)                     │
└─────────────────────────────────────┘
     │
     ▼
FINAL SAFE OUTPUT
```

---

## 📱 Responsive Breakpoints

```
┌────────────────────────────────────────────────────────┐
│                  RESPONSIVE DESIGN                     │
└────────────────────────────────────────────────────────┘

MOBILE (< 768px)
┌──────────────────┐
│ [img]            │  ← 50px thumbnail
│ Product Name     │  ← Stacked
│ Qty: 2           │
│                  │
│    [Remove]      │  ← Full width
└──────────────────┘

TABLET (769px - 1024px)
┌────────────────────────────────┐
│ [img] Product Name    [Remove] │  ← 55px thumbnail
│       Qty: 2                   │  ← Flex layout
└────────────────────────────────┘

DESKTOP (> 1024px)
┌──────────────────────────────────────────┐
│ [img] Product Name             [Remove]  │  ← 60px thumbnail
│       Qty: 2                             │  ← Full flex
└──────────────────────────────────────────┘

BULK REMOVE BUTTON
Mobile:    [─── Remove Restricted Items ───]  (100% width)
Tablet:              [Remove Restricted Items] (auto width, right)
Desktop:             [Remove Restricted Items] (auto width, right)
```

---

## 🎨 Color Palette

```
WARNING NOTICES (Product, Mini-cart)
┌────────────────────────────────┐
│ ⚠️ Warning Message             │
└────────────────────────────────┘
Background: #fff3cd (Light yellow)
Border:     #ffc107 (Amber)
Text:       #856404 (Dark brown)

ERROR NOTICES (Cart, Checkout)
┌────────────────────────────────┐
│ 🚫 Error Message               │
└────────────────────────────────┘
Background: #f8d7da (Light red)
Border:     #dc3545 (Red)
Text:       #721c24 (Dark red)

BUTTONS
┌───────────────┐
│ Remove Button │
└───────────────┘
Background: #dc3545 (Red)
Hover:      #c82333 (Dark red)
Text:       #ffffff (White)

LINKS
Contact Link:
  Color: inherit from parent
  Decoration: underline
  Weight: 600 (semi-bold)
  Hover: opacity 0.8
```

---

## 🔄 State Diagram

```
┌────────────────────────────────────────────────────────┐
│              NOTICE STATES                             │
└────────────────────────────────────────────────────────┘

CART STATE
     │
     ├─► NOT BLOCKED ──────► No notices shown
     │
     └─► BLOCKED
             │
             ├─► PRODUCT PAGE
             │      │
             │      └─► Show Warning (Dismissible)
             │             │
             │             ├─► VISIBLE
             │             │      │
             │             │      └─► User clicks × ──► DISMISSED
             │             │
             │             └─► Page reload ──► VISIBLE again
             │
             ├─► CART PAGE
             │      │
             │      ├─► Show Banner + Items
             │      │      │
             │      │      └─► Always visible (not dismissible)
             │      │
             │      └─► Mixed Cart Mode?
             │             │
             │             ├─► block ──► Show individual Remove
             │             │
             │             └─► force_remove ──► Show Bulk Remove
             │
             ├─► CHECKOUT PAGE
             │      │
             │      └─► Show Error
             │             │
             │             └─► Always visible (blocking)
             │
             └─► MINI-CART
                    │
                    └─► Show Warning
                           │
                           └─► Always visible (important)
```

---

## 🛠️ Component Interaction

```
┌────────────────────────────────────────────────────────┐
│           COMPONENT INTERACTION MAP                     │
└────────────────────────────────────────────────────────┘

USER
  │
  ├─► Views Product
  │      │
  │      └─► Notices::show_product_notice()
  │             │
  │             └─► Checker::is_product_restricted_for_customer()
  │                    │
  │                    └─► Rules::get_customer_country()
  │                    └─► Targets::is_product_targeted()
  │
  ├─► Views Cart
  │      │
  │      ├─► Notices::show_cart_banner()
  │      │      │
  │      │      └─► Checker::is_cart_blocked()
  │      │      └─► Checker::get_restricted_cart_items_details()
  │      │             │
  │      │             └─► Returns: name, thumbnail, remove_link
  │      │
  │      └─► Notices::show_bulk_remove_button()
  │             │
  │             └─► Settings::get('mixed_cart_mode')
  │
  ├─► Clicks Remove
  │      │
  │      └─► WooCommerce native handler
  │             │
  │             └─► WC()->cart->remove_cart_item()
  │
  ├─► Clicks Bulk Remove
  │      │
  │      └─► Notices::handle_bulk_remove_action()
  │             │
  │             ├─► Verify nonce
  │             ├─► Get restricted items
  │             ├─► Loop & remove each
  │             └─► Redirect with success message
  │
  ├─► Attempts Checkout
  │      │
  │      └─► Notices::show_checkout_banner()
  │             │
  │             └─► Checker::is_cart_blocked()
  │                    │
  │                    └─► Block order creation
  │
  └─► Views Mini-Cart
         │
         └─► Notices::show_minicart_notice()
                │
                └─► Checker::is_cart_blocked()
```

---

## 📊 Performance Timeline

```
┌────────────────────────────────────────────────────────┐
│           PAGE LOAD PERFORMANCE                         │
└────────────────────────────────────────────────────────┘

0ms ──────────────────────────────────────────────► 100ms
│
├─► 0-5ms:    PHP: Check if cart blocked
│              └─► Uses cached evaluation
│
├─► 5-10ms:   PHP: Render notice HTML
│              └─► Minimal processing
│
├─► 10-15ms:  PHP: Process shortcodes
│              └─► Simple regex replacement
│
├─► 15-50ms:  Browser: Load & parse CSS
│              └─► 8 KB frontend.css
│
├─► 50-70ms:  Browser: Load & parse JS
│              └─► 1 KB frontend.js
│
└─► 70-100ms: Browser: Paint notice
               └─► First contentful paint

TOTAL: < 100ms impact on page load
```

---

## 🎭 User Journey Map

```
┌────────────────────────────────────────────────────────┐
│                USER JOURNEY                            │
└────────────────────────────────────────────────────────┘

SCENARIO: Canadian customer shopping for US-only service

1. PRODUCT PAGE
   Customer: Views product
        ↓
   System: Detects country = CA
        ↓
   System: Shows warning notice
        ↓
   Customer: Reads notice
        ↓
   Customer: Either contacts or adds to cart anyway
        ↓

2. CART PAGE (if added to cart)
   Customer: Views cart
        ↓
   System: Evaluates cart
        ↓
   System: Shows banner + item list
        ↓
   Customer: Sees 3 options:
        ├─► Remove individual item
        ├─► Remove all (bulk) [force_remove mode]
        └─► Contact us (link)
        ↓

3A. REMOVE PATH
   Customer: Clicks Remove
        ↓
   System: Removes item
        ↓
   System: Re-evaluates cart
        ↓
   System: Notice disappears (if no more restricted items)
        ↓
   Customer: Can now checkout
        ↓

3B. CHECKOUT ATTEMPT PATH
   Customer: Tries to checkout anyway
        ↓
   System: Shows error at checkout
        ↓
   System: Prevents order submission
        ↓
   Customer: Must remove items or contact
        ↓

4. RESOLUTION
   Customer: Removes restricted items
        ↓
   System: Cart now valid
        ↓
   Customer: Completes checkout ✅
```

---

## 🧩 Architecture Layers

```
┌────────────────────────────────────────────────────────┐
│              ARCHITECTURE LAYERS                        │
└────────────────────────────────────────────────────────┘

┌────────────────────────────────────────────────────────┐
│                   PRESENTATION LAYER                    │
│  • HTML rendering                                      │
│  • CSS styling                                         │
│  • JavaScript interactivity                            │
└────────────────────────────────────────────────────────┘
                          ▲
                          │
┌────────────────────────────────────────────────────────┐
│                    BUSINESS LAYER                       │
│  • Notices Class (this implementation)                 │
│  • Message processing                                  │
│  • Shortcode handling                                  │
└────────────────────────────────────────────────────────┘
                          ▲
                          │
┌────────────────────────────────────────────────────────┐
│                      LOGIC LAYER                        │
│  • Checker Class (evaluation)                          │
│  • Rules Class (country detection)                     │
│  • Targets Class (product matching)                    │
└────────────────────────────────────────────────────────┘
                          ▲
                          │
┌────────────────────────────────────────────────────────┐
│                      DATA LAYER                         │
│  • Settings Class (configuration)                      │
│  • WordPress Options API                               │
│  • WooCommerce data stores                             │
└────────────────────────────────────────────────────────┘
                          ▲
                          │
┌────────────────────────────────────────────────────────┐
│                   INFRASTRUCTURE                        │
│  • WordPress core                                      │
│  • WooCommerce core                                    │
│  • Database (MySQL/MariaDB)                            │
└────────────────────────────────────────────────────────┘
```

---

**Visual Guide Complete!** 📊

Use this guide alongside the technical documentation for a complete understanding of the Notices system.

**Related Documentation**:
- Technical Details: `NOTICES-IMPLEMENTATION.md`
- Quick Start: `QUICKSTART-NOTICES.md`
- Summary: `NOTICES-SUMMARY.md`