# Operator Guide — Running the SaaS

For **Md, the operator**. You host one central Staff & Workforce Management system. Clients are tenants who pay a monthly subscription. They do not get source code and they do not run their own copy.

That means **you** carry: hosting, backups, security, support, and GDPR processor duties. This guide is how you run it day to day.

Install steps are in `DEPLOY-HOSTINGER-SAAS.md`. Client-side use is in `ADMIN-GUIDE.md`.

> Never send database passwords, Stripe secret keys, webhook secrets, cron tokens or `.env` contents in chat or email. Secrets live only in hPanel, Stripe and `.env` on the server.

---

## 1. Your platform admin: `/platform`

Log in with the platform super admin account created by `/install`, then open `/platform`. Only you should have this account. Never share it, never use it as a day-to-day client login.

In `/platform` you can:

- **See all tenants** — business name, owner contact, plan, status (trial / active / past due / suspended / closed), trial end date, employee/company/branch counts against plan limits.
- **See MRR** (monthly recurring revenue) — the total monthly value of active subscriptions. Use it to track growth; reconcile it against Stripe/bank monthly.
- **See trials ending soon** — who needs a reminder before their 14 days run out.
- **Suspend / reactivate** a tenant manually (e.g. non-payment outside the automatic flow, abuse, or a client who paid by bank transfer after suspension).
- **Extend a trial** — e.g. give a good prospect a few extra days. Agree it with the client first, and note why.
- **Change a tenant's plan** — upgrade/downgrade. Check the new limits fit their current employees/companies/branches before downgrading.
- **Mark a manual payment as paid** — for bank-transfer clients (manual billing mode, or a one-off manual payment). Only mark paid after the money is actually in your bank.
- **View billing events** — payments, failures, plan changes, suspensions. Your audit trail when a client asks "what happened to my account?"
- **Give free access** to a business that should not pay. It stays open with no payment reminders and is left out of MRR, but plan limits still apply. "End free access" starts the 7-day grace period. Cancel any Stripe card subscription in Stripe first.
- **Check Stripe setup** to see which keys and Price IDs are still missing.
- **Edit plan prices and limits** — Starter/Growth/Pro prices, employee/company/branch limits, trial length, grace period.

### No impersonation — metadata only

The tenant list shows **metadata only**: names, plan, status, counts, dates. You do **not** log in as a client, and there is no "view as tenant" impersonation.

- Do not ask clients for their passwords. Ever.
- If a client reports a problem, ask for screenshots (with personal data covered if possible), the page name, the time, and what they clicked.
- If you truly need to see client data to fix a support issue, get the client's clear written permission first, look only at what is needed, and note it in your support record.
- This protects clients' staff data — and protects you.

### Editing plans and prices — Stripe warning

You can edit plan prices/limits in `/platform`, **but Stripe does not follow automatically**:

- A Stripe Price cannot be edited after creation. A price change needs a **new Stripe Price**, then paste the new Price ID into `.env` (`STRIPE_PRICE_*` lines).
- Existing Stripe subscribers keep paying their old price until their subscription is moved to the new price in Stripe. Decide and tell clients before changing what they pay.
- Limit changes (employees/companies/branches) apply in the app. Check no existing tenant is suddenly over a lowered limit without warning.

Full pricing-change procedure: section 9 below.

---

## 2. Subscription lifecycle, explained

| Stage | What happens | What you do |
|---|---|---|
| **Trial** (14 days, no card) | Full access within plan limits. | Watch trials ending in `/platform`. Send a friendly reminder before day 14. |
| **Active** | Paid by Stripe card or manual payment marked paid. | Nothing, unless payment fails. |
| **Past due** | Payment failed or period ended unpaid. **7-day grace period.** Client warned. | Check billing events. Contact the client: card expired? Bank transfer sent? Help them fix it inside the grace period. |
| **Suspended** | Grace over, still unpaid — or trial ended with no subscription. Staff/managers lose normal access. **Owner keeps `/billing` and `/billing/export` access** to pay or export data. | Do not delete data. If they pay, reactivate. If they want to leave, point them to export. |
| **Reactivated** | Payment received. Full access returns. | Confirm with the client that staff can log in again. |
| **Closed** | Owner closes the account, or you close it under your terms after notice. | Export first. Delete after the retention period (section 6). |

The daily cron job (`/cron/run?token=...` or `php cron.php`) moves tenants through trial-end, past-due and suspension automatically. If cron stops, suspensions stop — check it in your weekly routine.

Defaults, all changeable: 14-day trial, Starter £19/mo (10 employees / 1 company / 1 branch), Growth £39/mo (30 / 2 / 3), Pro £79/mo (100 / 5 / 10), annual = 2 months free, GBP, 7-day past-due grace.

**Manual billing mode:** with no Stripe keys in `.env`, clients pay by bank transfer/contact using `MANUAL_PAYMENT_INSTRUCTIONS`, and you mark them paid in `/platform`. Never mark paid before money clears. Never fake a card payment — there is no card option without Stripe.

---

## 3. Daily routine (10 minutes)

- [ ] Open `/platform`: new signups? Trials ending in the next 3 days? Past-due or suspended tenants?
- [ ] Check billing events for failed payments. Message those clients the same day — most failures are expired cards.
- [ ] Check support inbox (`SUPPORT_EMAIL`). Reply, or at least acknowledge, same working day.
- [ ] Quick site check: `/`, `/login`, `/pricing` load over HTTPS.

## 4. Weekly routine

- [ ] Confirm the daily cron job ran (hPanel cron history / no build-up of expired trials still showing active).
- [ ] Confirm backups ran. Download a fresh database export and keep it off-server (section 7).
- [ ] Review suspended tenants: chase payment, offer export, or start closure under your terms. Do not let suspended data sit forever.
- [ ] Review trials that ended without subscribing: one polite follow-up, then close per your retention policy.
- [ ] Check Hostinger usage in hPanel: disk space, bandwidth, database size. Watch the trend, not just today.
- [ ] Check for PHP/Hostinger notices and security updates (section 8).

## 5. Monthly routine

- [ ] Reconcile MRR in `/platform` against Stripe payouts and bank transfers. Investigate any gap.
- [ ] Test a backup restore (section 7). Monthly is the minimum once you have paying clients.
- [ ] Review plans/prices: are limits right? Are clients hitting limits and upgrading, or leaving?
- [ ] Review support tickets for repeated problems — fix the cause, update help text/guides.
- [ ] Check SSL certificate expiry (free certificates auto-renew, but verify), domain renewal date, and Hostinger plan renewal date. Put renewals in your calendar with early reminders. A lapsed domain stops every client.
- [ ] Export your own records for your accountant: subscriptions, invoices/receipts, hosting and Stripe fees.

---

## 6. Support process

1. **One support channel.** Use `SUPPORT_EMAIL` everywhere (site, billing page, emails). Check it daily.
2. **Acknowledge fast, fix properly.** Same-working-day acknowledgement. Give a realistic time for the fix; do not promise what shared hosting cannot do.
3. **Ask for the right details:** business name, page/route, what they did, exact error text, screenshot, time, phone/browser. **Never ask for passwords or secret keys.**
4. **No impersonation.** Guide the client; do not log in as them (section 1).
5. **Billing problems first.** A client locked out over a failed card is urgent — check billing events, help them pay, reactivate promptly after payment.
6. **Keep a simple log:** date, tenant, problem, fix. Patterns in the log tell you what to improve.
7. **Set expectations in your terms:** support hours, response target, what is not included (e.g. doing their payroll, entering their staff data, statutory HMRC payroll — the system calculates hours/overtime/payslips only, not PAYE/NI/RTI).

---

## 7. Backups and restore test

You hold every client's staff data. Losing it ends the business.

- **hPanel automatic backups:** confirm they are on, how often they run, and how long they are kept. Shared-hosting backups alone are not enough.
- **Your own exports:** download a database export from phpMyAdmin at least weekly (daily is better with paying clients). Also back up uploaded private documents. Keep copies **outside Hostinger**, stored privately/encrypted — they contain personal data.
- **Restore test (monthly):**
  1. Restore the latest export into a test database / test subdomain — never over the live service.
  2. Log in, open a tenant, check employees, attendance and a document download.
  3. Note the date and result. Fix any failure before you need a real restore.
- **If disaster happens:** stop, do not keep writing to a broken database. Restore the last good backup, tell affected clients honestly what happened and what data (if any) was lost, and record it for your GDPR breach process (section 8).

## 8. Security updates and GDPR processor duties

### Security basics

- Strong, unique platform super admin password + password manager. Change it if anyone else ever knew it.
- HTTPS always on. Confirm `https://your-domain.example/.env` does **not** display the file.
- Keep PHP on a supported 8+ version in hPanel. Apply system updates promptly; test on a subdomain/database copy first, back up before updating, and never edit live client data by hand in phpMyAdmin unless you know exactly why.
- Remove demo tenant/accounts before launch; demo break code `2468` must not survive into production.
- Watch for abuse signups (fake trials). Suspend abusive tenants under your terms.
- Review who has access to hPanel, Stripe and the support inbox. Remove access the day someone stops helping you.

### GDPR: you are the processor

Clients (employers) are normally the **data controllers** for their staff data. You, hosting it for them, are the **data processor**. That brings real duties. This checklist is a starting point, **not legal advice** — get your documents checked by a qualified person before launch.

- [ ] **Privacy policy** completed with your real business name/address (`BUSINESS_NAME`, `BUSINESS_ADDRESS`), what data you process, why, retention, client/staff rights, and contact (`SUPPORT_EMAIL`). No placeholder text left public.
- [ ] **Terms of service** completed: subscription, trial, payment, past-due/suspension, cancellation, refunds, acceptable use, support limits, liability, closure and data return.
- [ ] **Data Processing Agreement (DPA)** offered to clients: you process staff data only on their instructions, keep it secure, help with data-subject requests, and delete/return it at the end.
- [ ] **Sub-processors listed:** Hostinger (hosting), Stripe (payments, if used), email provider. Tell clients if these change.
- [ ] **Data export:** tenant owners can export from `/billing/export`, including while suspended. Test it. Never hold data hostage over a billing dispute beyond what your terms/law allow.
- [ ] **Closure and retention:** decide and publish: how long suspended/closed tenant data is kept, when it is deleted, and how backups age out. Then follow it. Delete on schedule; keep a deletion log (tenant, date, method — not the data itself).
- [ ] **Data-subject requests:** if a client's employee contacts you directly, pass it to the client (controller) promptly and help them respond. Do not hand staff data to individuals without the client's instruction.
- [ ] **Breach process, written down before you need it:** contain it (suspend access, change passwords/keys), assess what data was affected, notify affected clients without undue delay so they can meet their own duties, keep a record, and take advice on ICO notification duties.
- [ ] **Minimum data, minimum access:** metadata-only platform admin, no impersonation, support screenshots handled carefully and deleted when no longer needed.
- [ ] Check whether you need ICO registration/data-protection fee as a business processing personal data, and keep it current.

---

## 9. Pricing change procedure

1. Decide new prices/limits and the date they apply. Decide: new clients only, or existing clients too?
2. Update plan prices/limits in `/platform`.
3. **Stripe:** create new Prices in Stripe for the new amounts, paste the new Price IDs into `.env`. Old Price IDs stay valid for existing subscriptions until moved.
4. Update `/pricing` content if it is not automatic, plus `SALES-FEATURE-SHEET.md` and any ads/pages quoting prices.
5. Tell existing clients in advance, in writing, per your terms — what changes, when, and what they need to do. Never silently raise a card charge.
6. Watch the first billing cycle after the change closely for failures and complaints.

## 10. Scaling: Hostinger shared hosting limits

Shared hosting is fine to start. It will not be fine forever.

Warning signs: slow pages at busy times (e.g. morning clock-in rush), database size growing fast, disk/bandwidth near plan limits, cron jobs timing out, Hostinger resource warnings, large report exports failing.

When you see them:

1. Check hPanel resource usage and which tenants/reports are heavy.
2. Reduce load first: archive/delete closed tenants on schedule, keep document sizes sensible, avoid giant exports at peak time.
3. Plan a move to a **VPS** (or a higher hosting tier) **before** clients feel pain: bigger database, more PHP workers, proper cron, better backups.
4. Test the move on a copy, schedule downtime with notice to clients, and keep the old hosting until the new one is proven.
5. Price for it: hosting, Stripe fees, backups, support time and your GDPR/security duties are your costs. £19/month only works if support per client stays small.

## 11. What you must provide to go live

Nothing launches without these — they are yours to supply, not the software's:

- [ ] **Domain** (or subdomain) in your name, pointed at Hostinger, HTTPS working.
- [ ] **Stripe account** in your business name, verified for payouts — or a deliberate decision to launch in manual billing mode.
- [ ] **Business details:** legal business name, address, support email, bank details for manual payments (if used), tax/VAT position checked with your accountant.
- [ ] **Completed legal pages:** privacy policy, terms, DPA, refund/cancellation terms — checked, placeholders removed.
- [ ] **Chosen product name**, checked for existing use/trademark/domain before branding spend. Until then: generic "Staff & Workforce Management".
- [ ] **Tested live:** signup, trial, Stripe or manual payment, webhook, suspension/reactivation, export, real phone GPS clock-in, password-reset email, backup restore. Live Stripe/Hostinger/MySQL/GPS are untested until you test them on the real domain.
- [ ] **Support readiness:** support inbox monitored, response target set, billing-problem process known (section 6).

## 12. Quick reference

| Thing | Where |
|---|---|
| Landing / pricing / signup / login | `/`, `/pricing`, `/signup`, `/login` |
| Client billing and export | `/billing`, `/billing/export` |
| Your platform admin | `/platform` |
| Stripe webhook endpoint | `https://your-domain.example/stripe/webhook` |
| Daily lifecycle job | `/cron/run?token=CRON_TOKEN` or `php cron.php` in project root |
| Install guide | `DEPLOY-HOSTINGER-SAAS.md` |
| Client admin guide | `ADMIN-GUIDE.md` |
| Terms note | `LICENSE-NOTE.md` |
