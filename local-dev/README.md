# Local Development Environment

This folder contains local-only support files for the WordPress/WooCommerce prototype.

## Start WordPress

```powershell
docker compose up -d
```

Open WordPress at:

- http://localhost:8080

Local admin:

- URL: http://localhost:8080/wp-admin/
- Username: `admin`
- Password: `local-dev-change-me`

## Optional Database UI

```powershell
docker compose --profile tools up -d phpmyadmin
```

Open phpMyAdmin at:

- http://localhost:8081

Database values are defined in `.env`. The committed `.env.example` contains safe local defaults; `.env` is ignored by Git.

## Stop

```powershell
docker compose down
```

## Data Locations

- WordPress files: `wordpress/`
- MariaDB files: `local-data/mariadb/`

Both folders are intentionally ignored by Git because they can become large and machine-specific.

## Bootstrap Demo Store

After WordPress and WooCommerce are installed, create/update the local Sharktor/NLC prototype data with:

```powershell
docker compose --profile tools run --rm wpcli wp eval-file /opt/local-dev/scripts/bootstrap-store.php
```

The bootstrap creates:

- Sharktor Brewing and Next Level Cozy product categories.
- Beer/clothing product attributes.
- Demo beer, beer pack, hot sauce, T-shirt, and socks products.
- Brand landing pages:
  - http://localhost:8080/
  - http://localhost:8080/sharktor-brewing/
  - http://localhost:8080/next-level-cozy/

Featured products on these pages use WooCommerce's built-in featured toggle. In admin, edit a product and mark it as featured from the product visibility controls, or use the star icon in the Products list.

## Local Performance Notes

The local Docker setup enables PHP OPcache and small MariaDB tuning defaults. After changing `docker-compose.yml` or files under `local-dev/php/` or `local-dev/mariadb/`, restart the containers:

```powershell
docker compose restart
```

If admin remains slow, the biggest remaining factor is usually Docker Desktop's bind-mounted Windows filesystem. Raising Docker Desktop's CPU and memory allocation can help; moving the WordPress files into a Docker-managed Linux volume would be faster but may consume more space on the Docker/WSL disk.

## Faster Runtime

For faster WooCommerce admin testing, use the Docker named-volume override:

```powershell
docker compose -f docker-compose.yml -f docker-compose.fast.yml up -d
```

This stores active WordPress and MariaDB runtime data in Docker-managed Linux volumes instead of Windows bind mounts.

The fast runtime is now the recommended local mode.

It uses:

- `sharktor_wordpress_fast`
- `sharktor_mariadb_fast`

The old bind-mounted folders remain available as a fallback, but they are slower:

- `wordpress/`
- `local-data/mariadb/`

Stop the fast runtime with:

```powershell
docker compose -f docker-compose.yml -f docker-compose.fast.yml down
```
