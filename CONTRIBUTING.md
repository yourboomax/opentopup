# Contributing to OpenTopup

Thanks for helping. Bug fixes, new gateways and suppliers, translations and docs are all welcome.

## Getting started

```bash
git clone https://github.com/yourboomax/opentopup.git
cd opentopup
composer run setup
composer run dev   # artisan serve, queue, logs and Vite together
```

## Before you open a pull request

```bash
php artisan test      # all tests must pass
npm run types         # TypeScript must compile
npm run build         # the production build must succeed
composer lint         # Pint, needs PHP 8.3+ (the app itself supports 8.2)
npm run format        # Prettier with the Tailwind class sorter
```

## Conventions

- **Validation** goes in a Form Request, never `$request->validate()` in a controller.
- **Queries** live in Eloquent scopes or Action classes, not in controllers.
- **Eager load** every relation a page uses. Lazy loading throws outside production on purpose.
- **Migrations** always have a working `down()`.
- **`env()`** is only called inside `config/`.
- **Names** in code are English. Comments explain why, not what.
- **No leftovers** such as `dd()`, `dump()` or `console.log`.
- **User facing text** goes through `__()` in PHP or `t()` in React and gets an entry in `lang/id.json`. Keep it plain: no em dashes and no semicolons.

## Adding a payment gateway or supplier

Follow the "Extending" section of the README. Every new driver needs tests in the style of `tests/Feature/Payments/GatewayContractTest.php` or `tests/Feature/Fulfillment/ProviderContractTest.php`: a valid signature is accepted, a forged one is rejected, and a missing secret rejects everything. Fake HTTP with `Http::fake()`, never call a real API from tests.

## Commits and pull requests

- One topic per pull request, with a short description of the why.
- Screenshots for UI changes, light and dark mode if relevant.
- Never commit `.env`, API keys or real customer data.

## Reporting security issues

Please do not open a public issue. See [SECURITY.md](SECURITY.md).
