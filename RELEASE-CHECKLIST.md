# Release Checklist - WC Conditional International Blocker

## 📋 Pre-Release Checklist

### 1. Code Quality ✅

#### Run Code Standards Check
```bash
composer phpcs
```
**Expected Result:** No errors or warnings

If issues found:
```bash
composer phpcbf  # Auto-fix formatting issues
composer phpcs   # Re-check
```

- [ ] PHPCS passes with 0 errors
- [ ] PHPCS passes with 0 warnings
- [ ] All code follows WordPress Coding Standards
- [ ] All code follows WooCommerce Coding Standards

#### Run PHP Compatibility Check
```bash
vendor/bin/phpcs --standard=PHPCompatibilityWP --runtime-set testVersion 7.4-8.3 .
```

- [ ] Compatible with PHP 7.4
- [ ] Compatible with PHP 8.0
- [ ] Compatible with PHP 8.1
- [ ] Compatible with PHP 8.2
- [ ] Compatible with PHP 8.3
- [ ] No deprecated functions used

---

### 2. Testing ✅

#### Run PHPUnit Test Suite
```bash
composer test
```

**Expected Result:** All 59 tests pass

- [ ] All unit tests pass (59/59)
- [ ] No test failures
- [ ] No risky tests
- [ ] No skipped tests (unless intentional)

#### Test Coverage (Optional)
```bash
composer test:coverage
open coverage/index.html
```

- [ ] Core classes have >80% coverage
- [ ] Critical paths have 100% coverage

#### Manual Testing

**Test Environment:**
- [ ] Fresh WordPress 6.6+ installation
- [ ] WooCommerce 8.0+ activated
- [ ] Default theme (Storefront or Twenty Twenty-Three)
- [ ] No other plugins active (initially)

**Core Functionality Tests:**

- [ ] **Installation**
  - [ ] Plugin activates without errors
  - [ ] Settings page appears under WooCommerce menu
  - [ ] Default settings are applied

- [ ] **Category Restrictions**
  - [ ] Create category with slug "service"
  - [ ] Assign product to category
  - [ ] Add to cart and switch country to CA
  - [ ] Verify cart notice appears
  - [ ] Try checkout → Should be blocked

- [ ] **SKU Restrictions**
  - [ ] Add SKU "TEST-001" to settings
  - [ ] Create product with SKU "TEST-001"
  - [ ] Add to cart with blocked country
  - [ ] Verify restriction applies

- [ ] **Country Detection**
  - [ ] Test with shipping address (US → Allow, CA → Block)
  - [ ] Test with billing address only (virtual product)
  - [ ] Test with no address (geolocation fallback)

- [ ] **Messages Display**
  - [ ] Product page notice shows on restricted items
  - [ ] Cart notice shows when restricted items in cart
  - [ ] Mini-cart warning appears in dropdown
  - [ ] Checkout error prevents order completion

- [ ] **Mixed Cart Behavior**
  - [ ] Add restricted + unrestricted products
  - [ ] Test "Block entire order" mode
  - [ ] Test "Allow removal" mode
  - [ ] Verify "Remove Restricted Items" button works

- [ ] **Settings Page**
  - [ ] All fields render correctly
  - [ ] Save changes works
  - [ ] Reset to defaults works
  - [ ] Admin notices display for invalid data
  - [ ] Contact URL shortcode replacement works

- [ ] **WooCommerce Blocks**
  - [ ] Cart Block displays restriction notice
  - [ ] Checkout Block prevents order completion
  - [ ] Mini-cart Block shows warning

- [ ] **HPOS Compatibility**
  - [ ] Enable HPOS (WooCommerce → Settings → Advanced → Features)
  - [ ] Re-test all core functionality
  - [ ] Verify orders are created correctly (when allowed)

**Browser Testing:**

- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Safari (latest)
- [ ] Edge (latest)
- [ ] Mobile Safari (iOS)
- [ ] Chrome Mobile (Android)

**Compatibility Testing:**

Test with popular plugins:
- [ ] WooCommerce Subscriptions
- [ ] WooCommerce Blocks
- [ ] Elementor (with WooCommerce widgets)
- [ ] WPML / Polylang (if multilingual support needed)
- [ ] WP Rocket or W3 Total Cache

Test with popular themes:
- [ ] Storefront
- [ ] Astra
- [ ] OceanWP
- [ ] GeneratePress

---

### 3. Documentation ✅

- [ ] **README.md** is up-to-date
  - [ ] Features list is accurate
  - [ ] Installation instructions are clear
  - [ ] Links are working
  - [ ] Badges show correct status

- [ ] **readme.txt** (WordPress.org) is complete
  - [ ] Tested up to: 6.7 (current WP version)
  - [ ] Requires at least: 6.6
  - [ ] WC tested up to: 9.0
  - [ ] Stable tag matches plugin version
  - [ ] Changelog is up-to-date
  - [ ] Screenshots section lists all images

- [ ] **Admin Guide** (`/docs/admin-guide.md`)
  - [ ] Step-by-step instructions are clear
  - [ ] Screenshot placeholders are documented
  - [ ] Examples are accurate

- [ ] **FAQ** (`/docs/faq.md`)
  - [ ] Common questions are answered
  - [ ] Technical details are accurate
  - [ ] Links are working

- [ ] **Changelog** (`/docs/changelog.md`)
  - [ ] v1.0.0 features are listed
  - [ ] Release date is set
  - [ ] Statistics are accurate

- [ ] **Code Comments**
  - [ ] All classes have docblocks
  - [ ] All methods have docblocks
  - [ ] Complex logic is commented
  - [ ] @since tags are present

---

### 4. Translation ✅

- [ ] **POT file** is up-to-date
  ```bash
  wp i18n make-pot . languages/wc-conditional-intl-blocker.pot --domain=wc-conditional-intl-blocker
  ```

- [ ] All user-facing strings use `__()` or `_e()`
- [ ] Text domain is `wc-conditional-intl-blocker` everywhere
- [ ] No hardcoded English strings in code
- [ ] Translator comments added for complex strings

**Test Translation:**
- [ ] Install Loco Translate or Poedit
- [ ] Create test translation (e.g., Spanish)
- [ ] Verify strings appear translated
- [ ] Check pluralization works (`_n()`)

---

### 5. Security Audit ✅

- [ ] **Input Sanitization**
  - [ ] All `$_GET` data is sanitized
  - [ ] All `$_POST` data is sanitized
  - [ ] All user input is validated

- [ ] **Output Escaping**
  - [ ] All HTML output uses `esc_html()`
  - [ ] All attributes use `esc_attr()`
  - [ ] All URLs use `esc_url()`
  - [ ] Rich text uses `wp_kses_post()`

- [ ] **Nonce Protection**
  - [ ] Settings save uses nonce
  - [ ] Reset action uses nonce
  - [ ] Bulk removal uses nonce
  - [ ] AJAX actions use nonces

- [ ] **Capability Checks**
  - [ ] Admin pages check `manage_woocommerce`
  - [ ] AJAX handlers check capabilities
  - [ ] Settings save checks capabilities

- [ ] **SQL Injection Prevention**
  - [ ] No raw SQL queries
  - [ ] Uses `$wpdb->prepare()` if any custom queries
  - [ ] Uses WP/WC data retrieval methods

- [ ] **XSS Prevention**
  - [ ] No `echo $_GET` or `echo $_POST`
  - [ ] All dynamic content is escaped
  - [ ] JavaScript variables are properly escaped

**Run Security Scanner:**
```bash
# Install WPScan (optional)
wpscan --url http://localhost/your-test-site --enumerate vp
```

---

### 6. Version & Metadata ✅

- [ ] **Plugin Header** (`wc-conditional-intl-blocker.php`)
  - [ ] Version: 1.0.0
  - [ ] Requires at least: 6.6
  - [ ] Requires PHP: 7.4
  - [ ] WC requires at least: 8.0
  - [ ] WC tested up to: 9.0
  - [ ] Author name and URI are set
  - [ ] License is GPL v3 or later

- [ ] **Constant** (`WC_CIB_VERSION`)
  ```php
  define( 'WC_CIB_VERSION', '1.0.0' );
  ```

- [ ] **readme.txt**
  - [ ] Stable tag: 1.0.0
  - [ ] Tested up to: 6.7

- [ ] **Changelog** (`/docs/changelog.md`)
  - [ ] Release date is set: 2025-01-XX → 2025-01-15 (example)
  - [ ] All features are documented

- [ ] **composer.json**
  - [ ] Version: 1.0.0 (if using version field)
  - [ ] Author name and email are set

---

### 7. Assets & Media ✅

- [ ] **Plugin Icon**
  - [ ] `assets/icon-128x128.png` created
  - [ ] `assets/icon-256x256.png` created (retina)
  - [ ] Icon is clear and recognizable
  - [ ] Icon follows WordPress.org guidelines

- [ ] **Plugin Banner**
  - [ ] `assets/banner-772x250.png` created
  - [ ] `assets/banner-1544x500.png` created (retina)
  - [ ] Banner is professional and clear
  - [ ] Text is readable

- [ ] **Screenshots** (for WordPress.org)
  - [ ] `screenshot-1.png` - Admin settings page
  - [ ] `screenshot-2.png` - Product page notice
  - [ ] `screenshot-3.png` - Cart page banner
  - [ ] `screenshot-4.png` - Checkout blocked
  - [ ] `screenshot-5.png` - Mini-cart warning
  - [ ] All screenshots are 1280x720 or larger
  - [ ] Screenshots match description in readme.txt

- [ ] **Admin Assets**
  - [ ] `assets/admin.css` is minified (optional for v1.0)
  - [ ] `assets/admin.js` is minified (optional for v1.0)

- [ ] **Frontend Assets**
  - [ ] `assets/frontend.css` is minified (optional for v1.0)
  - [ ] `assets/frontend.js` is minified (optional for v1.0)

---

## 🔨 Build Process

### Create Distributable ZIP

1. **Run Build Script:**
   ```bash
   composer build
   ```

2. **Verify Build Output:**
   - [ ] `dist/wc-conditional-intl-blocker.zip` is created
   - [ ] ZIP file size is reasonable (~500KB - 2MB)

3. **Inspect ZIP Contents:**
   ```bash
   unzip -l dist/wc-conditional-intl-blocker.zip
   ```

   **Should include:**
   - [ ] ✅ `/includes/` directory
   - [ ] ✅ `/assets/` directory
   - [ ] ✅ `/languages/` directory
   - [ ] ✅ `/docs/admin-guide.md`
   - [ ] ✅ `/docs/faq.md`
   - [ ] ✅ `/docs/changelog.md`
   - [ ] ✅ `wc-conditional-intl-blocker.php`
   - [ ] ✅ `uninstall.php`
   - [ ] ✅ `README.md`
   - [ ] ✅ `readme.txt`
   - [ ] ✅ `LICENSE` or `license.txt`

   **Should NOT include:**
   - [ ] ❌ `/tests/` directory
   - [ ] ❌ `/node_modules/`
   - [ ] ❌ `/vendor/` (dev dependencies)
   - [ ] ❌ `composer.json`, `composer.lock`
   - [ ] ❌ `phpcs.xml`, `phpunit.xml.dist`
   - [ ] ❌ `.git`, `.gitignore`, `.github`
   - [ ] ❌ `.DS_Store`, `Thumbs.db`
   - [ ] ❌ Development documentation (QUICKSTART-*, IMPLEMENTATION-*, etc.)

4. **Test Installation from ZIP:**
   - [ ] Upload ZIP to test site via WordPress admin
   - [ ] Activate plugin
   - [ ] Verify all functionality works
   - [ ] Check for any missing files errors in logs

---

## 🚀 Release Process

### Pre-Release

- [ ] **Tag Version in Git:**
  ```bash
  git tag -a v1.0.0 -m "Release version 1.0.0"
  git push origin v1.0.0
  ```

- [ ] **Create GitHub Release:**
  - Go to GitHub → Releases → Draft a new release
  - Tag: v1.0.0
  - Title: "Version 1.0.0 - Initial Release"
  - Description: Copy from changelog.md
  - Attach `dist/wc-conditional-intl-blocker.zip`
  - [ ] Published on GitHub

### WordPress.org Submission (If applicable)

- [ ] **Create WordPress.org Plugin Directory Account**
  - https://wordpress.org/support/register.php

- [ ] **Submit Plugin for Review**
  - https://wordpress.org/plugins/developers/add/
  - Upload ZIP file
  - Wait for review (can take 2-14 days)

- [ ] **SVN Commit** (After approval)
  ```bash
  svn co https://plugins.svn.wordpress.org/wc-conditional-intl-blocker
  cd wc-conditional-intl-blocker
  
  # Add files to trunk
  cp -r /path/to/plugin/* trunk/
  svn add trunk/*
  
  # Add assets
  cp /path/to/assets/* assets/
  svn add assets/*
  
  # Commit
  svn ci -m "Initial release v1.0.0"
  
  # Tag release
  svn cp trunk tags/1.0.0
  svn ci -m "Tagging version 1.0.0"
  ```

### Post-Release

- [ ] **Update Documentation Sites**
  - Update GitHub wiki (if applicable)
  - Update external documentation site (if applicable)

- [ ] **Announce Release**
  - [ ] WordPress.org forum post
  - [ ] GitHub Discussions post
  - [ ] Social media (Twitter, LinkedIn, Facebook)
  - [ ] Email newsletter (if applicable)
  - [ ] Blog post on company site

- [ ] **Monitor for Issues**
  - [ ] Check WordPress.org support forum daily
  - [ ] Check GitHub issues daily
  - [ ] Monitor error logs on test sites

- [ ] **Prepare for v1.0.1** (Bug fix release if needed)
  - Create `release/1.0.x` branch
  - Plan bug fix releases

---

## 🐛 Post-Release Monitoring

### Week 1 Checklist

- [ ] **Day 1-3:** Check for critical bugs
  - [ ] Monitor WordPress.org support forum
  - [ ] Check GitHub issues
  - [ ] Review user feedback

- [ ] **Day 4-7:** Collect feature requests
  - [ ] Document requested features
  - [ ] Prioritize for v1.1.0

### Week 2-4 Checklist

- [ ] **Performance Monitoring**
  - [ ] Check for performance complaints
  - [ ] Review error logs from production sites
  - [ ] Optimize if issues found

- [ ] **Compatibility Reports**
  - [ ] Test with newly released WooCommerce versions
  - [ ] Test with popular themes/plugins that update
  - [ ] Document any incompatibilities

### Month 1 Review

- [ ] **Usage Statistics** (if tracking implemented)
  - Active installations
  - Support requests volume
  - Bug reports vs feature requests ratio

- [ ] **Plan Next Release**
  - [ ] v1.0.1 (bug fixes) if needed
  - [ ] v1.1.0 (minor features)
  - [ ] v2.0.0 (major features) - plan roadmap

---

## 📊 Release Metrics

### Success Criteria

After 30 days, the release is successful if:

- [ ] **Quality Metrics**
  - 0 critical bugs reported
  - <5 minor bugs reported
  - Average rating >4.0/5.0 on WordPress.org (if listed)

- [ ] **Adoption Metrics**
  - >50 active installations (WordPress.org)
  - >10 GitHub stars
  - >5 positive reviews

- [ ] **Support Metrics**
  - <10 support tickets in first week
  - Average response time <24 hours
  - >80% of tickets resolved

### Key Performance Indicators (KPIs)

Track these over time:

| Metric | Target (Month 1) | Target (Month 3) | Target (Month 6) |
|--------|------------------|------------------|------------------|
| Active Installations | 50+ | 200+ | 500+ |
| Support Tickets | <10 | <25 | <50 |
| GitHub Stars | 10+ | 25+ | 50+ |
| Rating (WordPress.org) | 4.5/5 | 4.5/5 | 4.5/5 |
| Bug Reports | <5 | <10 | <15 |
| Feature Requests | 10+ | 25+ | 50+ |

---

## 🎯 Final Pre-Launch Checklist

Before clicking "Publish":

- [ ] ✅ All code quality checks pass
- [ ] ✅ All tests pass (59/59)
- [ ] ✅ Manual testing complete
- [ ] ✅ Documentation is accurate
- [ ] ✅ Security audit passed
- [ ] ✅ Version numbers are correct
- [ ] ✅ Changelog is up-to-date
- [ ] ✅ Build ZIP is tested
- [ ] ✅ Screenshots are ready
- [ ] ✅ Git tag is pushed
- [ ] ✅ GitHub release is created
- [ ] ✅ Team has reviewed (if applicable)
- [ ] ✅ Legal review passed (if required)
- [ ] ✅ License is correct (GPL v3+)

---

## 🎉 Launch Announcement Template

### WordPress.org Forum Post

```
🎉 WC Conditional International Blocker v1.0.0 Released!

We're excited to announce the initial release of WC Conditional International Blocker!

**What it does:**
Block checkout for restricted products when customer's country is not US or is Canada. Perfect for service businesses, export-restricted items, and US-only products.

**Key Features:**
✅ Smart country detection (shipping → billing → geolocation)
✅ Flexible product targeting (categories + SKUs)
✅ WooCommerce Blocks support
✅ HPOS compatible
✅ REST API for headless themes
✅ Fully translatable

**Links:**
📖 Admin Guide: [link]
💻 GitHub: [link]
🐛 Report Issues: [link]

Try it out and let us know what you think!
```

### GitHub Release Notes

```markdown
# 🎉 Version 1.0.0 - Initial Release

This is the first stable release of WC Conditional International Blocker!

## 🚀 Highlights

- Country-based checkout blocking with flexible rules
- Smart product targeting by categories and SKUs
- WooCommerce Blocks and HPOS support
- REST API for headless integrations
- 59 PHPUnit tests, 2,500+ lines of documentation

## 📦 Download

- [wc-conditional-intl-blocker.zip](link-to-zip)

## 📖 Documentation

- [Admin Guide](/docs/admin-guide.md)
- [FAQ](/docs/faq.md)
- [Changelog](/docs/changelog.md)

## 🙏 Feedback

Found a bug? Have a feature request? [Open an issue](link)!

## ⭐ Support

If you find this plugin useful, please star the repository and rate it on WordPress.org!
```

---

## 📞 Support Channels

After release, monitor these channels:

1. **WordPress.org Support Forum**
   - https://wordpress.org/support/plugin/wc-conditional-intl-blocker/
   - Check daily, respond within 24 hours

2. **GitHub Issues**
   - https://github.com/yourusername/wc-conditional-intl-blocker/issues
   - Triage weekly, prioritize critical bugs

3. **Email** (if offering premium support)
   - your.email@example.com
   - SLA: 24-48 hour response time

---

**Checklist Last Updated:** January 2025
**For Plugin Version:** 1.0.0
**Maintainer:** [Your Name]