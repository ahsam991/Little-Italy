<?php $pageTitle="Staff management made simple"; ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($pageTitle)?> · <?=e(app_name())?></title><meta name="description" content="Staff rota, geofenced clock in/out, manager-approved breaks, leave, payroll records and HR for small businesses. 14-day free trial, no card needed.">
<link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"><style>:root{--brand:<?=e(primary_color())?>}</style></head><body>
<header class="pub-top"><a class="pub-brand" href="<?=e(app_url(""))?>"><span class="brand-mark"><?=e(mb_substr(app_name(),0,1))?></span><strong><?=e(app_name())?></strong></a>
<nav class="pub-nav"><a href="<?=e(app_url("pricing"))?>">Pricing</a><a href="<?=e(app_url("faq"))?>">FAQ</a>
<?php if(!empty($user)):?><a href="<?=e(app_url("dashboard"))?>">Dashboard</a><?php else:?><a href="<?=e(app_url("login"))?>">Log in</a><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start free trial</a><?php endif;?></nav></header>
<main class="pub-main">

<section class="pub-hero">
 <div>
    <h1>Know who is working, where, and what they earned.</h1>
  <p class="pub-lead">One system for your staff records, rota, clock in/out, breaks, leave and payroll records, on phone, tablet and computer. Staff clock in only at your branch, and breaks start only when a manager approves or enters the manager code.</p>
  <p class="actions"><a class="btn btn-primary btn-big-inline" href="<?=e(app_url("signup"))?>">Start free trial</a>
  <a class="btn btn-big-inline" href="<?=e(app_url("pricing"))?>">See pricing, from £19 a month</a></p>
  <p class="muted small">14-day free trial, no card needed. Your data is separate from every other business on the system, and you can export it anytime.</p>
 </div>
 <div class="card attendance-card demo" id="demo" aria-label="Example of one shift">
  <div class="att-head"><div class="att-title"><h2>One shift, start to finish</h2><p class="att-status"><span class="badge badge-approved live" id="demoState">Working</span></p></div>
   <p class="att-timer"><strong id="demoTime">17:30</strong><small>example day</small></p></div>
  <div class="strip"><div class="strip-track"><i class="seg-shift" style="left:10%;width:80%"></i><i class="seg-work" id="demoWork" style="left:10%;width:80%"></i><i class="seg-break" id="demoBreak" style="left:47%;width:6%"></i><b class="strip-now" id="demoNow" style="left:90%"></b></div>
   <div class="strip-hours"><span style="left:0">08:00</span><span style="left:30%">11:00</span><span style="left:60%">14:00</span><span style="left:100%">18:00</span></div></div>
  <ol class="demo-log" id="demoLog"><li><time>09:00</time><span>Clocked in, 18 m from the branch</span></li><li><time>12:42</time><span>Break approved by the manager</span></li><li><time>17:00</time><span>Clocked out. Hours go to payroll records</span></li></ol>
 </div>
</section>

<section class="pub-section"><h2>Everything a small team needs</h2>
<div class="feature-rows">
<?php foreach([
 ["map-pin","Clock in at the branch only","Staff clock in and out on their phone, within your branch radius. The server checks GPS and records the distance."],
 ["coffee","Breaks a manager controls","Staff ask for a break and a manager approves it, or gives a code. No approval, no break time."],
 ["users","A live board for managers","See who is working, who is on break and which requests are waiting."],
 ["calendar-days","Rota and shifts","Plan shifts, assign staff, catch clashes, and let people see their week on their phone."],
 ["palmtree","Leave without the paper","Staff request, managers decide, balances update. Nobody approves their own leave."],
 ["wallet","Payroll records and payslips","Hours, overtime and deductions from approved attendance, with CSV for your accountant. This is not HMRC PAYE or NI software."],
 ["folder","Employee records","Contracts, ID and certificates stored privately, with expiry reminders."],
 ["building-2","Companies and branches","Run several from one account, each with its own staff, location and managers."],
 ["chart-column","Reports","Attendance, overtime, leave, expenses and payroll, filtered and exported as CSV."],
] as [$ic,$h,$p]):?><div><span class="stat-icon"><?=icon($ic)?></span><div><h3><?=e($h)?></h3><p><?=e($p)?></p></div></div><?php endforeach;?>
</div></section>

<section class="pub-section"><h2>How it works</h2>
<div class="steps-grid">
 <div class="card"><strong class="step-num">1</strong><h3>Start your free trial</h3><p>Business name, email, password, plan. No card. Your private workspace is ready straight away.</p></div>
 <div class="card"><strong class="step-num">2</strong><h3>Add branch &amp; staff</h3><p>Set your branch address and clock-in radius, add employees, set the manager break code, invite staff logins.</p></div>
 <div class="card"><strong class="step-num">3</strong><h3>Run the week</h3><p>Staff clock in at the branch, managers approve breaks and leave, and payroll records build themselves from approved hours.</p></div>
</div></section>

<section class="pub-section"><h2>Simple monthly pricing</h2>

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

</section>
<section class="card pub-cta"><h2>Try it with your real team for 14 days</h2>
<p>No card, no setup fee, cancel anytime. If it does not save you time, do not pay.</p>
<a class="btn btn-primary btn-big-inline" href="<?=e(app_url("signup"))?>">Start free trial</a></section>

</main><footer class="pub-foot">
<p><strong><?=e(app_name())?></strong> — staff, rota, attendance and payroll records for small businesses.</p>
<p><a href="<?=e(app_url("pricing"))?>">Pricing</a> · <a href="<?=e(app_url("faq"))?>">FAQ</a> · <a href="<?=e(app_url("terms"))?>">Terms</a> · <a href="<?=e(app_url("privacy"))?>">Privacy</a> · <a href="<?=e(app_url("login"))?>">Log in</a></p>
<p class="muted small">Payroll records only — this system calculates hours, overtime and payslips. It is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
</footer><script src="<?=e(app_url("static/js/demo.js"))?>"></script></body></html>
