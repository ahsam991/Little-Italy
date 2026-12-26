<?php $pageTitle="Start free trial"; ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=e($pageTitle)?> · <?=e(app_name())?></title><meta name="description" content="Staff rota, geofenced clock in/out, manager-approved breaks, leave, payroll records and HR for small businesses. 14-day free trial, no card needed.">
<link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>"><style>:root{--brand:<?=e(primary_color())?>}</style></head><body>
<header class="pub-top"><a class="pub-brand" href="<?=e(app_url(""))?>"><span class="brand-mark"><?=e(mb_substr(app_name(),0,1))?></span><strong><?=e(app_name())?></strong></a>
<nav class="pub-nav"><a href="<?=e(app_url("pricing"))?>">Pricing</a><a href="<?=e(app_url("faq"))?>">FAQ</a>
<?php if(!empty($user)):?><a href="<?=e(app_url("dashboard"))?>">Dashboard</a><?php else:?><a href="<?=e(app_url("login"))?>">Log in</a><a class="btn btn-primary" href="<?=e(app_url("signup"))?>">Start free trial</a><?php endif;?></nav></header>
<main class="pub-main">

<section class="pub-section narrow-pub"><h1 class="center">Start your 14-day free trial</h1>
<p class="pub-lead center">No card needed. Your private workspace is ready in under a minute.</p>
<div class="card">
<?php if(!empty($error)):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<form method="post" action="<?=e(app_url("signup"))?>"><?=csrf_field()?>
<input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
<label>Business name<input name="business_name" required value="<?=e($_POST["business_name"]??"")?>" placeholder="e.g. Little Italy Restaurant Ltd"></label>
<div class="grid2">
<label>Your full name<input name="owner_name" required value="<?=e($_POST["owner_name"]??"")?>" autocomplete="name"></label>
<label>Work email<input type="email" name="email" required value="<?=e($_POST["email"]??"")?>" autocomplete="email"></label>
</div>
<label>Password (min 10 characters)<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
<label>Choose your plan
<select name="plan" required>
<?php foreach($plans as $pl):?><option value="<?=e($pl["slug"])?>" <?=$selected===$pl["slug"]?"selected":""?>><?=e($pl["name"])?> — £<?=e(number_format((float)$pl["price_monthly"],0))?>/month · up to <?=e($pl["employee_limit"])?> employees · <?=e($pl["company_limit"])?> <?= $pl["company_limit"]==1?"company":"companies" ?> · <?=e($pl["branch_limit"])?> <?= $pl["branch_limit"]==1?"branch":"branches" ?></option><?php endforeach;?>
</select></label>
<label>Billing after trial
<select name="interval"><option value="monthly">Monthly</option><option value="annual">Yearly — 2 months free</option></select></label>
<div class="grid2">
<label>First branch name (optional)<input name="branch_name" placeholder="Head Office"></label>
<label>Branch address (optional)<input name="branch_address" placeholder="Street, town, postcode"></label>
</div>
<label>Security question: what is <?=e($a)?> + <?=e($b)?>?<input name="captcha" inputmode="numeric" required></label>
<label class="check"><input type="checkbox" name="terms" value="1" required> I agree to the <a href="<?=e(app_url("terms"))?>" target="_blank">Terms</a> and <a href="<?=e(app_url("privacy"))?>" target="_blank">Privacy Policy</a></label>
<button class="btn btn-primary btn-block" type="submit">Create my workspace — free for 14 days</button>
<p class="muted center small">Already have an account? <a href="<?=e(app_url("login"))?>">Log in</a></p>
</form></div></section>

</main><footer class="pub-foot">
<p><strong><?=e(app_name())?></strong> — staff, rota, attendance and payroll records for small businesses.</p>
<p><a href="<?=e(app_url("pricing"))?>">Pricing</a> · <a href="<?=e(app_url("faq"))?>">FAQ</a> · <a href="<?=e(app_url("terms"))?>">Terms</a> · <a href="<?=e(app_url("privacy"))?>">Privacy</a> · <a href="<?=e(app_url("login"))?>">Log in</a></p>
<p class="muted small">Payroll records only — this system calculates hours, overtime and payslips. It is not HMRC PAYE/National Insurance software and does not submit RTI.</p>
</footer></body></html>
