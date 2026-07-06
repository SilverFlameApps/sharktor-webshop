# Sharktor Brewing Migration - Decision Log

Date: 2026-07-05

## Decision 1 - Candidate Commerce Platform

Status: Recommended

Use WooCommerce as the first implementation path.

Reasoning:

- Open source and self-hostable.
- Matches PHP/MariaDB hosting.
- Provides backend product/order/customer management.
- Has available Shipmondo integration.
- Supports custom theme work without building a full commerce backend.

Risk:

- Shared hosting may be underpowered.
- Plugin quality must be tested, especially payments and age verification.

## Decision 2 - Store Structure

Status: Recommended

Use one WooCommerce store for both Sharktor Brewing and Next Level Cozy.

Reasoning:

- One basket is natural.
- One checkout is simpler.
- One stock/order/payment/shipping backend.
- Brand switcher and filtered shop views can provide the feeling of separate sub-sites.

Possible URL structure:

- `/` or `/beer/` for Sharktor Brewing
- `/next-level-cozy/` for clothing
- `/shop/` for all products
- `/shop/beer/`
- `/shop/clothing/`

Risk:

- Requires careful design so the clothing brand still feels distinct.

## Decision 3 - Hosting

Status: Conditional

The current starter hosting may be acceptable for a proof of concept, but should not be assumed good enough for launch.

Reasoning:

- PHP 8.3 and MariaDB 10.6 match modern WordPress requirements.
- 1 GB RAM, 1 GB disk, 10 MB/s I/O, and 256 IOPS are tight for WooCommerce plus images, plugins, backups, and admin tasks.

Recommendation:

- Prototype on current hosting if convenient.
- Expect to upgrade before launch if admin, checkout, or product browsing is slow.

## Decision 4 - Payments

Status: Investigate before build

Preferred order:

1. Keep OnPay/Clearhaus if a maintained WooCommerce integration exists and test payments work.
2. Use SumUp only if it passes test checkout, capture, refund, webhook, and accounting needs.
3. Do not use PayPal.

Known note:

- The official SumUp WooCommerce plugin exists and supports DKK, cards, Apple Pay/Google Pay depending on account/country configuration, but public support/review signals are mixed enough that it should be tested early.

## Decision 5 - Shipping

Status: Recommended

Use Shipmondo for WooCommerce.

Reasoning:

- Official Shipmondo WooCommerce information describes automatic order transfer, delivery checkout, service point selection, flexible freight rules, label handling, and tracking updates.
- WordPress plugin listing also states support for multiple carriers, service points, free shipping rules, and multi-site stores.

## Decision 6 - Age Verification

Status: Must solve before launch

The new site must include a compliant age-verification flow for alcohol products.

Reasoning:

- Current site loads MitID age-verification script.
- Alefarm reference shop explicitly shows MitID age verification for alcohol/tobacco legislation.

Open questions:

- Use the same Bewise/MitID provider or a WooCommerce-specific provider?
- Apply verification site-wide, on alcohol products only, at checkout, or before browsing?

## Decision 7 - Product Data Model

Status: Recommended

Add structured fields beyond simple product title/price/photo.

Beer fields:

- Brand/storefront
- Beer style
- ABV
- Volume/package size
- Can/bottle/keg
- Allergens
- Origin/country
- Alcohol-free/low alcohol marker
- Freshness/batch/canned date if available
- Deposit/pant handling if relevant

Clothing fields:

- Brand/storefront
- Size
- Color
- Material
- Care instructions
- Fit

Shared fields:

- SKU
- Stock
- Weight
- Shipping class
- Tax class
- Images
- Short description
- Long description

## Decision 8 - Design Direction

Status: Recommended

Move away from the current template-heavy DanDomain look. Use a cleaner collection-first shop with:

- Strong product grid.
- Obvious filters.
- Fast add-to-cart.
- Beer metadata visible on cards.
- Clear bundle/free-shipping messaging.
- Brand switcher.
- Mobile-first checkout.

Reference ideas:

- The Beer Hive: rich beer data and category depth.
- Flying Couch: ABV/style filters and bundle savings messaging.
- Alefarm: clean collection page, simple filtering, free shipping messaging, and MitID age verification.
