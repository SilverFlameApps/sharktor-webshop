# Local Performance Plan

Date: 2026-07-05

## Problem

The local WooCommerce admin is slow when WordPress and MariaDB runtime files are bind-mounted from `E:\Docker\Website` into Docker containers.

This is expected on Docker Desktop for Windows: WordPress performs many small file reads/writes, and Windows bind mounts are much slower than Linux filesystem storage for that workload.

## Current Discovery

- WSL 2 is available.
- A dedicated Ubuntu distro was installed at `E:\WSL\SharktorUbuntu`.
- Docker Desktop is already configured with `CustomWslDistroDir` at `E:\Docker\DockerDesktopWSL`, so Docker-managed Linux data should live on E rather than C.
- Docker integration is not currently enabled inside the new `SharktorUbuntu` distro.

## Recommended Fast Path

Use Docker-managed named volumes for active WordPress and MariaDB runtime data.

Why:

- Much faster than Windows bind mounts for WordPress admin.
- Keeps the current Docker Desktop workflow.
- Avoids requiring Docker Desktop WSL integration inside Ubuntu before we can test.
- Docker Desktop data is already configured to live on E.

The optional override file is:

`docker-compose.fast.yml`

Status: implemented and tested.

Fast Docker volumes:

- `sharktor_wordpress_fast`
- `sharktor_mariadb_fast`

The existing local WordPress files and MariaDB data were copied into those volumes. The fast runtime preserved manually created products, including:

- `Sherbert Sour 6%`
- `Tech Paw Socks (WHITE)`

Run the fast runtime with:

```powershell
docker compose -f docker-compose.yml -f docker-compose.fast.yml up -d
```

Stop it with:

```powershell
docker compose -f docker-compose.yml -f docker-compose.fast.yml down
```

Current local URLs remain unchanged:

- http://localhost:8080/
- http://localhost:8080/wp-admin/

## Tradeoff

With named volumes, WordPress runtime files are no longer directly visible under:

`E:\Docker\Website\wordpress`

That is fine for admin testing and plugin/theme experimentation. For code we want to keep in Git later, we should develop a real theme/plugin folder in the repo and mount only that specific folder.

The old bind-mounted runtime folders are still present as a fallback:

- `wordpress/`
- `local-data/mariadb/`

They are no longer the active runtime when using `docker-compose.fast.yml`.

## WSL Option

The more Linux-native option is to enable Docker Desktop WSL integration for `SharktorUbuntu`, then keep project runtime files inside the Ubuntu ext4 filesystem.

This may still be useful later, but the named-volume setup is the fastest thing to test first.
