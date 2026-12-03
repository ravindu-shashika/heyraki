# Heyraki Front (Next.js)

UI loads catalog, banners, and places COD orders through the Laravel API in `../backend`.

## Setup

```bash
cd front
npm install
copy .env.example .env.local
npm run dev
```

`.env.local`:

```env
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000/api
```

Run Laravel first:

```bash
cd ../backend
php artisan serve
```

- Front: http://localhost:3000  
- API: http://127.0.0.1:8000/api  
- Admin: http://127.0.0.1:8000/admin/login  

## Notes

- Products/images/categories/banners come from the API (admin-managed).
- Checkout is **COD only** via `POST /api/orders` (customer confirmation email from Laravel).
- Cart + wishlist stay in the browser session state.
