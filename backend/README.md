# Heyraki Laravel API + Admin (`backend/`)

Laravel backend for Heyraki: **JSON API** (for the Next.js storefront in `../front/`) + **admin panel**. No Blade storefront.

## Requirements

- PHP 8.3+
- Composer
- Node.js 20+ (Vite assets for admin UI)

## Setup

```bash
cd backend
composer install
copy .env.example .env   # Windows
php artisan key:generate

# MariaDB/MySQL — create DB first, then set DB_* in .env

php artisan migrate --seed
# Prefer browser /storage-link on cPanel if symlink() is disabled
php artisan storage:link
npm install
npm run build
php artisan serve
```

- Admin: http://127.0.0.1:8000/admin/login  
- API: http://127.0.0.1:8000/api  

### Database (MariaDB)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=heyraki
DB_USERNAME=root
DB_PASSWORD=
```

### Admin login (seeded)

- Email: `admin@heyraki.com`
- Password: `password`

## Features

- **JSON API** for the Next.js app in `../front/`
- **Admin:** brands, categories, products (multi-image + main), banners, orders
- **Orders:** COD via API + customer email (`OrderPlacedMail`)

## JSON API

Base: `http://127.0.0.1:8000/api`

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/health` | Health check |
| GET | `/banners?placement=` | Active banners |
| GET | `/categories` | Gender → division → subcategory tree |
| GET | `/brands` | Active brands |
| GET | `/products` | Catalog |
| GET | `/products/{slug}` | Product detail + images |
| POST | `/orders` | Place COD order |
| GET | `/orders/{id}` | Order receipt |

CORS: `CORS_ALLOWED_ORIGINS` in `.env`.  
Front local: `NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api`  
Front prod: `NEXT_PUBLIC_API_URL=https://heyraki.newgenideas.com/api/api`

## CI/CD

See [`.github/DEPLOY.md`](../.github/DEPLOY.md).
