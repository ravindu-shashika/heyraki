# Heyraki CI/CD (cPanel FTPS — no Terminal needed)

| Workflow | Path |
|----------|------|
| Backend | [`.github/workflows/backend.yml`](workflows/backend.yml) |
| Frontend | [`.github/workflows/frontend.yml`](workflows/frontend.yml) |

CI builds **vendor + Vite assets** and uploads them over FTPS. You do **not** need cPanel Terminal / SSH.

## Production URLs

| Local | Production |
|-------|------------|
| `http://127.0.0.1:8000/api/categories` | `https://heyraki.newgenideas.com/api/categories` |

## GitHub secrets

| Secret | Value |
|--------|-------|
| `FTP_SERVER` | cPanel FTP host |
| `FTP_USERNAME` | FTP user |
| `FTP_PASSWORD` | FTP password |
| `NEXT_PUBLIC_API_URL` | optional — defaults to `https://heyraki.newgenideas.com/api` |

## One-time server `.env` (File Manager)

Edit `api/.env` (already on server — FTPS does **not** overwrite it):

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://heyraki.newgenideas.com/api
CORS_ALLOWED_ORIGINS=https://heyraki.newgenideas.com
SETUP_KEY=pick-a-long-random-string
```

## After each backend deploy — browser only

1. Wait for GitHub **Backend CI/CD** deploy to finish (`vendor/` is included now).
2. Open (use your `SETUP_KEY`):

   `https://heyraki.newgenideas.com/api/setup.php?key=pick-a-long-random-string`

3. You should see **Setup finished** (migrate + storage link + config cache).
4. In File Manager, **delete** `api/public/setup.php`.

## Smoke test

- `https://heyraki.newgenideas.com/api/health`
- `https://heyraki.newgenideas.com/api/categories`
