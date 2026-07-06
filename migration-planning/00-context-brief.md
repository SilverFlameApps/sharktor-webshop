# Sharktor Brewing Website Migration - Context Brief

Date: 2026-07-05

## Current Situation

Sharktor Brewing currently runs `https://sharktorbrewing.com/` on DanDomain Webshop. The live HTML identifies the platform as `DanDomain Webshop`, uses the downloaded `template007_1` asset bundle, and exposes the front page as `SharktorBrewing Store`.

Local template folders:

- `E:\Docker\Website\template007_1` - Sharktor Brewing site
- `E:\Docker\Website\template007_1_copy_copy` - Next Level Cozy sub-site

Both templates are based on the SmartWeb/Rooty `Simpl` theme structure:

- `index.tpl`, `index.closed.tpl`
- `partials/`
- `modules/`
- `assets/css/`, `assets/js/`, `assets/images/`
- Grunt/Sass build tooling

The current Sharktor template includes custom site-switching CSS and hides some default navigation/footer elements. The NLC copy adds `.store-nlc` styling with a warm brown product thumbnail background. The live site also appears to use a custom category visibility script that reads:

`/upload_dir/templates/template007_1/source/settings/settings_values.json`

and hides disallowed categories outside `/basket/`.

## Current Functional Signals

Observed from the live site and templates:

- Product categories include Beers & More, T-Shirts, Merch, Beer Packs, and Hot Sauces.
- Navigation includes Home, Shop catalogue, News, Information, About us, Contact, Terms and conditions, and Cancellation Request.
- Currency choices include DKK and EUR.
- Current settings enable one-step checkout, discount codes, customer accounts, stock handling, product sorting, product categories, related products, and cart persistence.
- Existing templates include checkout modules and OnPay-related JavaScript checks for Apple Pay and Google Pay support.
- A MitID age-verification script is loaded from `mitid.bewise.dk`, which is important for Danish alcohol sales.

## Hosting Snapshot

The provided hosting plan screenshot shows:

- 1 GB disk
- 1 domain slot
- 50 mails/hour
- 100% CPU
- 1 GB RAM
- 10 MB/s I/O
- 256 IOPS
- 5 EP
- 25 NPROC
- 14 daily backups
- LiteSpeed webserver
- PHP 5.2-8.3
- MariaDB 10.6

WordPress recommends PHP 8.3+ and MariaDB 10.6+ or MySQL 8.0+, so the PHP/database versions are suitable. WooCommerce currently recommends WordPress 6.9+, PHP 8.3+, MariaDB 10.6+/MySQL 8.0+, HTTPS, and a WordPress memory limit of at least 256 MB.

The weak points are likely RAM, I/O, disk space, process limits, and having only one domain slot. This can work for a small WooCommerce proof of concept, but production should be performance-tested before launch.

Sources:

- WordPress requirements: https://wordpress.org/about/requirements/
- WooCommerce server recommendations: https://woocommerce.com/document/server-requirements/

## Reference Shop Patterns

The reference shops are useful because they sell beer with less visual clutter and stronger product browsing.

### The Beer Hive

Observed patterns:

- Clear craft-beer category structure.
- Product cards expose category, product name, price, short description, origin, ABV, type, allergens, packaging, and add-to-cart.
- Age control is visible.
- Strong use of category links and newest/popular product lists.

Source: https://thebeerhive.dk/

### Flying Couch

Observed patterns:

- Strong collection page with clear top messaging: bundle savings and free shipping over 499 DKK.
- Useful filters for price, ABV, and style.
- Products expose ABV/style tags directly on cards.
- Beer boxes are separated from individual craft beers.

Source: https://flyingcouch.dk/collections/craft-beer-shop

### Alefarm

Observed patterns:

- Clean collection page with simple availability and price filters.
- Free shipping over 499 DKK is prominent.
- Product list is lightweight and easy to scan.
- Footer/content includes shipping, pickup, distribution, and payment method signals.
- MitID age verification is explicitly shown for alcohol/tobacco compliance.

Source: https://shop.alefarm.dk/collections/all-beers

## Recommended Platform Direction

Use WordPress + WooCommerce as the first serious candidate.

Why:

- Open source base.
- Built-in backend for products, prices, photos, stock, orders, coupons, taxes, categories, attributes, and customers.
- Existing Danish/Nordic shipping and payment integrations.
- MariaDB/PHP hosting matches the stack.
- Lower build cost than a fully custom commerce backend.

Main caution:

- Shared cart across two brands is easier if both Sharktor and NLC live in one WooCommerce store with brand/category filtering, rather than two separate WordPress installs.

Recommended information architecture:

- One WordPress install.
- One WooCommerce store/database.
- Two branded storefront entry points:
  - Sharktor Brewing: beer, hot sauce, merch, packs.
  - Next Level Cozy: socks/clothing.
- One shared cart and checkout.
- Brand switcher in the header.
- Product attributes and categories for filtering by brand, product type, ABV, style, size, allergens, alcohol-free, etc.

This avoids the complexity of cross-site carts and keeps checkout, stock, payments, shipping, taxes, and orders in one backend.

## Payment Direction

Current:

- OnPay API connection.
- Clearhaus payouts/acquiring.

Possible migration:

- First check if the current OnPay/Clearhaus setup can be retained through an official or maintained WooCommerce gateway.
- SumUp is available as a fallback because you are already approved, but the public WordPress plugin has mixed support signals and should be tested before committing.
- Avoid PayPal as requested. If a plugin offers PayPal as an optional alternative method, disable it if possible.

SumUp plugin source:

- https://wordpress.org/plugins/sumup-payment-gateway-for-woocommerce/

## Shipping Direction

Shipmondo is a strong match for WooCommerce.

Observed official/plugin features:

- WooCommerce order and shipment handling.
- Service point / parcel shop selector.
- Rules based on order amount, weight, zip code, or item count.
- Free shipping rules.
- Multiple carriers including GLS, PostNord, dao, Bring, DHL, UPS, DB Schenker, etc.
- Multi-site support according to the WordPress plugin listing.
- Tracking number updates back to shop.

Sources:

- https://shipmondo.com/dk/integrationer/woocommerce/
- https://wordpress.org/plugins/shipmondo-for-woocommerce/

## Compliance / Operational Notes

Alcohol sales in Denmark make age verification a first-class requirement, not an afterthought. The current site loads a MitID age verification script, and Alefarm also displays MitID age verification messaging. The migration plan should include a dedicated legal/compliance task covering:

- Age verification.
- Terms and conditions.
- Privacy policy.
- Cookie consent.
- Returns/cancellation form.
- Danish VAT/tax display.
- Product allergen and alcohol percentage fields.
- Smiley report link if required/relevant.

## Working Recommendation

Build a WooCommerce proof of concept before any custom commerce build. Model the two-brand store as one shop with brand filtering and a shared checkout. Only consider custom Laravel/Node commerce if WooCommerce fails on the shared-brand UX, payment integration, or performance requirements.
