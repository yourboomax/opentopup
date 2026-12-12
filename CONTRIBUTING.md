# Contributing to OpenTopup

Thanks for helping. Bug fixes, new gateways and suppliers, translations and docs are all welcome.

## Getting started

```bash
git clone https://github.com/yourboomax/opentopup.git
cd opentopup
composer run setup
composer run dev   # artisan serve, queue, logs and Vite together
```

## Before you push

```bash
composer run check
```

This runs the same checks as CI, in the same order, and stops at the first failure:

1. `composer lint:check` checks PHP style with Pint. It needs PHP 8.3+, the app itself supports 8.2.
2. `npm run format:check` checks every file Prettier understands, Tailwind class order included.
3. `npm run types` compiles the TypeScript.
4. `npm run build` builds the production assets.
5. `composer test` runs the Pest suite on SQLite.

It takes about 15 seconds. Fix style problems with `composer lint` and `npm run format`. Both use the exact versions pinned in the repository (`tools/pint/composer.lock` and `package.json`), which are the ones CI uses. If your editor or an agent formats files for you, point it at `node_modules/.bin/prettier` and `tools/pint/vendor/bin/pint` rather than a global install. Another version can format the same file differently and fail CI.

Use the Node version in `.nvmrc` like CI does (`nvm use` or `fnm use` picks it up). CI also runs the tests on PHP 8.2 to 8.5 and on MySQL, while the local check runs them once on your PHP and SQLite. If you touch syntax or functions newer than PHP 8.2, run `composer test` on PHP 8.2 too.

### The pre-push hook

`composer install`, and so `composer run setup`, points git at the `.githooks` folder. Its `pre-push` hook runs `composer run check` and stops the push when a check fails, so a mistake costs a few seconds locally instead of a failed CI run and an email to the maintainer.

The hook also stops a push in two cases where the result would not match what CI sees:

- The working tree has uncommitted or untracked files. Commit or stash them, or list personal files in `.git/info/exclude`.
- The pushed branch is not the one checked out. Check it out and push from there.

If `core.hooksPath` already points somewhere else, for example a global hooks folder, `composer install` leaves it alone and tells you. Turn the hook on by hand with `git config core.hooksPath .githooks`. Skip it for a single push with `git push --no-verify`.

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

Follow the "Extending" section of the [README](README.en.md#extending). Every new driver needs tests in the style of `tests/Feature/Payments/GatewayContractTest.php` or `tests/Feature/Fulfillment/ProviderContractTest.php`: a valid signature is accepted, a forged one is rejected, and a missing secret rejects everything. Fake HTTP with `Http::fake()`, never call a real API from tests.

## Commits and pull requests

- One topic per pull request, with a short description of the why.
- Screenshots for UI changes, light and dark mode if relevant.
- Never commit `.env`, API keys or real customer data.

## Reporting security issues

Please do not open a public issue. See [SECURITY.md](SECURITY.md).
