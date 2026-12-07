# My Ecom — Basic E-commerce (Laravel + Tailwind)

Customer store (login chara order, Cash on Delivery) ar admin panel (dashboard, order, stock, product, category, banner).

## Chalano (Docker)

PC-te shudhu Docker lagbe — PHP, Composer, MySQL install korte hobe na.

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
docker compose exec app npm run build
```

| Ki | Kothay |
| --- | --- |
| Store | http://localhost:8001 |
| Admin | http://localhost:8001/admin |
| MySQL (PC theke, jemon TablePlus) | `localhost:3308`, db `my_ecom`, user `my_ecom`, password `secret` |

Port `.env`-e `APP_PORT` ar `FORWARD_DB_PORT` diye bodlano jay (8000/3306 ei PC-te onno project use korche).

**Admin login:** `admin@myecom.test` / `password` — live korar age `.env`-e `ADMIN_EMAIL` / `ADMIN_PASSWORD` bodle tarpor seed korun. Seeder abar chalale existing admin-er password bodlay na.

**Demo data:** `APP_ENV=local` hole seeder 6-ta category, 24-ta product, 3-ta banner ar gato 14 diner sample order banay (ager product thakle skip kore). Shob muche notun kore shuru:

```bash
docker compose exec app php artisan migrate:fresh --seed
```

## Setting (`.env`)

| Key | Default | Kaj |
| --- | --- | --- |
| `APP_NAME` | My Ecom | Store-er nam (header, invoice, title) |
| `APP_TIMEZONE` | Asia/Dhaka | "Ajker sales" ei time onujayi |
| `DELIVERY_INSIDE_DHAKA` | 60 | Dhaka-r bhitore delivery charge (৳) |
| `DELIVERY_OUTSIDE_DHAKA` | 120 | Dhaka-r baire delivery charge (৳) |
| `SHOP_PHONE`, `SHOP_EMAIL`, `SHOP_ADDRESS` | placeholder | Footer, trust strip ar invoice-e dekhay |
| `SHOP_FACEBOOK`, `SHOP_INSTAGRAM`, `SHOP_YOUTUBE` | `#` | Footer social link |

`.env` bodlale: `docker compose exec app php artisan config:clear`.

## Cart ar login koto din thake

| Ki | Koto din | Kivabe |
| --- | --- | --- |
| Customer-er cart | Meyad nai | `carts` table-e save hoy; browser-e `cart_token` cookie (5 bochor, protita visit-e notun kore bare) |
| Admin login | 7 din | `SESSION_LIFETIME=10080`; "Remember me" dileo max 7 din (`config/auth.php` → `admin.remember`) |
| Checkout form-er info, Buy Now item | 7 din | Session-e thake |

Login chara cart chinte shudhu browser-er cookie-i upay. Tai customer cookie clear korle, incognito ba onno browser/phone use korle ager cart pabe na. Chrome cookie 400 din porjonto rakhe, kintu protita visit-e meyad abar bare.

## Stock-er niyom

| Ki holo | Stock |
| --- | --- |
| Customer order place korlo | Kombe |
| Admin Cancel korlo | Ferot ashbe |
| Cancelled order abar Pending/Confirmed korlo | Abar kombe (stock na thakle hobe na) |
| Confirmed / Shipped / Delivered | Change nai |

Protita change `stock_logs`-e thake (admin → Stock → History). `orders.stock_deducted_at` diye ekta order-er stock kokhono dui bar kome ba ferot ashe na. Status: Pending → Confirmed → Shipped → Delivered (Delivered hole COD "Paid"); Delivered-er por ar change hoy na.

## Code structure

Controller patla: FormRequest validate → Service call → redirect + toast. Sob business logic `app/Services`-e; model-e shudhu relation, cast, scope.

```text
app/Http/Controllers/{Admin,Customer}   app/Http/Requests/{Admin,Customer}
app/Services/{Admin,Customer}           app/Services/ImageService.php, SlugService.php
app/Enums                               OfferTag, OrderStatus, DeliveryZone, StockLogType
app/Notifications/Admin                 NewOrderNotification, LowStockNotification
resources/views/{admin,customer,components,errors}
routes/customer.php, routes/admin.php   (admin: /admin, auth:admin)
```

- Service kono kaj allow na korle `App\Exceptions\ServiceException` throw kore → user error toast dekhe (`bootstrap/app.php`).
- Toast: `->with('success', '...')` ba `->with('error', '...')`; JS theke `$dispatch('toast', { type, message })`.
- Design token (color, font, radius) `resources/css/app.css`-er `@theme`-e. Local-e `/design` page-e sob component dekha jay.

## Test

```bash
docker compose exec app php artisan test     # in-memory sqlite, ashol database-e haat dey na
docker compose exec app ./vendor/bin/pint     # code style
```

## Pore ja add kora jay

- bKash / SSLCommerz: `PlaceOrderRequest::PAYMENT_METHODS`-e method add kore `CheckoutService::placeOrder()`-e payment step.
- Admin password change page, ar ekadhik admin.
- Live server-e `php artisan serve`-er bodole nginx/PHP-FPM, `APP_ENV=production`, `APP_DEBUG=false`.
