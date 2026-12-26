# Deploy on Hostinger — SaaS v2.0

> Current version is 2.1.0. Upgrading an existing site? Read UPGRADE-2.1.0.md first.

Step-by-step guide for the **operator only**. You install **one central system** on your own domain. Clients never install anything — they sign up on your site and log in.

Do the steps in order. Short steps, one job at a time.

> **Golden rule:** never send your database password, Stripe secret key, webhook secret, cron token or `.env` file in chat, email or screenshots — to anyone, including support. Type secrets only into Hostinger hPanel, Stripe, or the `.env` file on the server.

---

## Before you start, you need

- [ ] A Hostinger hosting plan with hPanel access.
- [ ] A domain (or a subdomain of a domain you own), e.g. `app.your-domain.example`.
- [ ] The SaaS v2.0 ZIP file.
- [ ] Your business name and address, and a support email address.
- [ ] Optional, for card payments: a Stripe account in your business name. You can launch in manual billing mode first and add Stripe later.

Replace `your-domain.example` with your real domain in every step below.

---

## Step 1 — Create the domain or subdomain in hPanel

1. Log in to Hostinger hPanel.
2. If using a subdomain: go to **Websites → your domain → Subdomains** (or **Domains → Subdomains**), create e.g. `app`, and note the folder it points to.
3. If using a main domain: make sure the domain is added to this hosting plan and points to this server.
4. Note the website folder. It is usually `public_html` for a main domain, or a named folder for a subdomain. You will upload the ZIP there in Step 3.

## Step 2 — Create the MySQL database

1. In hPanel go to **Databases → MySQL Databases**.
2. Create a new database. Give it a clear name, e.g. `staff_saas`.
3. Create a database user with a **strong, unique password**. Save the password in your password manager — not in chat or email.
4. Add the user to the database with **all privileges** for that database.
5. Write down (in your password manager): database name, database user, password, and host (usually `localhost` on Hostinger).

One database holds all tenants. Do not create a database per client.

## Step 3 — Upload the ZIP

1. In hPanel open **Files → File Manager**.
2. Go to the website folder from Step 1 (`public_html` or the subdomain folder).
3. Delete any default placeholder files Hostinger put there (e.g. a default `index.html`), so they do not clash.
4. Upload the SaaS ZIP file.
5. Extract it in that folder.
6. Check the extracted files sit directly in the website folder — you should see `.env`, `cron.php`, `app/`, `public/` and the guide `.md` files. If everything is inside one extra subfolder, move the contents up one level.
7. Delete the ZIP file from the server after extracting.

## Step 4 — Edit `.env` (database lines + APP_URL first)

1. In File Manager, open `.env` in the project root and edit it.
2. Set **only these lines first**:

```env
APP_NAME="Staff & Workforce Management"
APP_URL=https://your-domain.example

DB_HOST=localhost
DB_NAME=your_database_name
DB_USER=your_database_user
DB_PASS=your_database_password
```

Use the exact values from Step 2. `APP_URL` must be the real address, starting with `https://`, with no trailing slash.

3. Then set your business details:

```env
SUPPORT_EMAIL=support@your-domain.example
BUSINESS_NAME=Your Business Name
BUSINESS_ADDRESS=Your business address
APP_COLOR=#2563eb
```

4. Email: set `MAIL_ENABLED=1` and `MAIL_FROM` to an address on your domain if you want password-reset and billing emails. Test this later (Step 11). If mail is off, reset links are not emailed.
5. Manual payment text (used if Stripe is off, and helpful even if Stripe is on):

```env
MANUAL_PAYMENT_INSTRUCTIONS="Pay by bank transfer to ... and email us your business name as the reference."
```

Put your real bank details here only if you want them shown to signed-in tenant owners on the billing page. Never put bank passwords or PINs here.

6. Set a long random `CRON_TOKEN`. Example shape only — invent your own and keep it secret:

```env
CRON_TOKEN=change-this-to-a-long-random-secret
```

7. Leave `APP_DEBUG=0` as shipped. PHP errors are written to `storage/logs/php-errors.log` and are never shown to visitors. Only set `APP_DEBUG=1` temporarily for local debugging, never on the live site.
8. Leave all `STRIPE_*` lines empty for now if you are starting in manual mode. Step 8 covers Stripe.
9. Save the file. Do not download `.env` to share it, and do not screenshot it.

Full list of `.env` keys and what each one does: see `README.md`.

## Step 5 — Turn on HTTPS / SSL

**Do this before testing GPS or Stripe. Both need HTTPS.**

1. In hPanel go to **Websites → your domain → SSL** (or **Security → SSL**).
2. Install the free SSL certificate (Let's Encrypt) for the domain/subdomain.
3. Wait until hPanel shows the certificate as active.
4. Turn on **Force HTTPS** if hPanel offers it.
5. Open `https://your-domain.example` and check the padlock shows with no warning.

If HTTPS is not working, stop and fix it first. Phone GPS clock in/out will not work properly without it, and Stripe requires it.

## Step 6 — Run the installer `/install`

1. Open `https://your-domain.example/install` in your browser.
2. Follow the installer. It creates the database tables, the default plans (Starter £19, Growth £39, Pro £79), and your **platform super admin** account.
3. Use a strong, unique password for the platform super admin. Save it in your password manager. This account can see and manage every tenant — protect it like your bank login.
4. **Clean production start:** do **not** tick demo data for the live service unless you want a separate demo tenant for testing (Step 7). A clean start is safer.
5. Finish the installer and confirm it is **locked** — opening `/install` again must not let you reinstall over live data.
6. Log in and open `/platform`. You should see the platform admin: tenants list, MRR, and plan settings.
7. Open `/`, `/pricing`, `/signup` and `/login` and check they load.

## Step 7 — Demo tenant (optional, testing only)

Demo data helps you test screens before real clients arrive.

- If you install demo data, keep it in its **own separate demo tenant**. Never mix it with a real client.
- Demo logins: `manager@demo.example` and `employee@demo.example`.
- Demo branch: **21 Frith Street, London W1D 4RN**, geofence radius **120 m**. Demo manager break code: **`2468`**.
- Test clock in/out on a real phone at/near that location, and test that clock-in is blocked outside the radius.
- **Before launch:** remove the demo tenant and demo accounts, or change every demo password and change/disable the demo break code. Never leave demo logins active on the live service.

## Step 8 — Stripe card payments (optional)

Skip this step for manual billing mode. In manual mode the billing page shows your `MANUAL_PAYMENT_INSTRUCTIONS`, clients pay by bank transfer, and you mark them paid in `/platform`. The system never fakes a card payment.

To turn Stripe on:

### 8a. Create Products and Prices in Stripe

1. Log in to your Stripe Dashboard. Start in **test mode** if you want to practise first, then repeat in live mode.
2. Go to **Product catalog → Add product**. Create three products: Starter, Growth, Pro.
3. For each product, add two recurring prices in **GBP**:
   - Starter: £19 monthly, and annual = 2 months free (£190 yearly).
   - Growth: £39 monthly, £390 yearly.
   - Pro: £79 monthly, £790 yearly.
   - (Change these if you change your plan prices — but keep Stripe and the platform plan settings in sync.)
4. Copy each **Price ID** (it starts with `price_`). You need 6 Price IDs: monthly + annual for each plan.

### 8b. Paste keys and Price IDs into `.env`

In Stripe go to **Developers → API keys** and copy the publishable key and secret key. Then edit `.env` on the server:

```env
STRIPE_SECRET_KEY=sk_...your secret key...
STRIPE_PUBLISHABLE_KEY=pk_...your publishable key...
STRIPE_PRICE_STARTER_MONTHLY=price_...
STRIPE_PRICE_STARTER_ANNUAL=price_...
STRIPE_PRICE_GROWTH_MONTHLY=price_...
STRIPE_PRICE_GROWTH_ANNUAL=price_...
STRIPE_PRICE_PRO_MONTHLY=price_...
STRIPE_PRICE_PRO_ANNUAL=price_...
```

Type these only into `.env` on the server. **Never send the secret key in chat or email.** Test-mode keys only work with test-mode Price IDs; live keys need live Price IDs. Do not mix them.

### 8c. Create the webhook endpoint

Stripe uses webhooks to tell your system "this client paid / payment failed / subscription ended". Without the webhook, payments will not update accounts automatically.

1. In Stripe go to **Developers → Webhooks → Add endpoint**.
2. Endpoint URL: `https://your-domain.example/stripe/webhook`
3. Select exactly these events:
   - `checkout.session.completed`
   - `invoice.paid`
   - `invoice.payment_failed`
   - `customer.subscription.updated`
   - `customer.subscription.deleted`
4. Save. Stripe shows a **webhook signing secret** (starts with `whsec_`). Copy it into `.env`:

```env
STRIPE_WEBHOOK_SECRET=whsec_...your webhook secret...
```

5. In Stripe, send a test webhook event and check it shows as delivered (HTTP 200), not failed.

### 8d. Test a real subscription flow

1. Sign up as a test tenant at `/signup`.
2. Go to `/billing` and subscribe with a Stripe test card (test mode) or a small real payment you refund (live mode).
3. Check `/platform`: the tenant shows as active, MRR updates, and a billing event is recorded.
4. Test a failed payment and a cancellation if you can, and watch the tenant move to past due / suspended correctly.

**Live Stripe is untested until you do this on your real domain.** Do not invite paying clients before this test passes.

## Step 9 — Daily cron job

The daily job checks trials ending, past-due grace (7 days) and suspensions. Without it, expired trials and unpaid accounts will not be suspended on time.

Pick **one** method:

**Method A — Hostinger cron job (recommended on shared hosting)**

1. In hPanel go to **Advanced → Cron Jobs**.
2. Create a job that runs **once a day** (e.g. early morning).
3. Command/URL: make it request `https://your-domain.example/cron/run?token=YOUR_CRON_TOKEN` — use the exact `CRON_TOKEN` value from `.env`. If hPanel asks for a command, use the `curl` form hPanel suggests for URL jobs, with that full URL.
4. Keep the token secret. Anyone with the URL can trigger the job.

**Method B — command line**

```bash
php cron.php
```

Run from the project root (the folder containing `cron.php`). Use this if you have SSH/cron command access and prefer it.

After setting it up, trigger it once yourself and check it completes without errors.

## Step 10 — Backups

You are responsible for every client's data. Backups are not optional.

1. In hPanel, check **Files → Backups** (or **Backups** in the website menu). Confirm automatic backups are on for your plan, and note how often they run and how long they are kept.
2. Set your own **database export schedule**: regularly export the MySQL database from phpMyAdmin (hPanel → Databases → phpMyAdmin → Export) and download the file to a safe place **outside** Hostinger.
3. Also back up uploaded files (private documents) — a database backup alone does not restore documents.
4. Keep backups private. They contain every client's personal data. Store them encrypted or in a password-protected location.
5. **Test a restore** before launch, and then regularly: restore into a test database/folder and check you can log in and see data. An untested backup is not a backup.

Suggested minimum: hPanel automatic backups on, plus your own weekly database export kept off-server. Daily exports are better once you have paying clients.

## Step 11 — Go-live checklist

Do not invite clients until every box is ticked.

- [ ] Domain/subdomain loads over HTTPS with a valid padlock, Force HTTPS on.
- [ ] `/install` is locked and cannot be run again.
- [ ] Platform super admin password is strong, unique, and saved in a password manager.
- [ ] Plans and prices checked in `/platform` (Starter £19 / 10 employees / 1 company / 1 branch; Growth £39 / 30 / 2 / 3; Pro £79 / 100 / 5 / 10; 14-day trial; annual = 2 months free) — or changed to your chosen values everywhere, including Stripe.
- [ ] Billing mode decided: Stripe tested end-to-end (Step 8d), **or** manual mode with correct `MANUAL_PAYMENT_INSTRUCTIONS`.
- [ ] Stripe webhook shows successful deliveries (if using Stripe).
- [ ] Daily cron job set up and triggered once successfully.
- [ ] Backups on, one manual database export downloaded, one restore tested.
- [ ] Demo tenant/accounts removed, or demo passwords and break code `2468` changed/disabled.
- [ ] Test tenant signup → trial → add company/branch/employee → clock in/out on a real phone inside and outside the geofence.
- [ ] Manager break approval and manager break code tested.
- [ ] Test tenant hits a plan limit correctly (e.g. Starter cannot add an 11th employee).
- [ ] Suspended test tenant: staff blocked, owner can still open `/billing` and `/billing/export`.
- [ ] Password-reset email arrives (if `MAIL_ENABLED=1`); if not, fix mail settings before launch.
- [ ] Privacy policy, terms, refund/cancellation terms and data-processing terms completed with your real business details and checked (see `OPERATOR-GUIDE.md`). No placeholder text left public.
- [ ] `SUPPORT_EMAIL`, `BUSINESS_NAME`, `BUSINESS_ADDRESS` correct in `.env`.
- [ ] `.env` is not publicly downloadable: opening `https://your-domain.example/.env` in a browser must **not** show the file.

## Step 12 — Troubleshooting

| Problem | Likely cause | Fix |
|---|---|---|
| Blank page / 500 error | Wrong PHP version, missing extension, or bad `.env` line | Set PHP 8+ in hPanel → PHP Configuration. Check `pdo_mysql`, `mbstring`, `json`, `fileinfo`, `openssl` are enabled. Re-check `.env` for typos, missing quotes or spaces. Check hPanel error logs. |
| "Database connection failed" | Wrong `DB_*` values, or user not added to database | Re-copy database name/user from hPanel → MySQL Databases. Confirm the user has privileges on that database. `DB_HOST` is usually `localhost`. |
| `/install` says already installed / locked | Installer already ran | Correct for a live site. Do not unlock it on a live service. For a fresh test, use a new empty database and a test subdomain. |
| Site loads but links/CSS broken | `APP_URL` wrong, or files in an extra subfolder | Set `APP_URL` to the exact `https://` address, no trailing slash. Confirm files are directly in the website folder (Step 3.6). |
| GPS clock-in always blocked / location not found | No HTTPS, phone location off, wrong branch coordinates/radius | Confirm HTTPS padlock. Allow location permission in the phone browser. Check branch latitude/longitude and radius (demo: 21 Frith Street, London W1D 4RN, 120 m). Test outdoors — GPS is weaker indoors. |
| Stripe checkout does not appear | Stripe keys empty or incomplete | That is manual mode. To enable cards, complete Step 8 fully: both keys, all 6 Price IDs, webhook secret. |
| Client paid but account still past due/suspended | Webhook not delivered or wrong secret | Stripe → Developers → Webhooks: check deliveries for errors. Confirm endpoint is `https://your-domain.example/stripe/webhook`, the 5 events are selected, and `STRIPE_WEBHOOK_SECRET` matches that endpoint. |
| Stripe error about price / no such price | Test/live keys mixed with wrong-mode Price IDs | Use test keys with test Price IDs, or live keys with live Price IDs. Re-copy all 6 IDs from the same mode. |
| Trial/past-due accounts never suspend | Cron job not running | Check hPanel cron job exists, runs daily, and the token in the URL matches `CRON_TOKEN` exactly. Trigger it once manually. |
| Password-reset email never arrives | Mail off or sender rejected | Set `MAIL_ENABLED=1` and `MAIL_FROM` to an address on your domain. Check spam. Check hPanel email/DNS (SPF/DKIM) settings for the domain. |
| Uploads/documents fail | Folder permissions or hosting limits | Check storage folders are writable by PHP. Check hPanel PHP upload size limits. Do not move private documents into a public folder to "fix" it. |
| Everything slow with many tenants | Shared hosting limits reached | See scaling notes in `OPERATOR-GUIDE.md`. It may be time for a VPS. |

Still stuck? Note the exact error message, the page, and the time — but never include passwords or secret keys when asking for help.
