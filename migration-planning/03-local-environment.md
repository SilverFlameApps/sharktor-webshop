# Local Environment Status

Date: 2026-07-05

## Goal

Run a local WordPress + WooCommerce prototype for Sharktor Brewing and Next Level Cozy before migrating anything to production hosting.

## Scaffolded

- `docker-compose.yml`
- `.env.example`
- local `.env` ignored by Git
- `local-dev/php/uploads.ini`
- `local-dev/README.md`
- ignored local data folders:
  - `wordpress/`
  - `local-data/`

## Intended Local URLs

- WordPress: http://localhost:8080
- phpMyAdmin, optional tools profile: http://localhost:8081

## Current Status

The local Docker stack is running successfully from `E:\Docker\Website`:

```powershell
docker compose up -d
```

Running containers:

- `sharktor-db`
- `sharktor-wordpress`

WordPress has been installed locally and WooCommerce 10.9.3 is active.

Local admin:

- URL: http://localhost:8080/wp-admin/
- Username: `admin`
- Password: `local-dev-change-me`

Prototype URLs:

- Shop: http://localhost:8080/shop/
- Sharktor Brewing: http://localhost:8080/sharktor-brewing/
- Next Level Cozy: http://localhost:8080/next-level-cozy/

## Demo Store Bootstrap

The repeatable bootstrap script is:

`local-dev/scripts/bootstrap-store.php`

Run it with:

```powershell
docker compose --profile tools run --rm wpcli wp eval-file /opt/local-dev/scripts/bootstrap-store.php
```

It creates/updates:

- Sharktor Brewing and Next Level Cozy product categories.
- Beer and clothing attributes.
- Demo products for beer, beer pack, hot sauce, T-shirt, and socks.
- Simple brand landing pages using WooCommerce product category shortcodes.

## Notes

WP-CLI plugin installation stalled while unpacking WooCommerce on the Windows bind mount. WooCommerce was instead downloaded from the official WordPress.org plugin URL, extracted into `wordpress/wp-content/plugins`, and activated with WP-CLI.
