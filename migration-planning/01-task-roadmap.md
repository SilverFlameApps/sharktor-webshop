# Sharktor Brewing Migration - Task Roadmap

Date: 2026-07-05

## Phase 0 - Discovery And Decisions

Goal: Avoid building on wrong assumptions.

Tasks:

- Export or document all current DanDomain products, categories, orders, customers, pages, and redirects.
- Identify exactly how OnPay and Clearhaus are configured today.
- Confirm whether OnPay/Clearhaus can be used from WooCommerce.
- Confirm alcohol age-verification requirements and preferred MitID provider.
- Confirm whether one domain with sub-site paths is acceptable, for example `/` and `/next-level-cozy/`.
- Confirm hosting upgrade options and limits: disk, RAM, PHP memory limit, cron support, file upload limit, backup restore process.

Deliverables:

- Migration inventory.
- Integration decision log.
- Hosting go/no-go note.

## Phase 1 - Local Prototype

Goal: Prove the stack cheaply before touching production.

Tasks:

- Create local WordPress + WooCommerce environment.
- Add demo Sharktor and NLC products.
- Configure categories, attributes, stock, Danish currency, VAT, shipping zones, and checkout basics.
- Install and test Shipmondo plugin in sandbox/test mode if possible.
- Install and test candidate payment plugin(s) in test mode.
- Add age verification plugin/provider.
- Validate shared cart across Sharktor and NLC branded browsing paths.

Deliverables:

- Local working shop.
- Screenshots of product list, product page, cart, checkout, backend product edit.
- Decision on one-store/two-brand approach.

## Phase 2 - Design Direction

Goal: Replace the current design with a cleaner, beer-shop-first experience.

Tasks:

- Build a visual direction using inspiration from The Beer Hive, Flying Couch, and Alefarm.
- Define brand split:
  - Sharktor: brewing, beer, hot sauce, merch.
  - Next Level Cozy: socks/clothing.
- Design common shell:
  - Header with brand switcher.
  - Shared cart.
  - Product filters.
  - Footer with legal, shipping, contact, social, smiley report.
- Design collection/product cards with beer-specific data:
  - ABV
  - style
  - packaging
  - allergens
  - origin
  - stock status
  - alcohol-free/low alcohol marker
- Design clothing-specific product display:
  - size
  - color
  - material
  - care instructions

Deliverables:

- Design brief.
- Page wireframes or static mockups.
- Product data field list.

## Phase 3 - WooCommerce Build

Goal: Build the real site.

Tasks:

- Install WordPress/WooCommerce on staging.
- Configure theme, child theme, and core plugins.
- Build custom theme styling.
- Configure products, attributes, categories, tags, and brands.
- Configure product import workflow.
- Configure payments.
- Configure Shipmondo shipping and delivery checkout.
- Configure transactional emails.
- Configure tax, invoice/order settings, coupons, and stock rules.
- Configure backups, security, caching, and image optimization.

Deliverables:

- Staging shop.
- Admin backend ready for product management.
- Shared cart and checkout.
- Shipping/payment test orders.

## Phase 4 - Data Migration

Goal: Move real content safely.

Tasks:

- Export products from DanDomain if possible.
- Normalize product fields.
- Prepare image migration.
- Import products into WooCommerce.
- Rebuild pages: home, shop, information, about, contact, terms, cancellation, shipping FAQ.
- Map old URLs to new URLs.
- Decide whether customer/order history is migrated or archived separately.

Deliverables:

- Imported product catalog.
- Redirect map.
- Content QA checklist.

## Phase 5 - Testing

Goal: Make sure the shop can take real orders.

Tasks:

- Test desktop and mobile browsing.
- Test Sharktor-only cart.
- Test NLC-only cart.
- Test mixed beer + socks cart.
- Test DKK/EUR behavior if EUR remains needed.
- Test discount codes.
- Test taxes/VAT display.
- Test age verification.
- Test payment authorization, capture, cancellation, refund.
- Test Shipmondo service point selection and label creation.
- Test order emails.
- Test stock reduction.
- Test backup restore.
- Load-test admin/product browsing enough to validate the hosting plan.

Deliverables:

- Test order matrix.
- Launch readiness checklist.
- Hosting performance recommendation.

## Phase 6 - Launch

Goal: Move from DanDomain with minimal disruption.

Tasks:

- Freeze product edits on old site.
- Final product/order export.
- Final import/sync.
- Put old site into maintenance or redirect mode.
- Point DNS/domain to new host.
- Verify SSL.
- Verify checkout live payment.
- Verify Shipmondo live shipment creation.
- Watch logs and orders closely for 48 hours.

Deliverables:

- Live WooCommerce site.
- Post-launch issue list.
- Rollback plan.

## Phase 7 - Improvements

Goal: Polish after the risky migration work is complete.

Tasks:

- Better product photography workflow.
- Bundle/box builder.
- Beer subscription or club.
- Email marketing/newsletter.
- B2B/distribution inquiry flow.
- Advanced filters by ABV, style, brewery, allergens, country, can size.
- SEO cleanup.
- Analytics dashboard.

## Suggested First Build Choice

Start with:

- WordPress + WooCommerce
- One install, one database
- One shared cart
- Brand/category filtering for Sharktor and NLC
- Shipmondo for shipping
- OnPay/Clearhaus if viable, otherwise SumUp after real sandbox checkout testing

Avoid at first:

- Separate WooCommerce installs with a cross-site cart.
- Fully custom commerce backend.
- Headless commerce.
- Complex multi-vendor setup.

Those paths can work, but they add complexity before the core migration risk is understood.
