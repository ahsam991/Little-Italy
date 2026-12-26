# Test Report: 2.2.0 (26 December 2026)

PHP 8.3, MariaDB, Apache, Chromium.

- Free access and Stripe setup checks: 14/14.
- Security and logic regression checks: 41/41.
- Module create/view/edit/delete and user journeys: 26/26.
- Form and heading checks: 4/4. Touch and motion checks: 9/9. Browser walkthrough: 20/20.
- Upgrade SQL: imports on a 2.1.0 schema (not tried with real client data).

Stripe was only tested with signed fake webhook events. No real Stripe account was used.

Not tested: real iPhone or Android hardware, Safari, Firefox, live Hostinger, real GPS, email.

---

# Test Report: 2.1.0 (26 December 2026)

PHP 8.3, MariaDB, Apache, Chromium.

- Security and logic regression checks: 41/41.
- Module create/view/edit/delete and user journeys: 26/26.
- Form and heading checks: 4/4.
- Touch and motion checks (hold to clock in and out, keyboard, menu, reduced motion): 9/9.
- Desktop and 390px screenshots of the main pages: no console errors, no sideways scroll.

Not tested: real iPhone or Android hardware (vibration and swipe), Safari, Firefox, live Hostinger, live Stripe, real GPS, email.

---

# Test Report: 2.0.1 (26 December 2026)

PHP 8.3, MariaDB, Apache with the shipped .htaccess files.

- Security and logic regression checks: 41/41 passed. With only the installer column fix applied, 2.0.0 passed 8 of 41.
- Module create/view/edit/delete and main user journeys: 26/26 passed.
- Employee form and page heading checks: 4/4 passed.
- PHP syntax check: no errors.
- Desktop and mobile screenshots of the main pages: no console errors, no page wider than the screen.
- Upgrade SQL: imports cleanly on a 2.0.0 schema (not tried with real client data).

Not tested: live Hostinger, live Stripe, real phone GPS, real email delivery.

See UPGRADE-2.0.1.md. The report below is the older 2.0.0 one. Its SQLite results did not catch the problems above.

---

# Test Report — Staff & Workforce Management SaaS v2.0.0

Date: 24 December 2026 · PHP 8.3.13 (local) · SQLite driver for local tests
(MySQL/MariaDB is the production target on Hostinger)

## What changed vs v1.1.0

v1.1.0 was a self-hosted product sold with source code. **v2.0.0 is a hosted
monthly-subscription SaaS**: Md hosts one central system, clients are tenants
(organisations) in one database and do **not** receive source code.

- Public site: landing, pricing (Starter £19 / Growth £39 / Pro £79 per month,
  annual = 2 months free), FAQ, Terms/Privacy templates, signup, login.
- Tenant signup: 14-day free trial, no card; creates organisation + company +
  first branch + owner + trialing subscription in one transaction; duplicate
  email blocked; honeypot + security question + rate limiting; email
  verification token flow; onboarding checklist.
- Plans/subscriptions/invoices/billing-events data (79 tables total),
  upgrade SQL from v1.1.0.
- Enforcement on every tenant request: trialing/active full access; past_due
  7-day grace with banner; suspended/expired/cancelled staff blocked, owner
  keeps Billing + data export. Plan limits (employees/companies/branches)
  enforced on create with upgrade message; usage shown on Billing.
- Billing page (owner only): plan, status, trial/renewal dates, usage vs
  limits, upgrade/downgrade, cancel at period end / reactivate, invoice
  history, data export (CSV ZIP), account closure request.
- Stripe-ready without SDK: Checkout, Customer Portal, webhook with signature
  verification (checkout.session.completed, invoice.paid,
  invoice.payment_failed, customer.subscription.updated/deleted). Without
  Stripe keys the system runs in clearly labelled **manual billing mode** —
  it never fakes a card payment.
- Platform Super Admin: tenants list (metadata only), MRR, trials ending,
  suspend/reactivate, extend trial, change plan, mark manual payment, plan
  price/limit editing, billing events, closure confirmation. **No
  impersonation**; super admin cannot browse tenant employee data (403).
- Cron (CLI `php cron.php` + token-protected `/cron/run`): trial expiry,
  past-due grace expiry, trial-ending and payment-failed reminders.
- All v1.1.0 features kept: geofenced clock in/out (demo branch 21 Frith
  Street, London W1D 4RN, 120 m, demo seed only), manager-approved /
  manager-code breaks, rota, leave, recruitment, private documents, payroll
  records/payslips, RBAC, tenant/company isolation. Demo data is now a
  separate demo tenant; production install starts clean (platform admin +
  plans only).

## Results

| Check | Result |
|---|---|
| `php -l` on every PHP file | **59 files, 0 errors** |
| Database tables created by installer | **79 tables** |
| SaaS HTTP test suite | **96/96 checks passed** |
| v1.1 regression suite (geofence/breaks/payroll/leave) | **15/15 checks passed** |
| Fresh-extract ZIP → install → SaaS suite re-run | Passed (see delivery notes) |
| PHP warning scan (landing, pricing, signup, FAQ, terms, privacy, login, billing, platform) | **14/14 pages clean** — no `Warning:`, `Undefined variable`, `Fatal error` or `Notice:` in HTML, with `APP_DEBUG=1` locally so warnings would surface if present |
| Preview recapture | **104 screens** (82 web + 22 mobile), 0 overflow, 0 bad HTTP statuses |

**Pre-delivery fix (24 Dec):** visual QA found `Warning: Undefined variable
$signup` at the bottom of the pricing/landing plan cards — the generator's
`plan_cards(signup=True)` flag leaked into the PHP template as `$signup`,
which no controller supplies. Fixed in the generator and both views
(CTA now shows for logged-out visitors via `empty($user)`), scanned all
views for similar undefined-variable risks (none other found), and shipped
production error handling: `APP_DEBUG=0` in `.env`, PHP errors logged to
`storage/logs/php-errors.log` and never displayed to visitors
(`APP_DEBUG=1` only for local debugging). Suites re-run after the fix:
SaaS **96/96**, regression **15/15**, `php -l` 59 files 0 errors, mobile +
web pricing screenshots visually verified clean with trial CTAs rendering.

SaaS suite coverage: installer + plans seeded (19/39/79, Starter 10/1/1),
public pages + honest payroll wording, super-admin metadata-only (tenant
employee pages 403), demo tenant owner/manager/employee + company isolation,
signup creates tenant+owner+trial, duplicate email blocked, honeypot,
email verification, plan limit blocks 11th employee and 2nd company on
Starter, upgrade in trial lifts limit, tenant A/B isolation, export ZIP
contains only own data with secrets stripped, trial expiry via cron suspends
(employee blocked, owner billing/export still work), manual mark-paid
reactivates, past_due grace then suspension, cancel-at-period-end keeps
access then cancels, annual manual payment, extend trial, platform
suspend/reactivate, closure request + confirm, Stripe webhook bad signature
rejected with no state change, signed invoice.paid reactivates,
payment_failed → past_due, checkout.session.completed activates + plan
change, subscription.deleted → cancelled, duplicate webhook deduped, plan
price editing reflected on pricing page.

## Honest limits (not tested / not included)

- **Live Hostinger + MySQL/MariaDB not tested** — local tests used SQLite
  with the identical schema definition. Do a Hostinger HTTPS install and a
  real phone GPS clock-in test at 21 Frith St before taking paying clients.
- **No live Stripe test** — webhook logic was tested with locally signed
  payloads only. Md must create a Stripe account, Products/Prices and the
  webhook endpoint, then run a Stripe test-mode payment end to end.
- **Payroll is not a statutory HMRC PAYE/NI/pension engine** and does not
  submit RTI. Tax/NI/deductions are manual fields; CSV export feeds an
  accountant/payroll provider.
- Email uses PHP `mail()` only when `MAIL_ENABLED=1`; otherwise verification
  and reminder emails are logged to `storage/logs/`. Real delivery untested.
- Hostinger shared hosting has scale limits (CPU, concurrent users, cron
  frequency). Fine for early clients; move to a VPS as tenants grow.
- Terms/Privacy pages are templates with placeholders — complete Md's
  business details and get them checked before launch.
- No load/performance or penetration testing was performed.
