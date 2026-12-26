# Admin Guide

For the super admin, company admins and managers who run the Staff & Workforce Management System day to day. Installation is covered separately in `DEPLOY-HOSTINGER.md`.

---

## 1. Structure: organisation > company > branch

The system is multi-company. Data is organised in three levels:

- **Organisation** — the top level, created by the installer. One installation has one organisation (your business group / brand).
- **Company** — a business within the organisation. An organisation can have several companies. Employees, shifts and payroll records belong to a company.
- **Branch** — a location within a company (e.g. a site, shop or office). A company can have several branches. Employees are assigned to a branch so managers only see their own location.

Set up in this order: organisation details → companies → branches → departments / job titles → employees. A single-site business still uses the same structure — create one company and one branch.

**Data separation:** users only see the companies and branches their role allows. A branch manager should not be able to see another company's employees. Always check a new manager's access with their own login before relying on it.

## 2. Roles & permissions

Give every person their own login and the **lowest role that lets them do their job**. Never share an admin account.

| Role | Typical use | Can typically do |
|---|---|---|
| **Super admin** | Owner / system administrator (created by the installer) | Everything: organisation settings, white-label branding, all companies and branches, all users and roles, reports and exports |
| **Company admin** | Admin for one company | Manage that company's branches, employees, shifts, leave, payroll records, recruitment and reports; cannot change organisation-level settings or other companies |
| **Manager** | Branch / team manager | Manage their branch/team: view employees, plan shifts, review attendance, approve leave, view branch reports |
| **Employee** | Staff member | View own profile, own shifts, clock in/out, request leave, view own documents / pay records where enabled |

Exact permission labels may vary slightly by version, but the principle does not: **super admin is for one or two trusted people only.** Day-to-day work should be done as company admin or manager.

Admin housekeeping:

- Complete the forced password change on first login (see deploy guide).
- Disable or remove logins immediately when someone leaves.
- Review the user list regularly — especially anyone with an admin role.
- Remove all demo accounts before going live.

## 3. Employees

- Add each employee under the correct **company and branch**, with department, job title, start date, employment type and contact details.
- Set the employee's pay rate and normal weekly hours where your version stores them — payroll records and overtime views depend on these being right.
- Each employee who needs to log in gets their own user account linked to their employee record. Do not reuse one login for a whole team: attendance and approvals must show **who** did what.
- When someone leaves, mark the employee record as left / inactive and disable their login. Keep the historical record for reports rather than deleting it, unless your data-retention policy requires deletion.
- Employee personal data is sensitive: only enter what you need, and only give access to people who need it. You are responsible for complying with data-protection law (e.g. UK GDPR) for the data you store.

## 4. Attendance

- Employees clock in and out from their own login (phone browser or computer). Each record is tied to the employee, branch and time.
- Managers review attendance for their branch: late arrivals, missed clock-outs and absences.
- Correct obvious mistakes (e.g. a forgotten clock-out) through the attendance edit function so there is a clear record, rather than leaving wrong hours to flow into payroll.
- Agree a simple rule with staff: clock in at the start of the shift, clock out at the end, and tell a manager the same day if they forget.

## 5. Shifts / rota

- Create shifts for a branch and assign employees, or build a weekly rota and publish it so staff can see when they are working.
- Check cover before publishing: every shift filled, no one double-booked, and no one scheduled beyond their agreed hours without approval.
- Handle swap requests through the system where enabled, so the rota stays the single source of truth — not a chat thread.
- Employees see their own upcoming shifts from their login.

## 6. Payroll records — important warning

> ### ⚠ This system is NOT a statutory payroll system
>
> The payroll features record hours, rates and pay amounts for your own internal tracking (e.g. hours worked × hourly rate, overtime, paid / unpaid status, payslip-style summaries). **They do not calculate or submit statutory HMRC PAYE income tax or National Insurance, and they do not replace HMRC-recognised payroll software, RTI submissions, pension auto-enrolment duties, or professional payroll advice.**
>
> You remain responsible for running lawful payroll through a proper payroll provider / HMRC-recognised software and for meeting all tax, National Insurance, pension and minimum-wage obligations. Figures in this system should be reconciled against your official payroll before anyone is paid. If in doubt, ask your accountant or payroll provider.

Using payroll records:

- Create a pay period (e.g. weekly or monthly) per company.
- Pull in approved hours from attendance / shifts, check rates and overtime, and review each employee's total before marking anything paid.
- Mark records **Paid** or **Unpaid** so it is always clear who has been paid and who is still owed.
- Export the period to CSV for your accountant or payroll provider.
- Keep rates up to date when pay changes, and check the current legal minimum wage for your staff's ages — the system will not warn you if a rate falls below it.

## 7. Leave

- Employees request leave from their own login, choosing dates and leave type (e.g. annual leave, sick leave) where configured.
- Managers approve or reject requests for their team, checking rota cover first. The employee can see the decision.
- Set each employee's leave allowance where your version supports balances, and review remaining balances before approving long requests.
- Record sickness absence promptly so attendance, rota and payroll records stay consistent.

## 8. Recruitment

- Create vacancies per company / branch and track applicants through stages (applied → shortlisted → interview → offered → hired / rejected, or your version's equivalent).
- Where the public apply / invite flow is enabled, share the apply link for a vacancy and applications arrive in the system instead of in email. Only share apply links you intend to be public.
- When you hire someone, convert / re-enter them as an employee under the correct company and branch, create their login, and remove applicant data you no longer need to keep.
- Applicant data is personal data: restrict who can see it and delete unsuccessful applications in line with your retention policy.

## 9. Documents — private storage

- Upload employee documents (e.g. contracts, ID / right-to-work copies, certificates) against the employee record.
- Documents are held in **private storage**: they are not placed in a public web folder and are only served to a logged-in user whose role allows access to that employee. Do not move document files into `public_html` or share direct file links outside the system.
- Only upload documents you have a lawful reason to keep, and delete them when your retention policy says to.
- Include uploaded documents in your backups (see `DEPLOY-HOSTINGER.md`, Step 10) and keep backups private — they contain personal data.

## 10. Reports & CSV export

- Use reports to review attendance, hours, overtime, leave, headcount and payroll totals by company, branch and date range.
- Export to **CSV** to open in Excel / Google Sheets or to send to your accountant. Check the date range and company/branch filter before exporting — most "wrong report" problems are a wrong filter.
- Treat exported CSVs as personal data: store them securely, do not email them to personal addresses, and delete copies you no longer need.

## 11. White-label settings

Super admins can brand the system as their own business:

- **Organisation name** — shown in the dashboard, login page and reports. (The `APP_NAME` value in `.env` is the fallback name set at install time.)
- **Logo** — upload your own logo image; use a clear, reasonably sized PNG/JPG.
- **Colours / theme** — set your brand colours where your version supports them, and check the login page and dashboard still have readable contrast afterwards.
- After changing branding, log out and view the login page as staff will see it.

White-labelling changes appearance only; it does not change the licence terms. See `LICENSE-NOTE.md`.

## 12. Routine admin checklist

**Weekly**

- Review attendance exceptions (missed clock-outs, absences).
- Publish next week's rota; approve pending leave and swap requests.
- Check payroll records for the period: hours, overtime, Paid / Unpaid status.

**Monthly**

- Export payroll / hours CSV for your accountant or payroll provider and reconcile with official payroll.
- Review user accounts: remove leavers, check admin roles.
- Confirm backups are running (database + documents) and keep a copy off the hosting account.

**When staff change**

- New starter: employee record → correct company/branch → login with the lowest suitable role → documents uploaded.
- Leaver: mark inactive, disable login the same day, keep or delete records per your retention policy.

## 13. Getting help

For installation problems, see the troubleshooting table in `DEPLOY-HOSTINGER.md`. For support arrangements and licence terms, see `LICENSE-NOTE.md` and the terms supplied by the seller at purchase. Never send your `.env` file, database password or admin password to support — a genuine seller will not ask for them.

## v1.1 exact notes

- Restrict a user to specific companies/branches from **Users & Access → (user) → Roles & company/branch access**. Empty company/branch selection = organisation-wide for admin roles; selections are enforced server-side on every list, view, edit and download.
- Approve attendance before generating payroll; only approved attendance hours are counted. Generating payroll twice for the same period + company is blocked until the first run is cancelled.
- Demo removal: **Branding & Settings → Remove demo data**.

## What's new in v1.1.0

- **Geofenced clock in/out (per branch):** set each branch's address, latitude, longitude, radius (default 120 m, 25–1000 m) and turn the geofence on in **Branches → Edit**. Staff tap **Check my location** on their dashboard, see their distance and Inside/Outside, and the server blocks clock in/out outside the radius (distance is recorded). **GPS requires HTTPS** on Hostinger — enable the free SSL certificate. Demo Company A's branch is preset to **21 Frith Street, London W1D 4RN (51.51354, -0.13114), 120 m, geofence on** so you can demo it; every buyer sets their own branch locations.
- **Breaks need manager approval:** employee taps **Request Break** → manager approves/rejects from the dashboard live board, Break Requests list, or notification → only then can the employee start the break. Break time counts from the actual start and is deducted from worked time.
- **Manager break code alternative:** manager sets a 4–8 digit code per branch (**Branches → open branch → Manager break code**; stored hashed, never shown). Employee enters the code to start a break immediately; wrong codes are audit-logged and lock after 5 failed attempts for 10 minutes. **Demo code for Demo Company A branch: `2468`** — change or disable it before any live use.
- **Clear attendance card:** status, live timer, today's shift, clock in/out times with distance, worked/break totals, big buttons. Managers get a **live board**: who's working, who's on break, pending break requests, clock-in distances.
- Design polish: correct page titles, human-readable labels, collapsed mobile filters, readable scrolling tables, mobile menu close button, tighter employee menu (no payroll admin), globally unique payslip numbers.
- **Upgrading from v1.0.0:** back up, run `database/upgrade-1.0.0-to-1.1.0.sql` in phpMyAdmin, then upload v1.1.0 files over the old ones keeping your `.env`.


---

## SaaS v2.0 — Tenant owner: billing, plan limits, export and closure

*This section is for the **tenant owner** — the person who signed up for the subscription and owns the client account. It applies to the hosted SaaS service, where your business is one tenant in the operator's central system. You do not install anything and you do not receive source code; you log in and use the service.*

*Note on names: in the SaaS service, your tenant is your organisation. The structure inside your account is still company > branch, and the roles above still apply inside your tenant. The platform super admin (`/platform`) belongs to the operator only — tenant owners never use it.*

### Your subscription and trial

- Signup starts a **14-day free trial, no card needed**, with full access within your plan limits.
- Subscribe before the trial ends to keep staff access running. If the trial ends with no subscription, the account is suspended (see below) — your data is not deleted, and you as owner can still open Billing and Export.
- Default plans (the operator may change prices/limits with notice under the terms):

| Plan | Monthly | Annual (2 months free) | Employees | Companies | Branches |
|---|---|---|---|---|---|
| Starter | £19 | £190 | 10 | 1 | 1 |
| Growth | £39 | £390 | 30 | 2 | 3 |
| Pro | £79 | £790 | 100 | 5 | 10 |

### Billing page: `/billing`

Only the tenant owner should use the billing page. From `/billing` you can:

- See your current plan, status (trial / active / past due / suspended), trial end or renewal date, and usage against plan limits.
- Subscribe, upgrade or downgrade your plan, and switch between monthly and annual billing.
- Pay by card through Stripe where the operator has enabled it. Card details go to Stripe, not to this system.
- If card payment is not enabled, the billing page shows manual payment instructions (e.g. bank transfer). Follow them exactly, use the reference asked for, and allow time for the operator to confirm receipt and mark your account paid. There is no card option in manual mode — never enter card details anywhere except the Stripe checkout page.
- Cancel your subscription under the terms shown at signup. Export your data first (below).

Keep the owner email address current: trial-ending, payment-failed and suspension notices go there. Never share the owner login with staff; give managers their own manager logins instead.

### Plan limits — what counts, what happens at the limit

- **Employees:** active employee records in your tenant. Mark leavers inactive promptly so they stop using your allowance, following your retention policy.
- **Companies:** companies created in your tenant. **Branches:** branches across all your companies.
- When you reach a limit, the system blocks adding more (for example, Starter cannot add an 11th employee or a 2nd branch) and tells you to upgrade. Existing records keep working — hitting a limit does not delete data or stop clock in/out for current staff.
- **Upgrading** raises limits straight away once payment is confirmed. **Downgrading** only works if your current employees/companies/branches fit the smaller plan; reduce counts first, and check the effective date shown on the billing page.
- Plan limits are separate from roles/permissions: a manager's company/branch access still controls what they can see inside your tenant, and no user in your tenant can ever see another tenant's data.

### Missed payment, grace period and suspension

1. **Past due:** a card payment fails or a period ends unpaid. You have a **7-day grace period**. Fix the card or make the manual payment inside this window and nothing is interrupted.
2. **Suspended:** grace period over and still unpaid (or trial ended with no subscription). Staff and managers lose normal access, including clock in/out.
3. **You keep owner access to `/billing` and `/billing/export` while suspended**, so you can pay or download your data. Suspension is not deletion.
4. **Reactivated:** once payment is received and confirmed, full access returns for everyone. Tell your managers to check staff can log in again.

If a payment fails, act the same day: expired cards and changed bank details are the usual cause. Contact support via the email shown on the billing page if you have paid by bank transfer and the account still shows past due — include your business name, amount, date and payment reference, never card details or passwords.

### Exporting your data: `/billing/export`

- As tenant owner, open `/billing/export` to download your tenant's data (companies, branches, employees, attendance, shifts, leave and related records as provided by the export).
- Export works during trial, while active, and **while suspended**.
- Export before cancelling or closing, before a big restructure, and keep your own periodic copy for your records.
- Treat exports as personal data: store them securely, limit who can open them, and delete copies you no longer need. Do not email exports to personal addresses.
- Reports inside the system still give CSV exports by company, branch and date range for day-to-day use (see section 10 above). The billing export is your whole-account copy.

### Closing your account

1. Export your data from `/billing/export` and check the files open correctly.
2. Download any private documents and reports you need to keep.
3. Cancel the subscription from `/billing` under the terms, or contact support to close the account.
4. Tell your staff the last day they can log in and clock in/out.
5. After closure, the operator keeps then deletes tenant data under the retention period in the terms/privacy policy. If you need data after closure, ask immediately — after deletion it cannot be recovered.
6. Closure gives you your **data**, not the software: source code is not supplied on signup, during the subscription, or on closure.

### Tenant owner checklist

**At signup:** correct business name and owner email → company and branch set up → branch geofence location/radius set to your real site → employees added with individual logins → manager break code set per branch (never leave a demo code such as `2468` in use) → one real phone clock-in tested inside and outside the geofence.

**Monthly:** check `/billing` status and renewal date → check usage against plan limits → export a copy of your data → review owner/admin users and remove leavers.

**Before trial ends / renewal:** decide plan size from real employee/company/branch counts → subscribe or confirm payment method → confirm status shows active.
