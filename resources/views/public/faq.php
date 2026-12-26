<?php $pageTitle="FAQ"; ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($pageTitle)?> · <?=e(app_name())?></title><meta name="description" content="Staff rota, geofenced clock in/out, manager-approved breaks, leave, payroll records and HR for small businesses. 14-day free trial, no card needed.">
<link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"><style>:root{--brand:<?=e(primary_color())?>}</style></head><body>
<header class="pub-top"><a class="pub-brand" href="<?=e(app_url(""))?>"><span class="brand-mark"><?=e(mb_substr(app_name(),0,1))?></span><strong><?=e(app_name())?></strong></a>
<nav class="pub-nav"><a href="<?=e(app_url("pricing"))?>">Pricing</a><a href="<?=e(app_url("faq"))?>">FAQ</a>
<?php if(!empty($user)):?><a href="<?=e(app_url("dashboard"))?>">Dashboard</a><?php else:?><a href="<?=e(app_url("login"))?>">Log in</a><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start free trial</a><?php endif;?></nav></header>
<main class="pub-main">

<section class="pub-section narrow-pub"><h1>Frequently asked questions</h1>
<?php $faqs=[
 ["Do I need a card for the free trial?","No. The 14-day trial starts with just your business name, email and password. Add payment only if you decide to continue."],
 ["How does geofenced clock in/out work?","You set each branch address, coordinates and radius (for example 120 metres). Staff clock in on their phone; the server checks their GPS distance and blocks clock-in outside the radius. GPS needs the site on HTTPS and location permission on the phone."],
 ["How do breaks work?","Staff tap Request Break. A manager approves or rejects it, and the break starts and counts only after approval. Alternatively, a manager sets a branch code — the employee enters it and the break starts if the code matches. Wrong codes are blocked and logged."],
 ["Can staff see each other's records?","No. Employees see only their own shifts, leave, payslips and documents. Managers see only their company/branch. Your business data is separated from every other business."],
 ["What happens if I stop paying?","After the due date there is a 7-day grace period with warnings. After that, staff and manager access is suspended. As owner you can still log in to the Billing page to pay or export all your data."],
 ["Can I export my data?","Yes, anytime. The owner Billing page has a one-click export (ZIP of CSV files: employees, attendance, leave, payroll and more). Passwords and break codes are never included."],
 ["Is this HMRC payroll software?","No. It calculates hours, overtime and payslip amounts and exports CSV for your accountant. It does not calculate statutory PAYE/National Insurance and does not submit RTI."],
 ["Do I get the source code?","No — this is a hosted subscription service. We run, back up, secure and update the system for you; you just log in. Your data remains yours and exportable."],
 ["Can I run more than one company or branch?","Yes, depending on plan: Starter 1 company/1 branch, Growth 2/3, Pro 5/10. Each branch has its own location, geofence and break code."],
 ["How do I cancel?","From the Billing page, anytime. You keep access until the end of the trial or paid period. You can also request account closure there; we confirm by email before deleting anything."],
]; foreach($faqs as [$q,$a]): ?>
<div class="card"><h3><?=e($q)?></h3><p><?=e($a)?></p></div>
<?php endforeach; ?>
<p class="center"><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start 14-day free trial</a></p>
</section>

</main><footer class="pub-foot">
<p><strong><?=e(app_name())?></strong> — staff, rota, attendance and payroll records for small businesses.</p>
<p><a href="<?=e(app_url("pricing"))?>">Pricing</a> · <a href="<?=e(app_url("faq"))?>">FAQ</a> · <a href="<?=e(app_url("terms"))?>">Terms</a> · <a href="<?=e(app_url("privacy"))?>">Privacy</a> · <a href="<?=e(app_url("login"))?>">Log in</a></p>
<p class="muted small">Payroll records only — this system calculates hours, overtime and payslips. It is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
</footer></body></html>
