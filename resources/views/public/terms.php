<?php $pageTitle="Terms of Service"; ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($pageTitle)?> · <?=e(app_name())?></title><meta name="description" content="Staff rota, geofenced clock in/out, manager-approved breaks, leave, payroll records and HR for small businesses. 14-day free trial, no card needed.">
<link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"><style>:root{--brand:<?=e(primary_color())?>}</style></head><body>
<header class="pub-top"><a class="pub-brand" href="<?=e(app_url(""))?>"><span class="brand-mark"><?=e(mb_substr(app_name(),0,1))?></span><strong><?=e(app_name())?></strong></a>
<nav class="pub-nav"><a href="<?=e(app_url("pricing"))?>">Pricing</a><a href="<?=e(app_url("faq"))?>">FAQ</a>
<?php if(!empty($user)):?><a href="<?=e(app_url("dashboard"))?>">Dashboard</a><?php else:?><a href="<?=e(app_url("login"))?>">Log in</a><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start free trial</a><?php endif;?></nav></header>
<main class="pub-main">

<section class="pub-section narrow-pub"><h1>Terms of Service</h1>
<div class="alert alert-error"><strong>Template — complete before launch.</strong> Replace every [BRACKETED] placeholder with the operator's real business details and have this page checked before taking paying customers.</div>
<p class="muted">Last updated: [DATE]. Service operated by [BUSINESS NAME], [BUSINESS ADDRESS], contact [SUPPORT EMAIL].</p>
<h2>1. The service</h2><p><?=e(app_name())?> is a hosted staff and workforce management service. You subscribe for access; no source code or software licence is supplied. We host, maintain, back up and update the system.</p>
<h2>2. Trial and subscription</h2><p>New accounts start with a 14-day free trial, no card required. Paid plans are billed monthly or yearly in GBP at the prices shown on the Pricing page. [STATE WHETHER PRICES INCLUDE VAT.] Price changes will be notified at least [30] days in advance and apply from your next renewal.</p>
<h2>3. Payment, grace period and suspension</h2><p>If payment fails or is not made by the due date, access continues for a 7-day grace period. After that, staff and manager access is suspended until payment is made. The account owner can still log in to pay and to export data. [REFUND POLICY — e.g. fees already paid are non-refundable except where required by law.]</p>
<h2>4. Your responsibilities</h2><p>You are responsible for the accuracy of your employee data, for having a lawful basis to process it, for keeping login details safe, and for statutory payroll obligations. This service calculates hours and payslip amounts; it is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
<h2>5. Data</h2><p>Your data belongs to you. You can export it at any time from the Billing page. On account closure we will delete or anonymise personal data in line with the Privacy Policy and legal retention requirements (for example financial records).</p>
<h2>6. Availability and liability</h2><p>We aim for high availability but do not guarantee uninterrupted service. [LIABILITY CAP AND EXCLUSIONS — TO BE SET WITH ADVICE.] Nothing limits liability that cannot be limited by law.</p>
<h2>7. Cancellation and closure</h2><p>You may cancel anytime from the Billing page; access continues until the end of the trial or paid period. Account closure can be requested from the Billing page and is confirmed by email before deletion.</p>
<h2>8. Governing law</h2><p>These terms are governed by the law of [England and Wales].</p>
</section>

</main><footer class="pub-foot">
<p><strong><?=e(app_name())?></strong> — staff, rota, attendance and payroll records for small businesses.</p>
<p><a href="<?=e(app_url("pricing"))?>">Pricing</a> · <a href="<?=e(app_url("faq"))?>">FAQ</a> · <a href="<?=e(app_url("terms"))?>">Terms</a> · <a href="<?=e(app_url("privacy"))?>">Privacy</a> · <a href="<?=e(app_url("login"))?>">Log in</a></p>
<p class="muted small">Payroll records only — this system calculates hours, overtime and payslips. It is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
</footer></body></html>
