# Lavirax — Multi-store E-commerce (Laravel + Tailwind)

Ek system-e onek online dokan (SaaS). Prottek dokaner nijer subdomain, product, order, stock ar admin panel ache.
Customer login chara-o order korte pare (Cash on Delivery), chaile dokaner account khulte pare.
Prothom dokan "My Ecom" (ager single shop-er data).

## Chalano (Docker)

PC-te shudhu Docker lagbe — PHP, Composer, MySQL install korte hobe na.

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
docker compose exec app npm run build
```

| Container | Kaj |
| --- | --- |
| `app` | Website (`php artisan serve`) |
| `mysql` | Database |
| `queue` | Background kaj: owner-er email ar bell notification (`queue:work`) |
| `scheduler` | `lavirax:billing` protidin 09:00, `lavirax:check-domains` protita 10 minute (`schedule:work`) |

| Ki | Kothay |
| --- | --- |
| Platform (Lavirax main site, signup, My stores) | http://localhost:8001 |
| Prothom dokan (My Ecom) | http://myecom.localhost:8001 |
| Dokaner admin | http://myecom.localhost:8001/admin |
| Super admin (Lavirax staff) | http://localhost:8001/platform (`lavirax@superadmin.com` / `password`) |
| MySQL (PC theke, jemon TablePlus) | `localhost:3308`, db `my_ecom`, user `my_ecom`, password `secret` |

Port `.env`-e `APP_PORT` ar `FORWARD_DB_PORT` diye bodlano jay (8000/3306 ei PC-te onno project use korche).

`*.localhost` Chrome/Firefox nijei PC-te niye ashe, tai subdomain-er jonno `/etc/hosts`-e kichu lagbe na.

**My Ecom-er owner login:** `admin@myecom.test` / `password` (`.env`-e `ADMIN_EMAIL` / `ADMIN_PASSWORD`). Seeder abar chalale existing password bodlay na.

**Demo data:** `APP_ENV=local` hole seeder My Ecom store-e 6-ta category, 24-ta product, 3-ta banner ar gato 14 diner sample order banay (ager product thakle skip kore). Shob muche notun kore shuru:

```bash
docker compose exec app php artisan migrate:fresh --seed
```

## Setting (`.env`)

| Key | Default | Kaj |
| --- | --- | --- |
| `APP_NAME`, `PLATFORM_NAME` | Lavirax | Platform-er nam (main site) |
| `PLATFORM_DOMAIN` | localhost | Main domain; dokan thake `{subdomain}.PLATFORM_DOMAIN`-e |
| `APP_TIMEZONE` | Asia/Dhaka | "Ajker sales" ei time onujayi |
| `DELIVERY_INSIDE_DHAKA`, `DELIVERY_OUTSIDE_DHAKA` | 60, 120 | Notun dokaner default delivery charge (৳) |
| `SHOP_PHONE`, `SHOP_EMAIL`, `SHOP_ADDRESS`, `SHOP_FACEBOOK`… | khali | Prothom dokaner jonno shudhu; khali thakle shop-e dekhay na |
| `LAVIRAX_BKASH`, `LAVIRAX_NAGAD`, `LAVIRAX_BANK` | placeholder | Plan-er taka kothay pathabe (invoice-e dekhay) |
| `LAVIRAX_SERVER_IP` | khali | Nijer domain-er A record-e ei IP dite hoy (settings-e dekhay) |

Dokaner nijer info (nam, logo, phone, delivery charge, color) `.env`-e na, admin → **Settings**-e (niche dekhun).

`.env` bodlale: `docker compose exec app php artisan config:clear`.

## Customer account

Account chara order kora ager motoi chole. Account (header-e 👤 → `/account`) khulle:

- **Login:** mobile number + password. Prottek dokaner customer alada (`customers.store_id`): ek number duita dokane duita alada account hote pare. Guard `customer`, "Keep me logged in" 1 bochor.
- **My orders:** sob order ar status (Pending → Confirmed → Shipped → Delivered). Shudhu account theke kora order dekhay; ek-i number-e guest hishebe kora order account-e jog hoy na, karon number je keu likhte pare.
- **Cart:** login korle guest cart account-er cart-er sathe mile jay. Phone-e login korleo ek-i cart pay (`carts.customer_id`). Logout korle ei browser ar oi cart dekhay na.
- **Checkout:** nam, number ar sheshe deya address nijei bhora thake; order-e `customer_id` boshe. Admin order page-e "Has account" dekhay.
- **Password bhule gele:** ekhono nai (SMS OTP gateway add korle hobe).

**Order SMS:** order place hole ar admin status bodlale (confirmed, shipped, delivered, cancelled) customer-er number-e SMS jay (`OrderSmsService`). Ekhon `SMS_DRIVER=log`, tai SMS `storage/logs/laravel.log`-e lekha hoy. Ashol gateway (SSL Wireless, BulkSMSBD…) lagate `App\Contracts\SmsSender` implement kore `AppServiceProvider`-e driver add korun. SMS fail holeo order atkay na.

## Cart ar login koto din thake

| Ki | Koto din | Kivabe |
| --- | --- | --- |
| Customer-er cart | Meyad nai | `carts` table-e save hoy; browser-e `cart_token` cookie (5 bochor, protita visit-e notun kore bare). Account thakle login korlei je kono device-e |
| Customer login | 1 bochor ("Keep me logged in") | Guard `customer` |
| Admin login | 7 din | `SESSION_LIFETIME=10080`; "Remember me" dileo max 7 din (`config/auth.php` → `admin.remember`) |
| Checkout form-er info, Buy Now item | 7 din | Session-e thake |

Login chara cart chinte shudhu browser-er cookie-i upay. Tai customer cookie clear korle, incognito ba onno browser/phone use korle ager cart pabe na. Chrome cookie 400 din porjonto rakhe, kintu protita visit-e meyad abar bare.

## Multi-store (kivabe dokan alada thake)

- Ekta database. Dokaner protita table-e (category, product, banner, order, stock_logs, cart, newsletter) `store_id` ache.
- Domain theke dokan chena jay (`ResolveStore` middleware):
  - `rahim.localhost` → subdomain `rahim`
  - `rahimshop.com` → verified custom domain
  - Main domain → platform page
  - Ojana subdomain → "Store not found"
- Model-e `BelongsToStore` trait thake. Eta protita query-te nijei `where store_id = current store` boshay, ar notun row-e `store_id` nijei dey. Tai `{product}` / `{order}` URL diye onno dokaner jinish khola jay na (404).
- `users` + `store_user` (role: owner / manager / staff). Ekjon user onek dokane kaj korte pare. Login hoy dokan-wise: je dokane kaj kore na, sekhane login hobe na.
- Bell notification e `store_id` thake, tai dui dokaner user ek dokane onno dokaner alert dekhe na.
- Upload hoy dokan-wise folder-e: `stores/{store_id}/products/...`
- Dokan `suspended` hole customer "closed" page dekhe; owner admin-e dhukte pare.
- Slug, order number, cart token dokan-wise unique; dui dokane same slug thakte pare.

## Staff ar role

Admin → **Staff** page (shudhu owner dekhe). Owner email diye manager ba staff invite kore.

- Email-e ekta link jay. Owner nijeo link-ta copy kore WhatsApp-e pathate pare.
- Link 7 din kaj kore. Abar pathale purono link bondho hoye jay.
- Notun manush link khule nam ar password dey. Agei onno dokane account thakle shudhu password dey.

| Kaj | Owner | Manager | Staff |
| --- | :-: | :-: | :-: |
| Order, stock dekha o update | ✅ | ✅ | ✅ |
| Product, category, banner | ✅ | ✅ | ❌ |
| Dashboard (sales) | ✅ | ✅ | ❌ (Orders page-e jay) |
| Staff invite / role / remove | ✅ | ❌ | ❌ |
| Setting, billing (porer step) | ✅ | ❌ | ❌ |

- Role-er niyom `App\Enums\StoreRole::permissions()`-e. Route-e `can:catalog`, view-e `@can('catalog')` (`App\Enums\Permission`).
- Owner-ke bodlano ba bad deya jay na, ar keu nijeke-o bodlate ba bad dite pare na.
- Bad deya manush porer click-ei logout hoye jay. Tar account thake, shudhu ei dokane dhukte pare na.
- Uporer dan dike nam-e click korle **My profile**: nam, email ar password bodlano jay. Email ba password bodlate current password lage.
- Local-e email jay na, `storage/logs/laravel.log`-e lekha hoy (`MAIL_MAILER=log`).

## Notun dokan (signup)

1. http://localhost:8001 → **Start free trial**. Signup form-e dokaner nam ar web address (`rahim-fashion.localhost`) dite hoy; nam likhle address nijei bhore jay, ar free kina sathe sathe check hoy. Tarpor nijer nam, email ar password.
2. Signup holei dokan toiri hoy:
   - Owner hishebe account toiri hoy.
   - 14 din trial shuru hoy.
   - **Sample data** boshe: 5-ta category, 15-ta product (stock shoho), 1-ta banner (`is_sample = true`). Picture shob dokan share kore (niche "Sample picture" dekhun).
3. Sathe sathe notun dokaner admin-e chole jay, ager thekei login kora obosthay. Setup wizard (`/admin/welcome`):
   - Look: description, logo, color
   - Contact ar delivery charge
   - Ready: ki korte hobe tar list
4. Dashboard-e "Finish setting up" ar "Remove sample data" card thake. Sample muchle owner-er nijer product thake; nijer product thaka sample category-o thake.

- **Login:** main site (`localhost:8001/login`, guard `web`) ar dokaner admin (`{dokan}.localhost:8001/admin/login`, guard `admin`) alada. Karon protita domain-er cookie alada.
- **My stores** (`localhost:8001/stores`): user-er shob dokan, role ar trial-er koto din baki. Ekhan theke notun dokan khola jay.
- **"Open admin":** ekta one-time link banay (`/admin/enter/{token}`). Link 2 minute kaj kore, ekbar-i use kora jay, ar shudhu oi dokane kaj kore (`StoreEntryService`). Dokaner admin-er sidebar-e "My stores" link diye main site-e ferot jawa jay.
- **Code:**
  - `app/Services/Platform`: signup, provisioning, platform login
  - `app/Http/Controllers/Platform` ar `routes/platform.php`

## Super admin (`/platform`)

Lavirax-er nijer team-er jonno. Alada table (`platform_admins`) ar guard (`super`), tai kono dokaner user ekhane dhukte pare na. "Remember me" nai, ar 5 bar bhul password dile 5 minute bondho thake.

- **Dashboard:** koyta dokan; trial, active, payment due ar suspended koyta; ei mashe notun dokan; shob dokaner 30 diner sale; Lavirax-er 6 mashe income; kon trial 7 diner moddhe shesh hocche
- **Invoices / Plans:** niche Billing dekhun
- **Stores:** search (nam, address ba owner-er email), status filter. Detail page-e product, order, sale, team ar activity.
- **Action:**
  - **Suspend:** karon likhe rakha jay. Customer "closed" page dekhe, owner admin-e dhukte pare.
  - **Activate**
  - **Extend trial:** din jog hoy trial-er shesh theke, trial age shesh hoye gele aj theke.
  - **Log in as owner:** support-er jonno, dokaner admin-e upore kalo banner-e dekhay "support viewing".
- **Audit log:** prottek action (login-o) ke, kokhon, kon dokane korlo.
- Password `.env`-e `SUPER_ADMIN_EMAIL` / `SUPER_ADMIN_PASSWORD`; `php artisan db:seed --class=SuperAdminSeeder`

## Billing (plan ar payment)

- **Trial:** notun dokan 14 din shob kichu free (limit nai).
- **Plan:** Starter, Business ar Pro (`PlanSeeder`). Dam, product/team limit ar nijer domain allowed kina super admin → **Plans**-e bodlano jay. Notun dam shudhu notun invoice-e lage. Public page: http://localhost:8001/pricing
- **Owner** (admin → **Billing**): plan ar 1/3/6/12 mash bechhe nile invoice toiri hoy → bKash/Nagad/bank-e taka pathay → transaction ID ar kon number theke pathalo dey → status "Checking payment".
- **Super admin** (→ **Invoices**, sidebar-e koyta check baki): app-e TrxID mile gele **Mark paid**. Dokan oi plan pay, `plan_ends_at` = ager paid shesh (ba aj) + mash, status Active (suspended thakle khule jay). Na mille **Not received** + karon → owner abar pathate pare. Owner duita khetrei bell ar email-e jane.
- **Limit:** trial-er por plan-er beshi product ba team member add kora jay na (`PlanLimitService`). Team = owner chara member + pending invite.
- **Protidin 09:00** `php artisan lavirax:billing` (`BillingCycleService`):

| Kokhon | Ki hoy |
| --- | --- |
| Shesh howar 3 din ar 1 din age | Owner-ke reminder (ekbar kore) |
| Trial/plan shesh | Status "Payment due", shop khola thake |
| Shesh + 7 din (`grace_days`) | Suspended (customer "closed" page dekhe; audit log-e "System") |

  Admin panel-e owner upore banner dekhe (shesh howar 3 din age, payment due, suspended). Scheduler local-e: `docker compose exec app php artisan schedule:work` (Step 9-e docker service hobe).
- **Code:** `app/Services/Admin/{BillingService,PlanLimitService}.php`, `app/Services/SuperAdmin/{InvoiceService,PlanService}.php`, `app/Services/Platform/BillingCycleService.php`, `routes/console.php`

## Nijer domain (rahimshop.com)

Admin → **Settings** → **Own domain** (shudhu owner; trial-e ar je plan-e "own domain" ache):

1. Domain likhe **Add domain** (`https://www.RahimShop.com/` likhleo `rahimshop.com` hishebe save hoy).
2. Page-e DNS record dekhay. Owner ta domain kinechhe jekhane (Namecheap, GoDaddy…) sekhane boshay:
   - `TXT _lavirax.rahimshop.com = lavirax-verify=<token>`: domain tar, eta proman kore
   - `CNAME www → rahim-fashion.lavirax.com` (ar `LAVIRAX_SERVER_IP` dile `A` record)
3. **Check now** chaple, ba protita 10 minute-e `lavirax:check-domains` TXT record khoje. Pele domain "Connected" hoy, ar owner bell ar email-e jane.

Connected howar por:
- Shop `rahimshop.com` ar `www.rahimshop.com` dui-tei khole.
- Subdomain-er shop page 301 redirect kore domain-e jay; admin panel dui jaygay-i kaj kore.
- **Remove** dile shop abar subdomain-e fire ashe.
- Je plan-e own domain nai shei plan-e gele (invoice paid hole) domain nijei khule jay, ar owner-ke bole deya hoy.

**Local-e test:** DNS check kaj korbe na. Super admin → store page → **Mark connected**, ar `/etc/hosts`-e `127.0.0.1 rahimshop.test www.rahimshop.test` add korte hobe. Tarpor http://rahimshop.test:8001 khole. Kaj sheshe domain Remove korun, noile subdomain-er shop domain-e redirect korbe.

## Store settings

Admin → **Settings** (shudhu owner):

- **Shop:** nam (puro platform-e unique), short description, logo
- **Colour theme:** Sage, Ocean, Forest, Royal, Rose ba Charcoal
- **Contact:** phone, email, address
- **Delivery charge:** Dhaka-r bhitore / baire; 0 dile free
- **Social link:** khali rakhle footer-e dekhay na

- `stores.settings` JSON-e save hoy. `StoreSettingsService::applyToConfig()` protita request-e oi dokaner value `config('shop.*')`-e boshay, tai purono view ar service (checkout-er delivery charge, invoice) nijei notun value pay. Protibar default theke shuru kore, tai ek dokaner value onno dokane jay na.
- Theme `App\Enums\StoreTheme`-e. Shop page-e `<x-store-theme />` primary/accent CSS variable bodle dey, admin panel shob shomoy Sage thake.
- Logo `stores/{id}/logo/`-e thake. `<x-store-logo />` logo dekhay, logo na thakle nam-er prothom okkhor dekhay.

## Stock-er niyom

| Ki holo | Stock |
| --- | --- |
| Customer order place korlo | Kombe |
| Admin Cancel korlo | Ferot ashbe |
| Cancelled order abar Pending/Confirmed korlo | Abar kombe (stock na thakle hobe na) |
| Confirmed / Shipped / Delivered | Change nai |

Protita change `stock_logs`-e thake (admin → Stock → History). `orders.stock_deducted_at` diye ekta order-er stock kokhono dui bar kome ba ferot ashe na. Status: Pending → Confirmed → Shipped → Delivered (Delivered hole COD "Paid"); Delivered-er por ar change hoy na.

## Variant (size, color…)

Product form-e "This product has sizes/colors" tick → option (max 3, jemon `Size: S, M, L`, `Color: Red, Blue`) → **Generate variants**. Protita combination (max 100) ekta variant: nijer stock, chaile nijer dam/discount, SKU, chobi, on/off.

| Ki | Niyom |
| --- | --- |
| Stock | Variant-e thake. `products.stock` = chalu variant-gulor jogfol (`StockService` nije rakhe) |
| Dam | Variant-er dam, na thakle product-er dam (product-er discount-o) |
| Cart | Line = `product_id + variant_id`; variant wala product-e variant na dile cart-e jay na |
| Order | `order_items`-e nijer copy: naam, variant (`Size: M`), SKU, dam. Product/variant bodlale ba muchle order bodlay na |
| Cancel / reopen | Oi variant-er stock ferot / abar kome. Variant muche fela hole reopen hoy na |
| Combination muchle | Stock log kore ber hoy; order-e thakle soft delete, na hole delete |
| Variant on/off (product) | On: product-er stock "Moved to variants"; off: shob variant muche form-er stock boshe |
| SKU | Ek dokane unique |
| Low stock | Product-er "alert at" protita variant-e khate; alert variant onujayi |

Purono size/color list (variant-er age) migration `2026_12_09_000002` variant banieche: shob stock prothom variant-e, ar admin-e "Check variant stock" notice thake jotokhon na owner product form save kore.

## Brand, review ar Flash Sale

- **Brand**: Admin → Brands (name, logo). Product form-e brand dite paren (optional). Shop-er list-e brand filter ache; brand delete korle product thake, shudhu brand fanka hoy.
- **Review**: login kora customer, jar order **Delivered**, shei product-e 1ta review (1–5 star + comment) dite pare. Notun review "Pending" thake; Admin → Reviews theke Approve / Hide / Delete. Shudhu approved review shop-e dekhay ar rating-e gona hoy (`products.rating_avg`, `rating_count` — `ReviewService` thik rakhe).
- **Sold count**: card-e "120 sold" = cancel na hoya order-er quantity.
- **Flash Sale**: "Flash Sale" tag deya product home-e dekhay. Settings → Flash Sale countdown-e shesh time dile timer chole; time par hole section nije lukay. Faka rakhle timer chara dekhay.

## Shop template (design)

Owner Settings → **Shop design** theke template bechhe nay. Product, order, setting kichhui bodlay na, shudhu shop dekhte onnorokom lage.

| Template | Kothay |
|---|---|
| Market (default) | `resources/views/customer/`, `resources/css/app.css` |
| Fashion Store | `resources/views/templates/fashion/`, `resources/css/templates/fashion.css` |
| Beauty Store | `resources/views/templates/beauty/`, `resources/css/templates/beauty.css` (home-er brand offer ar category row shudhu ei template-e query hoy) |
| Electronics Store | `resources/views/templates/electronics/`, `resources/css/templates/electronics.css` (wishlist heart ar compare button card-e dekhay) |

- Template-er nijer page na thakle (jemon cart, checkout, account) Market-er page ta template-er layout-er bhitore dekhay (`App\Support\ShopTemplate`).
- Controller-e `view('customer.x')` na, `$this->shopView('x')` likhte hobe; shop page `@extends($shopLayout)` kore.
- **Preview:** store-er member shop-e `?template=fashion` dile shudhu tar session-e oi template dekhe; `?template=off` dile bondho hoy. Customer-ra save kora template-i dekhe.
- **Notun template:** `StoreTemplate` enum-e case, `resources/views/templates/{name}/layouts/app.blade.php` (ar je page gulo alada), `resources/css/templates/{name}.css`, ar `vite.config.js`-er input-e CSS ta.

## Wishlist ar Compare

- **Wishlist:** login kora customer-er jonne (`wishlists` table). Guest heart chaple login page-e jay; login/register korle product ta nije save hoy. Account → My wishlist (`/wishlist`).
- **Compare:** login lage na, session-e thake, ek sathe 4ta product. `/compare` page-e price, rating, brand, category, stock, option pashapashi dekhay.
- Page duto shob template-e chole, kintu heart/compare button ekhon shudhu Electronics Store template-e ache.

## Image kothay thake

Shob image ei server-er disk-e: `storage/app/public/stores/{store id}/…` (`products/`, `logo/`, `demo/`). Link `/storage/…` (`php artisan storage:link` ekbar chalate hobe). `.env`-e `FILESYSTEM_DISK=public`.

**Sample picture (shob notun dokan share kore):** `storage/app/public/sample/` — `category-1…5.webp`, `product-01…15.webp`, `banner.webp` (git-e ache). Kono dokane copy hoy na, database-e shudhu path thake. Owner sample product/category muchle ba picture bodlale ei file delete hoy na: `ImageService` shudhu oi dokaner `stores/{id}/…` file muche. Picture bodlate eki naam-e notun file rakhun (product 800×800, category 600×600, banner 1600×600, WebP). Kon number kon product: `StoreProvisioningService`-er `PRODUCTS` list-er kromo.

VPS-e backup nite `storage/app/public` folder-ta database-er sathe copy korun.

## Rate limit

`throttle:10,1` dokan, route ar visitor (IP ba login) onujayi alada gone (`ThrottlePerStore`). Bangladesh-e onek customer mobile operator-er ek-i IP share kore. Tai ek dokane besi try korle onno dokan ba onno form atkay na. Login-er bhul password-er limit-o dokan onujayi.

## Code structure

Controller patla: FormRequest validate → Service call → redirect + toast. Sob business logic `app/Services`-e; model-e shudhu relation, cast, scope.

```text
app/Http/Controllers/{Admin,Customer}   app/Http/Requests/{Admin,Customer}
app/Services/{Admin,Customer}           app/Services/ImageService.php, SlugService.php
app/Enums                               OfferTag, OrderStatus, DeliveryZone, StockLogType
app/Notifications/Admin                 NewOrderNotification, LowStockNotification
app/Tenancy                             CurrentStore (ei request-er dokan), StoreResolver (host → dokan)
app/Models/Concerns/BelongsToStore.php  store_id scope
app/Http/Middleware                     ResolveStore, EnsureStoreMember
resources/views/{admin,customer,platform,components,errors}
routes/platform.php                     main domain (lavirax)
routes/customer.php, routes/admin.php   dokaner domain (admin: /admin, auth:admin + store.member)
```

- Service kono kaj allow na korle `App\Exceptions\ServiceException` throw kore → user error toast dekhe (`bootstrap/app.php`).
- Toast: `->with('success', '...')` ba `->with('error', '...')`; JS theke `$dispatch('toast', { type, message })`.
- Design token (color, font, radius) `resources/css/app.css`-er `@theme`-e. Local-e `/design` page-e sob component dekha jay.

## Test

Protita test `teststore.localhost`-e chole. Request-er age dokan khali kore deya hoy, tai shudhu domain dekhe dokan chena jay, ashol request-er motoi. Ek dokan theke onno dokaner data dhora jay na, eta `tests/Feature/TenancyTest.php` check kore.

```bash
docker compose exec app php artisan test     # in-memory sqlite, ashol database-e haat dey na
docker compose exec app ./vendor/bin/pint     # code style
```

## Pore ja add kora jay

- Customer password reset (SMS OTP), SMS gateway.
- Live-e nijer domain-er HTTPS: Caddy-r "on-demand TLS" (domain connected kina `/` route diye jiggesh kore) ba Cloudflare for SaaS.
- Plan-er online payment (bKash API): ekhon owner nijei TrxID dey ar super admin hate check kore.
- bKash / SSLCommerz: `PlaceOrderRequest::PAYMENT_METHODS`-e method add kore `CheckoutService::placeOrder()`-e payment step.
- Live server-e `php artisan serve`-er bodole nginx/PHP-FPM, `APP_ENV=production`, `APP_DEBUG=false`, queue worker ar scheduler supervisor/systemd diye.
