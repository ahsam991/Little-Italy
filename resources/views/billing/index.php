<?php $status=$sub["status"]??"none"; $free=!empty($sub["is_free"]); ?>
<div class="hero card"><div><h1>Billing &amp; Plan</h1>
<p class="muted">Current plan: <strong><?=e($plan["name"]??"—")?></strong><?php if(!$free):?> · £<?=e(number_format((float)($sub["billing_interval"]==="annual"?$plan["price_annual"]:$plan["price_monthly"]),2))?>/<?=$sub["billing_interval"]==="annual"?"year":"month"?> (GBP)<?php endif;?></p></div>
<span class="badge badge-<?=e($status)?>"><?=$free?"Free access":e(labelize($status))?></span></div>
<?php if($free):?><div class="alert alert-success"><strong>Free access.</strong> You can use the app without paying. The plan limits below still apply; contact support if you need more room.</div><?php endif;?>

<?php if(isset($_GET["checkout"])&&$_GET["checkout"]==="success"):?><div class="alert alert-success">Thank you — Stripe is confirming your payment. This page updates automatically once Stripe notifies us (usually seconds).</div><?php endif;?>
<?php if(isset($_GET["checkout"])&&$_GET["checkout"]==="cancelled"):?><div class="alert">Checkout cancelled — no payment was taken.</div><?php endif;?>
<?php if($status==="trialing"):?><div class="alert">Free trial until <strong><?=e(date("j F Y",strtotime($sub["trial_ends_at"])))?></strong>. Add payment before then to keep access without interruption.</div><?php endif;?>
<?php if($status==="past_due"):?><div class="alert alert-error"><strong>Payment overdue.</strong> Access continues during the grace period, then this account will be suspended. Please pay now.</div><?php endif;?>
<?php if(in_array($status,["suspended","expired","cancelled"],true)):?><div class="alert alert-error"><strong>This account is <?=e($status)?>.</strong> Staff access is paused. Pay below to reactivate, or export your data — it is yours.</div><?php endif;?>
<?php if(!empty($sub["cancel_at_period_end"])):?><div class="alert">Set to cancel on <?=e(date("j F Y",strtotime($sub["current_period_end"])))?>. <form method="post" action="<?=e(app_url("billing/reactivate"))?>" style="display:inline"><?=csrf_field()?><button class="btn btn-sm">Keep my subscription</button></form></div><?php endif;?>

<div class="grid2">
<section class="card"><h2>Usage vs plan limits</h2>
<?php foreach(["employees"=>"employee_limit","companies"=>"company_limit","branches"=>"branch_limit"] as $r=>$col): $used=$usage[$r]; $limit=(int)$plan[$col]; $pct=$limit?min(100,round($used/$limit*100)):0; ?>
<div class="hbar"><span><?=e(labelize($r))?>: <strong><?=$used?> / <?=$limit?></strong></span><div class="hbar-track"><div class="hbar-fill" style="width:<?=$pct?>%"></div></div></div>
<?php endforeach; ?>
<p class="muted small">At a limit, only adding more is blocked — everything else keeps working.<?=$free?"":" Upgrade below for more room."?></p>
<?php if(!$free):?><p>Next renewal / period end: <strong><?=$sub["current_period_end"]?e(date("j F Y",strtotime($sub["current_period_end"]))):"—"?></strong></p><?php endif;?>
</section>

<?php if(!$free):?><section class="card"><h2>Pay / manage payment</h2>
<?php if($stripe):?>
<form method="post" action="<?=e(app_url("billing/checkout"))?>"><?=csrf_field()?>
<input type="hidden" name="plan" value="<?=e($plan["slug"])?>"><input type="hidden" name="interval" value="<?=e($sub["billing_interval"])?>">
<button class="btn btn-primary btn-block" type="submit">Pay by card (Stripe)</button></form>
<?php if(!empty($sub["stripe_customer_id"])):?>
<form method="post" action="<?=e(app_url("billing/portal"))?>" style="margin-top:10px"><?=csrf_field()?>
<button class="btn btn-block" type="submit">Manage card / invoices (Stripe portal)</button></form>
<?php endif;?>
<p class="muted small">Card details go to Stripe — they never touch this system.</p>
<?php else:?>
<div class="alert"><strong>Manual payment mode.</strong> Card payment is not switched on yet.</div>
<p><?=e(envv("MANUAL_PAYMENT_INSTRUCTIONS","Please pay by bank transfer using the details we sent you, quoting your business name as the reference. Contact support if you need the details again."))?></p>
<p class="muted small">Once we receive payment we mark your account paid and it reactivates. Support: <?=e(envv("SUPPORT_EMAIL","support@example.com"))?></p>
<?php endif;?>
</section><?php endif;?>
</div>

<?php if(!$free):?><section class="card"><h2>Change plan</h2>
<div class="plan-grid">
<?php foreach($plans as $pl): $current=$pl["id"]==$plan["id"]; ?>
<div class="card plan-card <?=$current?"plan-popular":""?>">
 <h3><?=e($pl["name"])?> <?php if($current):?><span class="badge badge-approved">Current</span><?php endif;?></h3>
 <p class="plan-price">£<?=e(number_format((float)$pl["price_monthly"],0))?><small>/month</small></p>
 <p class="muted small">£<?=e(number_format((float)$pl["price_annual"],0))?>/year (2 months free) · <?=$pl["employee_limit"]?> employees · <?=$pl["company_limit"]?> <?= $pl["company_limit"]==1?"company":"companies" ?> · <?=$pl["branch_limit"]?> <?= $pl["branch_limit"]==1?"branch":"branches" ?></p>
 <form method="post" action="<?=e(app_url("billing/plan"))?>"><?=csrf_field()?>
 <input type="hidden" name="plan" value="<?=e($pl["slug"])?>">
 <label>Billing <select name="interval"><option value="monthly">Monthly</option><option value="annual">Yearly</option></select></label>
 <button class="btn <?=$current?"":"btn-primary"?> btn-block" type="submit"><?=$current?"Update billing period":"Switch to ".e($pl["name"])?></button></form>
</div>
<?php endforeach; ?>
</div>
<p class="muted small">During your trial, plan changes apply immediately and the trial end date stays the same. Downgrades are blocked if your current usage is above the smaller plan.</p>
</section><?php endif;?>

<section class="card"><h2>Invoices &amp; payments</h2>
<?php if(!$invoices):?><p class="muted">No invoices yet. Your first invoice appears after your first payment.</p><?php else:?>
<div class="table-wrap"><table><thead><tr><th>Invoice</th><th>Amount</th><th>Status</th><th>Paid</th><th></th></tr></thead><tbody>
<?php foreach($invoices as $inv):?><tr><td><?=e($inv["invoice_number"])?><br><small class="muted"><?=e(labelize($inv["provider"]))?></small></td>
<td>£<?=e(number_format((float)$inv["amount"],2))?></td><td><span class="badge badge-<?=e($inv["status"])?>"><?=e(labelize($inv["status"]))?></span></td>
<td><?=$inv["paid_at"]?e(date("j M Y",strtotime($inv["paid_at"]))):"—"?></td>
<td><?php if($inv["hosted_invoice_url"]):?><a href="<?=e($inv["hosted_invoice_url"])?>" target="_blank" rel="noopener">View</a><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div><?php endif;?></section>

<div class="grid2">
<section class="card"><h2>Export your data</h2>
<p>Download everything — employees, attendance, leave, payroll records and invoices — as a ZIP of CSV files. Available even if the account is suspended.</p>
<a class="btn btn-primary" href="<?=e(app_url("billing/export"))?>"><?=icon("download")?> Export my data (ZIP)</a></section>
<section class="card"><h2>Cancel / close account</h2>
<?php if($closure):?><p class="alert">Account closure requested — we will confirm by email before deleting anything.</p><?php endif;?>
<?php if(!$free):?><form method="post" action="<?=e(app_url("billing/cancel"))?>" onsubmit="return confirm('Cancel this subscription? You keep access until the end of the current period.')"><?=csrf_field()?>
<button class="btn btn-danger" type="submit">Cancel subscription</button></form><?php endif;?>
<form method="post" action="<?=e(app_url("billing/closure-request"))?>" style="margin-top:14px" onsubmit="return confirm('Request account closure? Export your data first. We confirm by email before deleting anything.')"><?=csrf_field()?>
<label>Reason (optional)<input name="reason"></label>
<button class="btn" type="submit">Request account closure</button></form>
</section>
</div>
