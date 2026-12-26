# Staff & Workforce Management

A subscription web app for small businesses such as restaurants and shops. Staff clock in from their phone when they are at the branch, managers approve breaks and leave, and the hours turn into payslip records.

![Home page](docs/screenshots/01-home.png)

## The idea

Small teams often track hours on paper or in group chats. Then nobody is sure who was in, how long the break was, or what the week should cost. This app keeps one record of each shift and lets the right person approve it.

One central system serves many businesses. Each business (a tenant) signs up, gets a 14-day free trial and then pays monthly. It sees only its own data.

| Who | What they do |
|---|---|
| Operator | Hosts the system, sets plans and prices, watches tenants in the platform admin |
| Business owner | Signs up, adds branches and staff, pays the subscription, runs payroll |
| Manager | Builds the rota, approves breaks, attendance and leave |
| Staff | Clock in and out, ask for breaks and leave, read payslips |

## How one shift works

1. The owner or manager creates a shift and assigns a person to it.
2. The person presses and holds "Hold to clock in". The server checks their GPS position against the branch radius.
3. They ask for a break. The manager approves it on the live board, or gives them the branch break code.
4. They clock out. The manager approves the attendance record.
5. The owner generates a draft payroll from approved hours, approves it, and the payslip is ready.

The pictures below come from one run of these steps in a browser, using demo data. The clock-in time was moved back a few hours so the timeline has something to show.

## Screenshots

### Staff, on a phone

| Before the shift | Working | On break |
|---|---|---|
| ![Before clock in](docs/screenshots/10-staff-before.png) | ![Working](docs/screenshots/11-staff-working.png) | ![On break](docs/screenshots/12-staff-on-break.png) |

| Finished | Leave request | Menu |
|---|---|---|
| ![Finished](docs/screenshots/13-staff-finished.png) | ![Leave form](docs/screenshots/14-staff-leave-form.png) | ![Menu](docs/screenshots/15-staff-menu.png) |

<img src="docs/screenshots/16-staff-payslips.png" alt="Payslips on a phone" width="260">

### Manager and owner

The manager sees the break request on the live board.

![Manager live board](docs/screenshots/20-manager-live-board.png)

![Owner dashboard](docs/screenshots/30-owner-dashboard.png)

| Employees | Rota |
|---|---|
| ![Employees](docs/screenshots/31-employees.png) | ![Rota](docs/screenshots/32-rota.png) |

| Generate payroll | Payroll run |
|---|---|
| ![Generate payroll](docs/screenshots/33-generate-payroll.png) | ![Payroll run](docs/screenshots/34-payroll-run.png) |

| Payslip | Reports |
|---|---|
| ![Payslip](docs/screenshots/35-payslip.png) | ![Reports](docs/screenshots/36-reports.png) |

### Signing up and billing

| Pricing | Sign up | Getting started |
|---|---|---|
| ![Pricing](docs/screenshots/02-pricing.png) | ![Sign up](docs/screenshots/03-signup.png) | ![Getting started](docs/screenshots/04-getting-started.png) |

| Billing (owner) | Platform admin (operator) |
|---|---|
| ![Billing](docs/screenshots/37-billing.png) | ![Platform admin](docs/screenshots/40-platform.png) |

## Features

- Several companies and branches per business, within plan limits
- Clock in and out restricted to the branch radius, with the distance recorded
- Breaks that need manager approval or the branch code
- Live attendance board for managers
- Rota, shift assignments, swaps and availability
- Leave types, balances and approvals
- Employee records, with documents stored outside the public folder
- Recruitment, tasks, expenses, assets, announcements and messages
- Draft payroll and payslips from approved hours
- Reports with CSV export
- Roles and permissions, with each business kept separate
- Stripe card billing, or manual bank transfer when no Stripe keys are set
- The platform admin can give any business free access, with no payment

## Plans

| Plan | Price a month | Employees | Companies | Branches |
|---|---|---|---|---|
| Starter | £19 | 10 | 1 | 1 |
| Growth | £39 | 30 | 2 | 3 |
| Pro | £79 | 100 | 5 | 10 |

Every plan starts with a 14-day trial without a card. Yearly billing gives two months free. If a payment is missed there is a 7-day grace period before staff access stops. The owner can still pay or export the data.

## Design

The colours are bottle green and shift yellow, with Bricolage Grotesque for headings and Atkinson Hyperlegible for text. The main element is the day timeline, which shows the rostered shift, worked hours, breaks and the current time. Clocking in needs a short hold so a phone in a pocket records nothing. Animation turns off when the device asks for reduced motion.

## Built with

PHP 8 (a small MVC of its own, no Composer), MySQL or MariaDB, plain CSS and JavaScript, Apache with `.htaccess`. There is no build step.

```
app/          controllers, services, helpers
config/       modules, permissions, table definitions
database/     schema.sql and upgrade files
public/       index.php, static CSS, JS and fonts
resources/    views and icons
routes/       web routes
storage/      private uploads and logs
docs/         guides and screenshots
```

## Run it on your computer

You need PHP 8 with `pdo_mysql`, `mbstring`, `fileinfo` and `openssl`, plus MySQL or MariaDB.

1. Create an empty database and a user for it.
2. Copy `.env.example` to `.env`.
3. In `.env`, set `APP_URL=http://127.0.0.1:8000` and the four `DB_` lines.
4. Start the server: `php -S 127.0.0.1:8000 -t public`
5. Open `http://127.0.0.1:8000/install` and tick demo data if you want it.

Demo logins are `owner@demo.example`, `manager@demo.example` and `employee@demo.example`, all with the password `DemoPass123!`. The demo break code is `2468`. Remove the demo data before real use. Browsers allow GPS only on HTTPS or localhost.

## Put it online

See [docs/DEPLOY-HOSTINGER-SAAS.md](docs/DEPLOY-HOSTINGER-SAAS.md). Other guides:

- [Operator guide](docs/OPERATOR-GUIDE.md)
- [Admin and manager guide](docs/ADMIN-GUIDE.md)
- [Upgrading to 2.2.0](docs/UPGRADE-2.2.0.md), [to 2.1.0](docs/UPGRADE-2.1.0.md) and [to 2.0.1](docs/UPGRADE-2.0.1.md)
- [Test report](docs/TEST-REPORT.md)

## Limits

- Payroll here is a record of hours and pay. It is not HMRC PAYE, National Insurance or RTI software.
- Live Hostinger, live Stripe, real phone GPS, email delivery, Safari and Firefox have not been tested.
- With manual billing, a business can move to a bigger plan before paying.
- A manager with no branch or company access set can see the whole business.
- Monthly salary is turned into an hourly rate by dividing by 160.
- Terms, privacy and licence text still have placeholders.

## Licence

All rights reserved. Clients get access to the hosted service, not the source code. See [docs/LICENSE-NOTE.md](docs/LICENSE-NOTE.md), which is still a draft. Icons are from Lucide (ISC) and fonts are under the SIL Open Font License.
