# Documentation Index

Welcome to the WC Conditional International Blocker documentation!

## 📚 Documentation Files

### For Users

#### [Admin Guide](admin-guide.md) 📖
**50+ pages** | **17 screenshots** | **Complete setup guide**

Step-by-step instructions for configuring the plugin:
- Setting up product categories (SERVICE, EPUS)
- Adding specific SKUs for restrictions
- Customizing customer-facing messages
- Understanding mixed cart behavior options
- Testing your configuration
- Troubleshooting common issues

**Perfect for:** Store owners, administrators, non-technical users

---

#### [FAQ](faq.md) ❓
**30+ questions answered** | **Technical deep-dive**

Comprehensive answers to frequently asked questions:
- How country detection works (geolocation vs. addresses)
- Virtual/downloadable product handling
- Why Canada is always blocked by default
- Product targeting strategies
- Cart and checkout behavior explained
- Compatibility with themes and plugins

**Perfect for:** Anyone with questions about how the plugin works

---

### For Developers

#### [Changelog](changelog.md) 📝
**Version history** | **Feature list** | **Technical details**

Complete version history with:
- v1.0.0 initial release details
- All features and implementations
- Technical specifications
- Breaking changes (future versions)
- Upgrade notes

**Perfect for:** Developers tracking changes, upgrade planning

---

#### [Compatibility Guide](../COMPAT-LAYER-GUIDE.md) 🔌
**850+ lines** | **20+ code examples** | **8 frameworks**

Deep-dive into modern integrations:
- WooCommerce Blocks support
- Store API validation hooks
- REST API endpoint reference
- Headless theme integration (React, Vue, Next.js)
- Mini-cart fragment updates
- Performance optimization

**Perfect for:** Developers building headless frontends, custom integrations

---

#### [Testing Guide](testing.md) 🧪
**37 test scenarios** | **PHPUnit examples**

Manual and automated testing procedures:
- Test suite overview
- Manual testing checklist
- Browser compatibility testing
- HPOS compatibility verification
- Performance testing

**Perfect for:** QA teams, developers contributing to the plugin

---

## 🎯 Quick Links by Use Case

### "I just installed the plugin. How do I set it up?"
→ Start with: [Admin Guide](admin-guide.md) (Section: Initial Configuration)

### "How do I restrict products in the SERVICE category?"
→ See: [Admin Guide](admin-guide.md) (Section: Setting Up Product Categories)

### "Why is Canada being blocked when I disabled that setting?"
→ Read: [FAQ](faq.md) (Section: Canada Blocking)

### "How does country detection work? Can customers use VPNs to bypass?"
→ Read: [FAQ](faq.md) (Section: Country Detection & Geolocation)

### "I want to integrate with my React/Next.js frontend"
→ See: [Compatibility Guide](../COMPAT-LAYER-GUIDE.md) (Section: Headless Integration)

### "What changed in the latest version?"
→ Check: [Changelog](changelog.md)

### "I'm getting an error. How do I troubleshoot?"
→ See: [Admin Guide](admin-guide.md) (Section: Troubleshooting)  
→ Or: [FAQ](faq.md) (Section: Troubleshooting)

### "How do I customize the checkout error message?"
→ See: [Admin Guide](admin-guide.md) (Section: Customizing Messages)

### "Does this work with WooCommerce Subscriptions?"
→ See: [FAQ](faq.md) (Section: Compatibility)

### "How do I test the plugin before going live?"
→ See: [Admin Guide](admin-guide.md) (Section: Testing Your Configuration)  
→ Or: [Testing Guide](testing.md)

---

## 📊 Documentation Statistics

| Document | Lines | Words | Read Time |
|----------|-------|-------|-----------|
| Admin Guide | 1,200+ | 10,000+ | 45 min |
| FAQ | 800+ | 7,000+ | 30 min |
| Changelog | 600+ | 4,500+ | 20 min |
| Testing Guide | 300+ | 2,500+ | 15 min |
| **Total** | **2,900+** | **24,000+** | **110 min** |

---

## 🖼️ Screenshots Reference

The Admin Guide references 17 screenshots for visual guidance:

1. `screenshot-01-menu-location.png` - Finding the plugin in admin menu
2. `screenshot-02-default-settings.png` - Default configuration overview
3. `screenshot-03-create-category.png` - Creating product categories
4. `screenshot-04-target-categories.png` - Entering target category slugs
5. `screenshot-05-assign-category.png` - Assigning products to categories
6. `screenshot-06-category-verification.png` - Verifying restrictions work
7. `screenshot-07-product-sku.png` - Setting product SKUs
8. `screenshot-08-target-skus.png` - Entering target SKUs in settings
9. `screenshot-09-checkout-error-message.png` - Customizing error messages
10. `screenshot-10-contact-url.png` - Setting contact page URL
11. `screenshot-11-all-messages.png` - All message customization fields
12. `screenshot-12-block-entire-order.png` - Blocked checkout example
13. `screenshot-13-removal-button.png` - Remove restricted items button
14. `screenshot-14-mixed-cart-options.png` - Mixed cart behavior settings
15. `screenshot-15-additional-countries.png` - Additional countries dropdown
16. `screenshot-16-debug-mode.png` - Debug mode enabled
17. `screenshot-17-reset-button.png` - Reset to defaults button

**Note:** Screenshots should be created before submitting to WordPress.org plugin directory.

---

## 🛠️ Additional Resources

### Development Documentation (root directory)

These files contain technical implementation details for developers:

- `TECHNICAL-SPEC.md` - Architecture and design decisions
- `COMPAT-LAYER-GUIDE.md` - Compatibility layer deep-dive
- `COMPAT-QUICKSTART.md` - 5-minute integration guide
- `TEST-SUITE-SUMMARY.md` - Test suite overview
- Various `IMPLEMENTATION-*.md` files - Feature implementation notes

### External Resources

- **GitHub Repository:** https://github.com/yourusername/wc-conditional-intl-blocker
- **WordPress.org Plugin Page:** https://wordpress.org/plugins/wc-conditional-intl-blocker/
- **Support Forum:** https://wordpress.org/support/plugin/wc-conditional-intl-blocker/
- **Issue Tracker:** https://github.com/yourusername/wc-conditional-intl-blocker/issues

---

## 📝 Contributing to Documentation

Found a typo? Want to improve clarity? Documentation contributions are welcome!

### How to Contribute

1. **Fork the repository** on GitHub
2. **Edit documentation** in the `/docs/` folder
3. **Submit a pull request** with your improvements

### Documentation Style Guide

- Use clear, simple language
- Include code examples where applicable
- Add screenshots for visual steps
- Keep line length under 100 characters
- Use proper Markdown formatting
- Test all code examples before submitting

---

## 🆘 Getting Help

### Can't Find What You're Looking For?

1. **Search the docs:** Use Ctrl+F (Cmd+F on Mac) to search within files
2. **Check the FAQ:** Most common questions are answered there
3. **GitHub Issues:** Search existing issues for similar problems
4. **Ask in the forum:** Post on WordPress.org support forum
5. **Contact support:** your.email@example.com (premium customers)

### Before Asking for Help

Please provide:
- WordPress version
- WooCommerce version
- PHP version
- Active theme and plugins
- Steps to reproduce your issue
- Screenshots (if applicable)
- Error messages (if any)

This helps us help you faster!

---

## 📅 Documentation Updates

This documentation is maintained alongside the plugin. When new versions are released, documentation is updated accordingly.

| Version | Docs Updated | Major Changes |
|---------|--------------|---------------|
| 1.0.0 | 2025-01-XX | Initial documentation release |

**Last Updated:** January 2025  
**Documentation Version:** 1.0.0

---

## 📧 Feedback

Have suggestions for improving the documentation?

- **Open an issue:** [Documentation Feedback](https://github.com/yourusername/wc-conditional-intl-blocker/issues/new?labels=documentation)
- **Email us:** your.email@example.com
- **Tweet us:** @yourtwitterhandle

We appreciate your feedback! 🙏