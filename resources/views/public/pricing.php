<?php $pageTitle="Pricing"; ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($pageTitle)?> · <?=e(app_name())?></title><meta name="description" content="Staff rota, geofenced clock in/out, manager-approved breaks, leave, payroll records and HR for small businesses. 14-day free trial, no card needed.">
<link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"><style>:root{--brand:<?=e(primary_color())?>}</style></head><body>
<header class="pub-top"><a class="pub-brand" href="<?=e(app_url(""))?>"><span class="brand-mark"><?=e(mb_substr(app_name(),0,1))?></span><strong><?=e(app_name())?></strong></a>
<nav class="pub-nav"><a href="<?=e(app_url("pricing"))?>">Pricing</a><a href="<?=e(app_url("faq"))?>">FAQ</a>
<?php if(!empty($user)):?><a href="<?=e(app_url("dashboard"))?>">Dashboard</a><?php else:?><a href="<?=e(app_url("login"))?>">Log in</a><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start free trial</a><?php endif;?></nav></header>
<main class="pub-main">

<section class="pub-section"><h1 class="center">Pricing</h1>
<p class="pub-lead center">Every plan starts with a <strong>14-day free trial — no card needed</strong>. Pay monthly, or yearly with 2 months free. Cancel anytime; you keep access until the end of the period you paid for.</p>

<div class="plan-grid">
<?php foreach($plans as $pl): $popular=$pl["slug"]==="growth"; ?>
<section class="card plan-card <?=$popular?"plan-popular":""?>">
 <?php if($popular):?><span class="badge badge-approved">Most popular</span><?php endif;?>
 <h3><?=e($pl["name"])?></h3><p class="muted"><?=e($pl["description"])?></p>
 <p class="plan-price">£<?=e(number_format((float)$pl["price_monthly"],0))?><small>/month</small></p>
 <p class="muted small">or £<?=e(number_format((float)$pl["price_annual"],0))?>/year — 2 months free</p>
 <ul class="plan-list">
  <li>Up to <strong><?=e($pl["employee_limit"])?> employees</strong></li>
  <li><?=e($pl["company_limit"])?> <?= $pl["company_limit"]==1?"company":"companies" ?> · <?=e($pl["branch_limit"])?> <?= $pl["branch_limit"]==1?"branch":"branches" ?></li>
  <li>Geofenced clock in/out</li><li>Manager-approved &amp; manager-code breaks</li>
  <li>Rota, leave, documents, reports</li><li>Payroll records &amp; payslips</li>
 </ul>
 <?php if(empty($user)):?><a class="btn <?=$popular?"btn-primary":""?> btn-block" href="<?=e(app_url("signup?plan=".$pl["slug"]))?>">Start 14-day free trial</a><?php endif;?>
</section>
<?php endforeach; ?>
</div>
<p class="muted center">14-day free trial on every plan · No card needed to start · Cancel anytime · Prices in GBP</p>

<div class="card"><h2>What happens when the trial ends?</h2>
<p>Add payment on your Billing page (card via Stripe when switched on, or bank transfer) and everything continues. If you do not pay, staff access is suspended after the trial — but as the owner you can still log in to pay or export all your data. Nothing is deleted without warning.</p>
<h2>Need more employees, companies or branches?</h2>
<p>Upgrade anytime from the Billing page. If you reach a plan limit, the system tells you clearly and blocks only the extra record — your existing data keeps working.</p>
<h2>Is payroll included?</h2>
<p>Payroll <em>records</em> are included: hours, overtime, bonuses, deductions, payslips and CSV export for your accountant. This is <strong>not HMRC PAYE/National Insurance software</strong> and does not submit RTI — keep your accountant or payroll provider for the statutory part.</p></div>
</section>

</main><footer class="pub-foot">
<p><strong><?=e(app_name())?></strong> — staff, rota, attendance and payroll records for small businesses.</p>
<p><a href="<?=e(app_url("pricing"))?>">Pricing</a> · <a href="<?=e(app_url("faq"))?>">FAQ</a> · <a href="<?=e(app_url("terms"))?>">Terms</a> · <a href="<?=e(app_url("privacy"))?>">Privacy</a> · <a href="<?=e(app_url("login"))?>">Log in</a></p>
<p class="muted small">Payroll records only — this system calculates hours, overtime and payslips. It is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
</footer></body></html>
