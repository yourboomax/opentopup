# Security Policy

OpenTopup handles payments, so security reports get priority.

## Supported versions

Only the latest release on the `main` branch receives security fixes.

## Reporting a vulnerability

Please **do not** open a public issue for security problems.

Use GitHub's private vulnerability reporting (the **Security** tab, then **Report a vulnerability**). Include:

- what is affected (route, driver, file)
- steps to reproduce or a proof of concept
- the impact you expect (for example "an unpaid order can be marked paid")

You will get a first reply within 72 hours. Once a fix is ready we publish an advisory and credit you, unless you prefer to stay anonymous.

## Scope

In scope: the application code in this repository, including payment and supplier drivers, webhook handling, the admin panel and the storefront.

Out of scope: third party gateways and suppliers themselves, findings that need a compromised server or admin account, and the demo mode payment simulator (it is documented as unsafe for production and disabled by default).

## Hardening already in place

Signed webhook verification with timing safe comparison, server side pricing, row locked and idempotent payment handling, rate limits on public forms, a strict Content Security Policy, upload restrictions and an `.htaccess` guard for installs inside `htdocs`. The README lists the details.
