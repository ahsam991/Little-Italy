# Licence Note — Subscription Access (SaaS v2.0)

> **Status: DRAFT NOTE FOR THE OPERATOR TO COMPLETE — NOT FINAL TERMS.**
>
> This file records the agreed SaaS model for **Md**, the operator, to turn into final terms of service before launch. It is **not legal advice** and does not by itself grant or refuse any rights. Md should complete every `[TO SET: …]` item, have the final terms, privacy policy and data-processing terms checked by a qualified solicitor, and publish those final terms on the signup/pricing pages. Clients should rely only on the final published terms, not on this draft.

---

## The model in one paragraph

Staff & Workforce Management is a **hosted subscription service**. The operator hosts one central system on their own domain and hosting. Each client business is a tenant in that system and pays a monthly (or annual) subscription for access. **Clients receive subscription access only. Clients do not receive, and are not licensed to use, copy, modify, resell or redistribute, the source code.** No installation files, database or server access are supplied to clients.

This replaces the earlier self-hosted / source-code sale model. Do not offer source code, self-hosting or resale rights under this SaaS model unless Md deliberately changes the model and updates these terms first.

## Product and operator

- **Product name:** Staff & Workforce Management `[TO SET: final product name once chosen and checked — do not use an unchecked name]`
- **Version covered:** SaaS v2.0 `[TO SET: launch date]`
- **Operator:** Md `[TO SET: full legal name or registered business name, business address, support email]`
- **Service address:** `[TO SET: live domain]`

## What the client receives

- Access to the hosted service for their own business (their tenant), within their plan limits, for as long as their subscription is active and paid.
- Default plans, changeable by the operator under the pricing-change terms below:
  - 14-day free trial, no card required.
  - Starter £19/month — 10 employees, 1 company, 1 branch.
  - Growth £39/month — 30 employees, 2 companies, 3 branches.
  - Pro £79/month — 100 employees, 5 companies, 10 branches.
  - Annual billing = 2 months free. Currency GBP.
- Hosting, backups, security updates and email support as described in the final terms: `[TO SET: support hours, response target, what is excluded]`.
- Data export from `/billing/export`, including while the account is suspended for non-payment.

## What the client does not receive

- No source code, in any form.
- No right to install, copy, modify, resell, redistribute, sublicense or white-label the software as their own product.
- No access to the server, database, other tenants' data, or the platform admin.
- No statutory payroll service: the system calculates hours, overtime and payslips only. It does not calculate or submit HMRC PAYE, National Insurance or RTI, and does not replace HMRC-recognised payroll software or professional payroll advice.

## Payment, suspension and closure

- Payment by card through Stripe where enabled, or by manual payment (e.g. bank transfer) where the operator offers it. The service never fakes a card payment; without Stripe, billing is manual.
- **Past due:** if payment fails or a period ends unpaid, a 7-day grace period applies `[TO SET: confirm grace period in final terms]`.
- **Suspension:** after the grace period, or if a trial ends with no subscription, normal staff/manager access is suspended. The tenant owner keeps billing and data-export access so they can pay or take their data out. Suspension is not deletion.
- **Reactivation:** full access returns when payment is received and confirmed.
- **Cancellation and refunds:** `[TO SET: how clients cancel, notice period, whether part-period refunds are given, annual-plan refund rule]`.
- **Price changes:** `[TO SET: notice period and how existing subscribers are told; never raise a card charge silently]`.
- **Closure and data deletion:** `[TO SET: how long suspended/closed tenant data is kept, export window, deletion method and timescale, backup ageing]`.
- **Operator suspension/termination for abuse or breach of terms:** `[TO SET: grounds and notice, subject to law]`.

## Operator responsibilities

- Hosting the central system, keeping it secure and updated, and running backups (see `OPERATOR-GUIDE.md`).
- Acting as **data processor** for client staff data: processing it only on the client's instructions, keeping it confidential and secure, helping with data-subject requests, notifying clients of personal-data breaches without undue delay, and returning/deleting data at the end of the contract. A Data Processing Agreement should be offered: `[TO SET: DPA link/document]`.
- Listing sub-processors (hosting, Stripe if used, email provider) in the privacy policy and telling clients about changes.
- Availability target and maintenance notice: `[TO SET — do not promise uptime shared hosting cannot deliver]`.

## Client responsibilities

- Keeping account owner, admin, manager and staff logins private; one login per person; removing leavers promptly.
- Entering accurate employee, branch-location and pay-rate data; setting correct geofence locations for their own branches.
- Complying with data-protection law (e.g. UK GDPR) as **data controller** for their staff and applicant data, including telling staff what data is collected (including location at clock in/out) and why.
- Running lawful statutory payroll separately (PAYE/NI/RTI, pensions, minimum wage).
- Paying subscription fees on time and keeping payment details up to date.
- Exporting their data before closing their account.

## Warranty, liability and governing law

- Service description and any warranty: `[TO SET — take legal advice]`
- Exclusions (e.g. client devices, phone GPS accuracy, internet/hosting outages outside operator control, third-party services): `[TO SET]`
- Limitation of liability: `[TO SET — take legal advice]`
- Governing law: `[TO SET: e.g. England and Wales — take legal advice]`

---

## Operator checklist before launch

1. Choose and check the final product name (existing use, trademark, domain). Until then, brand generically as Staff & Workforce Management.
2. Replace every `[TO SET: …]` item with final decisions.
3. Have terms of service, privacy policy, refund/cancellation terms and DPA checked by a qualified solicitor.
4. Publish the final terms on the landing, pricing and signup pages; make sure prices, trial, grace period, suspension and export wording match the software settings and `SALES-FEATURE-SHEET.md`.
5. Record which terms version each tenant accepted, and when.
6. Never send clients source code, `.env` contents, database access or secret keys as part of support or closure. Closure means data export, not code handover.
