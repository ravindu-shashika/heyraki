# Heyraki CI/CD (cPanel FTPS — no Terminal needed)

| Workflow | Path |
|----------|------|
| Backend | [`.github/workflows/backend.yml`](workflows/backend.yml) |
| Frontend | [`.github/workflows/frontend.yml`](workflows/frontend.yml) |

CI builds Vite assets and uploads the Laravel app over FTPS. **`vendor/` is not uploaded** (too slow over FTPS) — zip/`vendor` manual upload once (and again after `composer.lock` changes).

## Production URLs

Backend folder on cPanel: `…/heyraki.newgenideas.com/api/`  
`APP_URL` must be `https://heyraki.newgenideas.com/api`

| | Local | Production |
|--|-------|------------|
| API | `http://127.0.0.1:8000/api/categories` | `https://heyraki.newgenideas.com/api/api/categories` |
| Admin | `http://127.0.0.1:8000/admin/login` | `https://heyraki.newgenideas.com/api/admin/login` |

Production: folder `/api` + Laravel API prefix `/api` → **`/api/api/...`**. Admin stays **`/api/admin/...`**.

## GitHub secrets

| Secret | Value |
|--------|-------|
| `FTP_SERVER` | cPanel FTP host |
| `FTP_USERNAME` | FTP user |
| `FTP_PASSWORD` | FTP password |
| `NEXT_PUBLIC_API_URL` | optional — defaults to `https://heyraki.newgenideas.com/api/api` |
| `NEXT_PUBLIC_WHATSAPP_NUMBER` | optional — digits only, country code, no `+` (e.g. `94769980969`). Baked into the static front at **build** time. |

## One-time server `.env` (File Manager)

Edit `api/.env` (already on server — FTPS does **not** overwrite it):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://heyraki.newgenideas.com/api
FRONTEND_URL=https://heyraki.newgenideas.com
CORS_ALLOWED_ORIGINS=https://heyraki.newgenideas.com
SETUP_KEY=pick-a-long-random-string
```

`FRONTEND_URL` is the public storefront (member join links). If omitted and `APP_URL` ends with `/api`, the site root is inferred automatically — still set it explicitly on production.

## Manual `vendor/` (once)

On your PC:

```bash
cd backend
composer install --no-dev --optimize-autoloader
```

Zip the `backend/vendor` folder → File Manager upload/extract into `api/vendor/`.  
Repeat only when dependencies change (`composer.lock`).

## After backend deploy — browser

1. Confirm `api/vendor/` exists on the server.
2. Open: `https://heyraki.newgenideas.com/api/setup.php?key=pick-a-long-random-string`
3. After **Setup finished**, delete `api/public/setup.php`.

## Smoke test

- `https://heyraki.newgenideas.com/api/api/health`
- `https://heyraki.newgenideas.com/api/api/categories`
- `https://heyraki.newgenideas.com/api/admin/login`
