<?php $pageTitle="Privacy Policy"; ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($pageTitle)?> · <?=e(app_name())?></title><meta name="description" content="Staff rota, geofenced clock in/out, manager-approved breaks, leave, payroll records and HR for small businesses. 14-day free trial, no card needed.">
<link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"><style>:root{--brand:<?=e(primary_color())?>}</style></head><body>
<header class="pub-top"><a class="pub-brand" href="<?=e(app_url(""))?>"><span class="brand-mark"><?=e(mb_substr(app_name(),0,1))?></span><strong><?=e(app_name())?></strong></a>
<nav class="pub-nav"><a href="<?=e(app_url("pricing"))?>">Pricing</a><a href="<?=e(app_url("faq"))?>">FAQ</a>
<?php if(!empty($user)):?><a href="<?=e(app_url("dashboard"))?>">Dashboard</a><?php else:?><a href="<?=e(app_url("login"))?>">Log in</a><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start free trial</a><?php endif;?></nav></header>
<main class="pub-main">

<section class="pub-section narrow-pub"><h1>Privacy Policy</h1>
<div class="alert alert-error"><strong>Template — complete before launch.</strong> Replace every [BRACKETED] placeholder with the operator's real business details and have this page checked before taking paying customers.</div>
<p class="muted">Last updated: [DATE]. Data controller for account/billing data: [BUSINESS NAME], [BUSINESS ADDRESS], [SUPPORT EMAIL].</p>
<h2>Two roles</h2><p>For your account and billing details we are the <strong>data controller</strong>. For the employee data you enter (staff records, attendance, documents), <strong>your business is the controller</strong> and we act as your <strong>data processor</strong> — we only process it to provide the service. [LINK/ATTACH DATA PROCESSING AGREEMENT.]</p>
<h2>What we collect</h2><ul>
<li>Account data: business name, owner name/email, plan and billing status, invoices.</li>
<li>Employee data entered by your business: names, contact details, shifts, clock in/out times and GPS coordinates at clock in/out, breaks, leave, payroll records, uploaded documents.</li>
<li>Technical data: login attempts, audit logs, IP address and browser information for security.</li></ul>
<h2>Why</h2><p>To provide the service, take payment, send service emails (trial, payment, security), prevent abuse, and meet legal obligations. We do not sell personal data.</p>
<h2>Location data</h2><p>GPS coordinates are captured only when an employee clocks in or out at a geofenced branch, to verify they are at the workplace. There is no continuous tracking.</p>
<h2>Sharing</h2><p>Hosting provider [HOSTING PROVIDER, LOCATION], payment provider Stripe (card details go to Stripe, never to us), and email delivery [PROVIDER]. Sub-processors are listed here: [LIST].</p>
<h2>Retention</h2><p>Account and invoice records: [PERIOD, e.g. 6 years for tax]. Employee data: kept while your account is active; after closure, deleted or anonymised within [30] days except records the law requires us to keep. Backups rotate within [PERIOD].</p>
<h2>Your rights</h2><p>You can access, correct, export and request deletion of personal data. Owners can export tenant data anytime from the Billing page. Employees should contact their employer first; we will support the employer as processor. You may complain to the ICO (ico.org.uk).</p>
<h2>Security</h2><p>Encrypted connections (HTTPS), hashed passwords, role-based access, tenant data separation, private document storage, audit logs and regular backups.</p>
</section>

</main><footer class="pub-foot">
<p><strong><?=e(app_name())?></strong> — staff, rota, attendance and payroll records for small businesses.</p>
<p><a href="<?=e(app_url("pricing"))?>">Pricing</a> · <a href="<?=e(app_url("faq"))?>">FAQ</a> · <a href="<?=e(app_url("terms"))?>">Terms</a> · <a href="<?=e(app_url("privacy"))?>">Privacy</a> · <a href="<?=e(app_url("login"))?>">Log in</a></p>
<p class="muted small">Payroll records only — this system calculates hours, overtime and payslips. It is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
</footer></body></html>
