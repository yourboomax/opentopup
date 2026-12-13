<div align="center">

# OpenTopup

**An open source top up store you can actually ship.**
Games, pulsa, data packages, e-wallets and PLN tokens with checkout, live invoices,
an admin panel, pluggable payment gateways and H2H suppliers.

[![CI](https://github.com/yourboomax/opentopup/actions/workflows/ci.yml/badge.svg)](https://github.com/yourboomax/opentopup/actions/workflows/ci.yml)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![React 19](https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black)
![Inertia 3](https://img.shields.io/badge/Inertia-3-9553E9)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind-4-38BDF8?logo=tailwindcss&logoColor=white)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![License MIT](https://img.shields.io/badge/license-MIT-green)

[Bahasa Indonesia](README.md) · **English**

[Features](#features) · [Quick start](#quick-start) · [Architecture](#architecture) · [Extending](#extending) · [Security](#security)

![Home page](docs/screenshots/home.png)

</div>

## Why OpenTopup

Most top up store scripts are closed, hard to audit and tied to one supplier. OpenTopup is a clean Laravel 12 codebase that you can read in an afternoon, rebrand in five minutes and connect to the payment gateway and supplier you already use.

- **Runs anywhere PHP runs.** XAMPP on your laptop, a cheap shared host or a VPS. SQLite for a zero config demo, MySQL or MariaDB in production.
- **Real flow, not a mockup.** Order, pay, get the serial number. The demo drivers let you click through the whole thing without any account.
- **Built to be extended.** Payment gateways, H2H suppliers and nickname checkers are small driver classes behind clear interfaces.
- **Security first.** Signed webhooks, server side prices, rate limits, CSP and no mass assignment shortcuts, with tests for the parts that matter.

## Screenshots

| Product page with Check ID                               | Order confirmation                                           |
| -------------------------------------------------------- | ------------------------------------------------------------ |
| ![Product page](docs/screenshots/product.png)            | ![Checkout](docs/screenshots/checkout.png)                   |
| **Invoice waiting for payment**                          | **Invoice delivered**                                        |
| ![Pending invoice](docs/screenshots/invoice-pending.png) | ![Completed invoice](docs/screenshots/invoice-completed.png) |
| **Admin dashboard**                                      | **Dark mode**                                                |
| ![Admin dashboard](docs/screenshots/admin-dashboard.png) | ![Dark mode](docs/screenshots/home-dark.png)                 |

<details>
<summary>More screenshots</summary>

| Mobile                                 | Admin orders                                 | Admin product editor                                  |
| -------------------------------------- | -------------------------------------------- | ----------------------------------------------------- |
| ![Mobile](docs/screenshots/mobile.png) | ![Orders](docs/screenshots/admin-orders.png) | ![Product editor](docs/screenshots/admin-product.png) |

| Flash sale                                     | Promo code at checkout                    | FAQ                              |
| ---------------------------------------------- | ----------------------------------------- | -------------------------------- |
| ![Flash sale](docs/screenshots/flash-sale.png) | ![Promo code](docs/screenshots/promo.png) | ![FAQ](docs/screenshots/faq.png) |

| Buyer account                                  | Order update email                         |
| ---------------------------------------------- | ------------------------------------------ |
| ![Buyer account](docs/screenshots/account.png) | ![Order email](docs/screenshots/email.png) |

![Showcase section](docs/screenshots/showcase.png)

</details>

A fresh install ships with its own demo catalog. The screenshots above use the Omnisaku catalog, this is what `php artisan migrate --seed` gives you:

![Bundled demo catalog](docs/screenshots/demo-catalog.png)

## Features

**Storefront**

- Hero slider, popular products, category filter and a `Ctrl K` search palette
- Product page in four steps: account details, item, payment method, contact
- Check ID: shows the in game nickname before the buyer pays
- Fees per payment method shown upfront, with min and max amounts per method
- Order confirmation dialog, then a live invoice that refreshes itself every few seconds
- QR codes for QRIS, bank and virtual account details with copy buttons, countdown timer
- Order lookup by invoice number, with phone numbers and emails partly masked
- Unique transfer codes: manual transfers get a few rupiah on top (never more than Rp 999), so every unpaid order waits for a different amount
- Flash sales per item with a countdown and stock bar, plus promo codes at checkout (percent or fixed, quotas, per buyer limits)
- Order updates by email through any SMTP server: waiting for payment, paid, delivered with the serial number, failed and refunded. Optional WhatsApp copies through Fonnte, off by default
- Buyer accounts: sign in with a code sent by email (no password), order history, and game IDs filled in from earlier orders
- FAQ, terms, privacy and refund pages that payment gateways ask for, filled in with your store details
- Open Graph previews for WhatsApp and social links, `sitemap.xml` and `robots.txt`
- Dark mode, fully responsive, Bahasa Indonesia first with English, Framer Motion animations

**Admin panel**

- Dashboard with revenue chart, order health and top products
- Orders: search, filter, confirm manual payments, refunds, resend to the supplier, webhook log
- Members: search buyer accounts, see their orders and what they spent, delete an account on request
- Products with their items (nominal) and flash sales, categories, payment methods, hero banners and promo codes
- Pages: edit the FAQ and legal pages in Markdown, or keep the bundled text
- Settings: store name, logo, brand colors, contact details and announcement bar, live without a deploy
- Email alerts for the owner: a new manual transfer to check, a failed delivery and, if wanted, every paid order
- In Bahasa Indonesia by default, with an ID/EN switch

**Integrations**

| Kind              | Drivers                                                                                 |
| ----------------- | --------------------------------------------------------------------------------------- |
| Payment gateways  | Manual transfer and QRIS (works out of the box), Tripay, Midtrans, Duitku               |
| Fulfillment (H2H) | Demo (instant success), Omnisaku, Digiflazz                                             |
| Check ID          | Demo, Omnisaku                                                                          |
| Order updates     | Email through any SMTP server, WhatsApp through Fonnte (optional, off by default)       |
| Catalog import    | `php artisan omnisaku:sync` imports games, PPOB and premium apps with images and prices |

## Quick start

You need PHP 8.2 or newer, Composer, Node.js 20 or newer and npm.

### Option A: `php artisan serve` with SQLite (two minutes)

```bash
git clone https://github.com/yourboomax/opentopup.git
cd opentopup
composer run setup
php artisan serve
```

`composer run setup` installs the dependencies, creates `.env`, an SQLite database with demo data and builds the frontend. Open http://127.0.0.1:8000.

### Option B: XAMPP with MySQL

1. Clone or copy the project into `htdocs`, for example `C:\xampp\htdocs\opentopup` or `/Applications/XAMPP/xamppfiles/htdocs/opentopup`.
2. Start Apache and MySQL, then create an empty database called `opentopup` in phpMyAdmin.
3. In the project folder:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

4. Edit `.env`:

   ```dotenv
   APP_URL=http://localhost/opentopup/public
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=opentopup
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Build and seed:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   npm install
   npm run build
   ```

6. Open http://localhost/opentopup/public.

> [!TIP]
> On macOS and Linux, Apache may run as a different user than your terminal. If you see a 500 error, make `storage` and `bootstrap/cache` writable for it, for example `chmod -R 777 storage bootstrap/cache` on a local machine only.

The project root ships with an `.htaccess` that refuses everything outside `public/`, so `.env`, the database and logs stay private even when the whole folder sits inside `htdocs`.

### Demo login

|             |                     |
| ----------- | ------------------- |
| Admin panel | `/admin`            |
| Email       | `admin@example.com` |
| Password    | `password`          |

This login only exists on a local install. With `APP_ENV=production` the seeder never uses `password`: it takes `STORE_ADMIN_EMAIL` and `STORE_ADMIN_PASSWORD` from `.env`, or creates a random password and prints it once. `php artisan store:admin` creates another admin or resets a password at any time.

### Try the full flow

1. Open any product, enter an ID such as `123456789` and zone `2345`, press **Check ID**.
2. Pick an item, pick QRIS or a bank and order.
3. On the invoice press **Simulate payment**. The order goes paid, processing and completed within a second and shows a serial number.

IDs that end with `0000` are rejected by the demo drivers on purpose, so you can try the failure, retry and refund paths too.

To try a buyer account, open `/login` and enter any email. With `MAIL_MAILER=log` the code and the order update emails are written to `storage/logs/laravel.log` instead of being sent.

### Load a real catalog from Omnisaku

[Omnisaku](https://omnisaku.com/dokumentasi-api) publishes a free development key that can read its catalog. Put a key in `.env` and run:

```bash
php artisan omnisaku:sync --replace
```

This imports around 200 products and 2,700 items (games, pulsa, PLN tokens, TV and premium apps) with images, applies your markup (`CATALOG_MARKUP_PERCENT`) and replaces the bundled demo catalog. Run it again any time to refresh prices. Admin choices such as category, popularity and hidden products are kept.

With a development or production key from your own Omnisaku account, set `FULFILLMENT_PROVIDER=omnisaku` and `ACCOUNT_CHECKER=omnisaku` to send paid orders to Omnisaku and check nicknames for real. The shared catalog key from their docs only reads products, orders and Check ID answer `catalog_only` with it.

In Development (`osk_test_` keys) orders stay processing for 30 seconds, then the last four digits of the ID decide: `1111` fails and refunds, `3333` stays processing, anything else succeeds with `SN-TEST`. IDs ending in `0000` are not found by Check ID.

## Configuration

Everything lives in `.env`. The most important keys:

| Key                                         | What it does                                                                                     |
| ------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| `APP_NAME`                                  | Store name on first install. After that, use Admin > Settings                                    |
| `STORE_DEMO_MODE`                           | Shows the Simulate payment button. **Must be `false` in production**                             |
| `STORE_ADMIN_EMAIL`, `STORE_ADMIN_PASSWORD` | First admin created by `db:seed`. Empty password: `password` locally, random in production       |
| `STORE_ORDER_EXPIRY_MINUTES`                | How long a buyer has to pay                                                                      |
| `STORE_UNIQUE_CODE_MAX`                     | Largest unique code added to manual transfers, `999` by default, `0` turns it off                |
| `STORE_INVOICE_PREFIX`                      | Invoice numbers look like `OT-261213-K7QX9P2M`                                                   |
| `QUEUE_CONNECTION`                          | `sync` delivers inside the payment request. Use `database` plus a worker in production           |
| `FULFILLMENT_PROVIDER`                      | `demo`, `omnisaku` or `digiflazz`                                                                |
| `ACCOUNT_CHECKER`                           | `demo`, `omnisaku` or `none`                                                                     |
| `TRIPAY_*`, `MIDTRANS_*`, `DUITKU_*`        | Gateway credentials. Leave empty until you have a merchant account                               |
| `OMNISAKU_*`, `DIGIFLAZZ_*`                 | Supplier credentials                                                                             |
| `CATALOG_SYNC_SCHEDULE`                     | `daily` (default), `hourly` or `off`: refreshes Omnisaku prices of products already in the store |
| `MAIL_*`                                    | SMTP for order updates and sign in codes. `log` (default) writes them to `storage/logs`          |
| `ORDER_MAIL`                                | `false` stops the order update emails. Sign in codes still go out                                |
| `WHATSAPP_DRIVER`, `FONNTE_TOKEN`           | `none` (default), `fonnte` or `log`. Test with `php artisan whatsapp:test 08...`                 |
| `STORE_SHOWCASE`, `STORE_REPOSITORY_URL`    | Public demo extras: a clone this repo section and the catalog partner                            |

Brand defaults (name, colors, contact) live in one place, `config/store.php`, and are editable from the admin panel.

## Architecture

```mermaid
sequenceDiagram
    participant B as Buyer
    participant S as OpenTopup
    participant G as Payment gateway
    participant P as Supplier (H2H)
    B->>S: Checkout (StoreOrderRequest)
    S->>S: CreateOrder reads prices and fees from the database
    S->>G: createPayment()
    G-->>B: QR, VA number or payment page
    G->>S: Signed webhook
    S->>S: MarkOrderPaid (row lock, amount check, idempotent)
    S->>P: FulfillOrder job, purchase()
    P-->>S: Result or signed webhook
    S-->>B: Invoice shows the serial number
```

```text
app/
├── Actions/          Business logic: CreateOrder, MarkOrderPaid, SyncOmnisakuCatalog, ...
├── AccountCheck/     Check ID drivers behind the AccountChecker contract
├── Enums/            OrderStatus with its allowed transitions, AccountFieldSet, ...
├── Fulfillment/      H2H drivers behind the FulfillmentProvider contract
├── Http/             Thin controllers, Form Requests, the public InvoiceResource
├── Integrations/     API clients (Omnisaku)
├── Jobs/             FulfillOrder, never retried automatically so nothing is bought twice
├── Models/           Eloquent models, queries live in named scopes
├── Mail/             OrderUpdateMail and LoginCodeMail, plain HTML that works in every mail client
├── Observers/        OrderObserver: every status change updates the buyer and moves promo and flash sale counts
├── Payments/         Gateway drivers behind the PaymentGateway contract
└── WhatsApp/         WhatsApp drivers behind the WhatsAppSender contract, OrderMessage texts
resources/js/
├── pages/Store       Home, Product, Invoice, Lookup
├── pages/Admin       Dashboard, Orders, Products, Categories, PaymentMethods, Banners, Settings
├── components/       UI primitives, store and admin components
└── lib/              i18n, Ziggy routes, theme, formatting
```

A few decisions worth knowing:

- **Prices are never trusted from the browser.** The checkout only sends IDs. `CreateOrder` reads the price and computes the fee in integer basis points.
- **One place prices an order.** `QuoteOrder` applies the flash sale, then the promo code, then the fee. The product page preview, checkout validation and `CreateOrder` all use it. If the total went up after the buyer confirmed (a flash sale sold out, prices synced), the order is refused instead of charging more.
- **Unpaid orders hold their promo use and flash sale unit** under a row lock, and give them back when they expire or are cancelled, so a quota is never oversold.
- **Orders keep their own copy** of product, item and payment method names, so editing or deleting catalog rows never breaks history.
- **Status changes go through one table** in `OrderStatus::transitions()`. A replayed webhook cannot turn a refunded order back into a completed one.
- **One delivery per order.** `FulfillOrder` claims the order under a row lock before calling the supplier, and suppliers receive the invoice number as reference.
- **A lost webhook does not strand an order.** `orders:refresh` asks the supplier every minute about orders still in delivery, for up to two days. Results that are still pending are not written to the timeline.
- **Account fields are presets in code** (`AccountFieldSet`), each with strict validation, instead of free form JSON from the database.
- **Buyers and admins never share a session.** Buyers live in their own `customers` table behind the `customer` guard, and a sign in code proves they own the email, so orders placed with it before join their history.

## Extending

### Adding a payment gateway

1. Create a class that implements `App\Payments\Contracts\PaymentGateway`. Extending `HttpGateway` gives you config access, an HTTP client and safe error handling.

   ```php
   class XenditGateway extends HttpGateway
   {
       protected function name(): string
       {
           return 'xendit';
       }

       public function createPayment(Order $order): PaymentInstruction
       {
           $this->requireConfig('secret_key');
           // Call the gateway, then describe how the buyer pays.
           return new PaymentInstruction(type: InstructionType::Redirect, checkoutUrl: $url);
       }

       public function parseWebhook(Request $request): PaymentNotification
       {
           // Verify the signature on the raw body with hash_equals().
           // Throw InvalidWebhookSignature when it does not match.
       }

       public function acknowledge(PaymentNotification $notification): Response
       {
           return response()->json(['success' => true]);
       }
   }
   ```

2. Register it in a service provider and add its settings to `config/payment.php` so the admin panel offers it:

   ```php
   app(PaymentManager::class)->extend('xendit', fn () => new XenditGateway(config('payment.gateways.xendit')));
   ```

3. Point the gateway's callback to `https://your-store.com/webhooks/payment/xendit`.
4. Add a payment method in Admin > Payment methods with gateway `xendit` and the channel code.

The webhook route, logging, amount check and idempotency are handled for you by `HandlePaymentWebhook`. See `TripayGateway` for a complete example and `tests/Feature/Payments` for the contract tests to copy.

### Adding a fulfillment provider

Implement `App\Fulfillment\Contracts\FulfillmentProvider` with `purchase()`, `checkStatus()` and `parseWebhook()`, each returning a `FulfillmentResult` (success with a serial number, pending or failed). Register it with `app(FulfillmentManager::class)->extend('name', ...)`, list it in `config/fulfillment.php`, then choose it per product or as the store default. Supplier callbacks go to `/webhooks/fulfillment/{name}`. `OmnisakuProvider` and `DigiflazzProvider` are good starting points.

### Adding an account checker

Implement `App\AccountCheck\Contracts\AccountChecker::check()` and return `AccountCheckResult::found($nickname)` or `notFound()`. Register it with `app(AccountCheckManager::class)->extend('name', ...)` and set `ACCOUNT_CHECKER=name`.

### Adding a WhatsApp gateway

Implement `App\WhatsApp\Contracts\WhatsAppSender::send()` and throw `WhatsAppException` when the gateway refuses the message. Register it with `app(WhatsAppManager::class)->extend('name', ...)` and set `WHATSAPP_DRIVER=name`. `FonnteSender` is a good starting point. Which statuses send an update, by email and WhatsApp alike, is set in `store.order_updates` in `config/store.php`.

### Adding a new kind of buyer input

Add a case to `App\Enums\AccountFieldSet` with its fields, validation rules and how it maps to the supplier's customer number. The product page form, checkout validation and Check ID pick it up automatically.

## Security

Written with a pentester looking over the shoulder:

- **Webhooks** are verified with each gateway's signature scheme on the raw body and `hash_equals`. Unconfigured secrets reject everything. The order must belong to the gateway that sent the webhook and the paid amount must cover the total.
- **Prices and fees** are recomputed on the server. The browser only sends IDs.
- **Validation** lives in Form Requests. Account fields use strict regexes, unknown keys are rejected, models use explicit `$fillable` and `is_admin` is never fillable.
- **Rate limits** on checkout, invoice lookup, Check ID, promo codes, search, webhooks, sign in codes and admin login.
- **Buyer sign in codes** have 6 digits, are stored only as an HMAC for 10 minutes and are burned after 5 wrong tries. At most three go out per address every ten minutes.
- **Pages** written by admins are Markdown with raw HTML stripped and `javascript:` links refused.
- **Unguessable invoices** (8 random characters from a 32 letter alphabet) and masked contact details on public pages.
- **Content Security Policy** with per request nonces, plus `nosniff`, frame and referrer headers.
- **Uploads** accept JPG, PNG and WebP only (no SVG) and are stored under random names.
- **Banner links** reject `javascript:`, `data:` and protocol relative URLs.
- **Admin routes** are not even listed in the JavaScript route map for visitors.
- **XAMPP guard**: the root `.htaccess` keeps `.env` and friends out of reach.

Found a vulnerability? Please read [SECURITY.md](SECURITY.md).

## Going live checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `STORE_DEMO_MODE=false`, `STORE_SHOWCASE=false`
- [ ] HTTPS everywhere, `APP_URL` set to the https address
- [ ] Admin with your own email and a strong password (`STORE_ADMIN_*` before seeding, or `php artisan store:admin`), no account left on `password`
- [ ] `QUEUE_CONNECTION=database` and `php artisan queue:work` kept running (Supervisor or a process manager)
- [ ] Cron: `* * * * * php /path/to/artisan schedule:run` (expires unpaid orders, refreshes supplier prices, checks orders still in delivery)
- [ ] SMTP in `MAIL_*` with a real `MAIL_FROM_ADDRESS` on your own domain, checked by signing in at `/login`
- [ ] Only if you want WhatsApp copies: `WHATSAPP_DRIVER=fonnte` with `FONNTE_TOKEN`, checked with `php artisan whatsapp:test 08...`
- [ ] FAQ, terms, privacy and refund pages read through and adjusted in Admin > Pages
- [ ] Admin alerts addressed and switched on in Admin > Settings
- [ ] Gateway and supplier credentials in `.env`, webhook URLs registered on their dashboards
- [ ] `php artisan config:cache route:cache view:cache`

## Testing

```bash
php artisan test
```

197 Pest tests cover the checkout, rate limits, invoice privacy, every gateway and supplier signature (valid, forged and unconfigured), replayed webhooks, single delivery per order, promo quotas and flash sale stock, order emails and WhatsApp messages, buyer sign in codes, catalog sync and admin access rules. They run on SQLite by default and also pass on MySQL and MariaDB.

```bash
composer run check   # everything CI runs, in CI order. Also runs before every git push.
npm run types        # TypeScript
composer lint:check  # Pint (needs PHP 8.3+, lives in tools/pint)
```

See [CONTRIBUTING.md](CONTRIBUTING.md#before-you-push) for the pre-push hook.

## Roadmap

- [x] Customer accounts with order history and saved IDs
- [ ] Balance top up and reseller pricing tiers
- [x] Promo codes and flash sale pricing
- [x] Unique transfer codes for manual bank payments
- [ ] More gateways (Xendit, iPaymu) and suppliers (VIP Reseller, Apigames)
- [x] WhatsApp notifications (optional)
- [x] Email notifications
- [x] Admin in Bahasa Indonesia and English
- [ ] Role based staff accounts
- [ ] Docker setup and one click deploy guides

Ideas and pull requests are welcome, see [CONTRIBUTING.md](CONTRIBUTING.md).

## Third-party assets

- **Demo covers** in `public/images/demo/covers` are designed for this project (gradient, layout and type). Each one shows the official logo or app icon of its product, taken from the Omnisaku catalog and Wikimedia Commons. Those logos are trademarks of their owners and are included only to make the demo recognizable. Replace them before going live.
- **Product and brand names and logos** such as Mobile Legends, Free Fire, Valorant, Telkomsel, DANA, GoPay or Netflix are trademarks of their respective owners. They label demo products only and do not imply endorsement.
- **Catalog images** loaded through `omnisaku:sync` are served from Omnisaku and belong to their owners. They are not part of this repository. Replace them with artwork you have the rights to before going live.
- **Plus Jakarta Sans**, **Oxanium** and **JetBrains Mono** are licensed under the SIL Open Font License and **Lucide** icons under the ISC license.

## Contributing

Bug reports, features and translations are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) and the [Code of Conduct](CODE_OF_CONDUCT.md) first.

## License

[MIT](LICENSE). Use it, rebrand it, sell with it.
