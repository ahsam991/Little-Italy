# Version 2.0.1: fixes and how to upgrade

## What was wrong in 2.0.0

- The installer failed on MySQL/MariaDB when demo data was selected. Earlier testing used SQLite, which hid it.
- One client business could affect others: an owner could give themselves platform super admin, assign another tenant's role, delete the demo tenant, or change branding on the public site.
- Company managers could take over the owner's account.
- Staff could write records they should not, such as attendance, leave balances and approved expenses.
- CSV exports contained password and break-code hashes, and allowed spreadsheet formula injection.
- The Assets page never opened on Apache because a folder had the same name.
- Payroll totals went stale, and a run could be paid unapproved or paid twice.
- Overnight shifts could not be clocked out. Leave could be deducted twice.
- Staff had to choose an employee and company on their own request forms.

## Upgrading a live site

1. Back up the database and all files.
2. Before changing anything, run this query to see whether anyone outside your operator organisation holds the platform admin role. If it returns rows you did not expect, treat it as a security incident: check the activity log and reset passwords.

   ```sql
   SELECT u.id, u.email, u.organisation_id FROM users u
   JOIN user_roles ur ON ur.user_id = u.id
   JOIN roles r ON r.id = ur.role_id
   JOIN organisations o ON o.id = u.organisation_id
   WHERE r.slug = 'platform-super-admin' AND o.is_platform = 0;
   ```

3. Upload the new files. Keep your own `.env`, `storage/` and `public/uploads/`.
4. **Delete the old `public/assets/` folder.** CSS and JavaScript now live in `public/static/`. If the old folder stays, the Assets page stays broken.
5. Import `database/upgrade-2.0.0-to-2.0.1.sql` in phpMyAdmin. It widens two salary columns and removes platform admin roles from client organisations.
6. Log in and check the dashboard, Assets, and one clock in and out.

Upgrading from 1.x: run the older upgrade files first, in order.

## Not covered

- Not tested on a live Hostinger account, with live Stripe, or with real phone GPS.
- In manual billing mode a client can switch to a bigger plan before paying. You can see it on the platform page.
- A branch or company manager with no access rows sees the whole organisation.
- Monthly salary is converted to hourly as amount / 160.
- Email uses PHP `mail()`.
- Terms, Privacy and licence text still contain placeholders.
- Payroll is record keeping only, not HMRC PAYE/NI/RTI.
- The preview screenshots and PDF show 2.0.0.
