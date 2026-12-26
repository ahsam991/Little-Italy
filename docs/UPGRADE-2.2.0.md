# Version 2.2.0: free access and Stripe setup check

## What changed

- Platform admin has a "Give free access" button for each business. That business can use the app without paying. It is not suspended by the daily job, sees no payment buttons and is not counted in monthly revenue.
- Plan limits still apply to a free business. Use "Set plan" if it needs more employees, companies or branches.
- "End free access" gives the business the normal grace period (7 days unless you changed it) to pay.
- Suspending a business, or pressing "Mark paid", also ends free access.
- You cannot give free access while the business still has a card subscription in Stripe. Cancel it in Stripe first, so they are not charged.
- Platform admin now lists which Stripe settings are still missing and shows the webhook address.

## Upgrading from 2.1.0

1. Back up your files and database.
2. In phpMyAdmin, run `database/upgrade-2.1.0-to-2.2.0.sql` once.
3. Upload the new files over the old ones. Keep your own `.env`, `storage/` and `public/uploads/`.

Run the SQL before you upload, otherwise the Platform admin page will show an error.

## Setting up Stripe later

Follow Step 8 in `DEPLOY-HOSTINGER-SAAS.md`. The "Stripe setup" box in Platform admin shows what is left. Live Stripe payments have not been tested, so make one test payment before you charge anyone.
