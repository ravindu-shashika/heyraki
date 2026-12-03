# Heyraki CI/CD (cPanel FTPS)

Workflows match the split backend / frontend FTPS pattern.

| Workflow | Path | When |
|----------|------|------|
| Backend CI/CD | [`.github/workflows/backend.yml`](workflows/backend.yml) | push/PR → `main` / `master` |
| Frontend CI/CD | [`.github/workflows/frontend.yml`](workflows/frontend.yml) | push/PR → `main` / `master` |

**Deploy jobs** run only on push to `main` / `master` (not on PRs).

## GitHub secrets

Repo → **Settings → Secrets and variables → Actions**

| Secret | Example | Used by |
|--------|---------|---------|
| `FTP_SERVER` | `ftp.heyraki.newgenideas.com` | both deploy jobs |
| `FTP_USERNAME` | cPanel FTP user | both |
| `FTP_PASSWORD` | FTP password | both |
| `NEXT_PUBLIC_API_URL` | `https://api.heyraki.newgenideas.com/api` | front build (deploy) |

Point a subdomain (or rewrite) at `api/public`, then set `NEXT_PUBLIC_API_URL` to that host’s `/api` path.

## What gets uploaded

### Backend → `api/` on the FTP account

- Local: `./backend/`
- Remote: `api/`
- Excludes: `.env`, `vendor/`, `tests/`, storage caches/logs, etc.
- After first deploy on the server: create `api/.env`, run `composer install --no-dev`, `php artisan key:generate`, `php artisan migrate --force`, `php artisan storage:link`, point the subdomain/docroot at `api/public`.

### Frontend → site root `/`

- Local: `./front/out/` (Next.js **static export**)
- Remote: `/` (usually `public_html/`)

## Local check

```bash
# Backend
cd backend && composer install && php artisan test

# Front (writes out/)
cd front && npm ci && NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api npm run build
```
