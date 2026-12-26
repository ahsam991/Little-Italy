<?php $pageTitle=$pageTitle??app_name(); ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($pageTitle)?> · <?=e(app_name())?></title><meta name="description" content="Staff rota, geofenced clock in/out, manager-approved breaks, leave, payroll records and HR for small businesses. 14-day free trial, no card needed.">
<link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"><style>:root{--brand:<?=e(primary_color())?>}</style></head><body>
<header class="pub-top"><a class="pub-brand" href="<?=e(app_url(""))?>"><span class="brand-mark"><?=e(mb_substr(app_name(),0,1))?></span><strong><?=e(app_name())?></strong></a>
<nav class="pub-nav"><a href="<?=e(app_url("pricing"))?>">Pricing</a><a href="<?=e(app_url("faq"))?>">FAQ</a>
<?php if(!empty($user)):?><a href="<?=e(app_url("dashboard"))?>">Dashboard</a><?php else:?><a href="<?=e(app_url("login"))?>">Log in</a><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start free trial</a><?php endif;?></nav></header>
<main class="pub-main">

<section class="pub-section narrow-pub"><div class="card center"><h1><?=e($title)?></h1><p><?=e($body)?></p>
<p><a class="btn btn-primary" href="<?=e(app_url("login"))?>">Log in</a> <a class="btn" href="<?=e(app_url(""))?>">Home</a></p></div></section>

</main><footer class="pub-foot">
<p><strong><?=e(app_name())?></strong> — staff, rota, attendance and payroll records for small businesses.</p>
<p><a href="<?=e(app_url("pricing"))?>">Pricing</a> · <a href="<?=e(app_url("faq"))?>">FAQ</a> · <a href="<?=e(app_url("terms"))?>">Terms</a> · <a href="<?=e(app_url("privacy"))?>">Privacy</a> · <a href="<?=e(app_url("login"))?>">Log in</a></p>
<p class="muted small">Payroll records only — this system calculates hours, overtime and payslips. It is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
</footer></body></html>
