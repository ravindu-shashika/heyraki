# Heyraki Laravel Store (`backend/`)

Laravel e-commerce for Heyraki: storefront (Blade + Tailwind) + admin panel, **Cash on Delivery** checkout, and customer order confirmation emails.

Design reference lives in `../front/` (Next.js mock). This app is the real store.

## Requirements

- PHP 8.3+
- Composer
- Node.js 20+

## Setup

```bash
cd backend
composer install
copy .env.example .env   # Windows
php artisan key:generate

# MariaDB/MySQL — create DB first (WAMP example):
# mysql -u root -e "CREATE DATABASE heyraki CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Then set DB_* in .env (defaults: host 127.0.0.1, database heyraki, user root)

php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

- Storefront: http://127.0.0.1:8000  
- Admin: http://127.0.0.1:8000/admin/login  

### Database (MariaDB)

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=heyraki
DB_USERNAME=root
DB_PASSWORD=
```

On this WAMP setup MariaDB listens on **3307** (MySQL often uses 3306).

### Admin login (seeded)

- Email: `admin@heyraki.com`
- Password: `password`

## Features

- **Blade storefront:** home, shop, product, cart, COD checkout, wishlist, about, teamwear, contact
- **JSON API** for the Next.js app in `../front/`
- **Admin:** brands, categories, products (multi-image + main), banners, orders
- **Checkout:** COD + customer email (`OrderPlacedMail`)

## JSON API (for Next.js `front/`)

Base: `http://127.0.0.1:8000/api`

| Method | Path | Purpose |
|--------|------|---------|
| GET | `/health` | Health check |
| GET | `/banners?placement=` | Active banners |
| GET | `/categories` | Gender → division → subcategory tree |
| GET | `/brands` | Active brands |
| GET | `/products` | Catalog (`q`, `gender`, `division`, `subcategory`, `tag`, `size`, `sort`, `featured`) |
| GET | `/products/{slug}` | Product detail + images |
| POST | `/orders` | Place COD order (`first_name`, `last_name`, `email`, `phone`, `address`, `city`, `items[]`) |
| GET | `/orders/{id}` | Order receipt |

CORS origins: `CORS_ALLOWED_ORIGINS` in `.env` (default `http://localhost:3000`).

Front env: `NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api`

### Product images on the Next.js site

1. Upload images in Admin → Products (JPG/PNG/WebP/SVG stored under `storage/app/public`).
2. Run `php artisan storage:link` once.
3. Set `APP_URL` to the public API origin (e.g. `http://127.0.0.1:8000`) — API returns absolute `image_url`.
4. Front `ProductMedia` always prefers those API image URLs.

## CI/CD

See [`.github/DEPLOY.md`](../.github/DEPLOY.md). GitHub Actions CI runs on push/PR; deploy workflow uses SSH secrets when configured.

## Mail

Default driver is `log` (emails written to `storage/logs/laravel.log`). For real SMTP:

```env
MAIL_MAILER=smtp
MAIL_HOST=...
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=orders@heyraki.com
MAIL_FROM_NAME=Heyraki
MAIL_ADMIN_ADDRESS=admin@heyraki.com
```

## Dev assets

```bash
npm run dev
```

## Notes

- Uploaded images are stored on the `public` disk (`storage/app/public`) — run `php artisan storage:link`.
- Seed loads 17 catalog products with placeholder SVG images and starter banners.
