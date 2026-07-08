# Local WordPress State Snapshot - 2026-07-08

This snapshot records local admin changes that live in the WordPress database or ignored `wordpress/` install directory, so the git history has a non-secret pointer to the current prototype state.

## Active Plugins

- currency-switcher-woocommerce 2.16.6
- google-listings-and-ads 3.7.2
- mailpoet 5.33.1
- onpay-io-for-woocommerce 1.0.52
- sharktor-3d-can 0.1.8
- sharktor-storefront 0.3.1
- shipmondo-for-woocommerce 1.0.5
- woocommerce 10.9.3

## Recently Edited Products

- Doragon Shaku
- Kiki v2
- Close to Koln
- Tech Paw Socks (WHITE)
- Sherbert Sour
- All T-90#2
- Sharktor Mixed Beer Pack
- Sharktor Hot Sauce
- Primal Instinct Shirt
- Tech Paw Socks (YELLOW)

## Local Database Backup

A full local database dump was written to:

`local-data/backups/sharktor-local-latest.sql`

That path is intentionally ignored by git because it can contain SMTP credentials, Google/MailPoet tokens, customer/order data, and other secrets.
