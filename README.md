# Sharktor Brewing / Next Level Cozy Webshop Migration

This repository is the working home for the migration away from DanDomain Webshop toward a self-hosted webshop setup.

## Current Contents

- `migration-planning/` - planning notes, decision log, and roadmap.
- `template007_1/` - downloaded Sharktor Brewing DanDomain/SmartWeb template bundle, kept as reference.
- `template007_1_copy_copy/` - downloaded Next Level Cozy template bundle, kept as reference.

## Direction

The current recommendation is to prototype WordPress + WooCommerce as one shared store with two branded storefront views and one connected basket/checkout.

Planned integrations to validate early:

- Shipmondo for shipping and parcel shops.
- OnPay/Clearhaus via maintained WooCommerce gateway if available.
- SumUp only after real test checkout if OnPay/Clearhaus is not viable.
- MitID/age verification for alcohol compliance.

The DanDomain templates are useful for understanding current branding, structure, and custom behavior, but they should not be ported line-for-line.
