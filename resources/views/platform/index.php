<?php $active=count(array_filter($tenants,fn($t)=>$t["sub_status"]==="active"));
$trials=count(array_filter($tenants,fn($t)=>$t["sub_status"]==="trialing"));
$susp=count(array_filter($tenants,fn($t)=>in_array($t["sub_status"],["suspended","past_due"],true))); ?>
<div class="hero card"><div><h1>Platform Admin</h1><p class="muted">Tenant metadata only — no impersonation, no browsing tenant employee data.</p></div>
<div class="actions"><a class="btn" href="<?=e(app_url("platform/plans"))?>">Plans &amp; pricing</a><a class="btn" href="<?=e(app_url("platform/events"))?>">Billing events</a></div></div>
<div class="stats">
<div class="card stat"><span class="stat-icon"><?=icon("banknote")?></span><strong>£<?=e(number_format($mrr["mrr"],2))?></strong><small>MRR (active + past due)</small></div>
<div class="card stat"><span class="stat-icon"><?=icon("building-2")?></span><strong><?=count($tenants)?></strong><small>Tenants</small></div>
<div class="card stat"><span class="stat-icon"><?=icon("circle-check")?></span><strong><?=$active?></strong><small>Active</small></div>
<div class="card stat"><span class="stat-icon"><?=icon("hourglass")?></span><strong><?=$trials?></strong><small>On trial (£<?=e(number_format($mrr["trial_potential"],2))?> potential MRR)</small></div>
<div class="card stat"><span class="stat-icon"><?=icon("file-warning")?></span><strong><?=$susp?></strong><small>Past due / suspended</small></div>
</div>
<?php if($trialsEnding):?><div class="alert"><strong>Trials ending within 3 days:</strong>
<?php foreach($trialsEnding as $t):?> <?=e($t["name"])?> (<?=e(date("j M",strtotime($t["trial_ends_at"])))?>) ·<?php endforeach;?></div><?php endif;?>
<?php if($closures):?><section class="card"><h2>Account closure requests</h2>
<?php foreach($closures as $c):?><div class="row-between"><span><strong><?=e($c["org_name"])?></strong> — <?=e($c["owner_email"])?> · <?=e($c["reason"]?: "No reason given")?></span>
<form method="post" action="<?=e(app_url("platform/closure/".$c["id"]."/confirm"))?>" onsubmit="return confirm('Confirm closure? Subscription cancels; data deletion is then manual per retention policy.')"><?=csrf_field()?><button class="btn btn-danger btn-sm">Confirm closure</button></form></div><?php endforeach;?></section><?php endif;?>
<section class="card"><h2>Tenants</h2>
<?php if(!$tenants):?><p class="muted">No tenants yet. Share your signup link: <?=e(app_url("signup"))?></p><?php else:?>
<div class="table-wrap"><table><thead><tr><th>Business</th><th>Plan</th><th>Status</th><th>Usage</th><th>Trial / period end</th><th>Actions</th></tr></thead><tbody>
<?php foreach($tenants as $t):?><tr>
<td><strong><?=e($t["name"])?></strong><br><small class="muted"><?=e($t["email"])?> · joined <?=e(date("j M Y",strtotime($t["created_at"])))?></small></td>
<td><?=e($t["plan_name"]??"—")?><br><small class="muted"><?=e($t["billing_interval"]??"")?></small></td>
<td><span class="badge badge-<?=e($t["sub_status"]??"none")?>"><?=!empty($t["is_free"])?"Free access":e(labelize($t["sub_status"]??"none"))?></span><?php if($t["cancel_at_period_end"]):?><br><small class="muted">cancels at period end</small><?php endif;?></td>
<td><?=$t["usage"]["employees"]?> emp · <?=$t["usage"]["companies"]?> co · <?=$t["usage"]["branches"]?> br</td>
<td><?=$t["sub_status"]==="trialing"&&$t["trial_ends_at"]?e(date("j M Y",strtotime($t["trial_ends_at"]))):($t["current_period_end"]?e(date("j M Y",strtotime($t["current_period_end"]))):"—")?></td>
<td><div class="actions">
<form method="post" action="<?=e(app_url("platform/tenants/".$t["id"]."/free-access"))?>" class="inline-form" onsubmit="return confirm('<?=!empty($t["is_free"])?"End free access? They get the grace period to pay.":"Let this business use the app without paying?"?>')"><?=csrf_field()?><input type="hidden" name="on" value="<?=!empty($t["is_free"])?"0":"1"?>"><button class="btn btn-sm"><?=!empty($t["is_free"])?"End free access":"Give free access"?></button></form>
<form method="post" action="<?=e(app_url("platform/tenants/".$t["id"]."/mark-paid"))?>" class="inline-form"><?=csrf_field()?><button class="btn btn-sm btn-primary" title="Record manual payment and activate">Mark paid</button></form>
<?php if(empty($t["is_free"])):?><form method="post" action="<?=e(app_url("platform/tenants/".$t["id"]."/extend-trial"))?>" class="inline-form"><?=csrf_field()?><input name="days" type="number" value="7" min="1" max="90" style="width:64px" aria-label="Trial extension days"><button class="btn btn-sm">Extend trial</button></form><?php endif;?>
<form method="post" action="<?=e(app_url("platform/tenants/".$t["id"]."/plan"))?>" class="inline-form"><?=csrf_field()?>
<select name="plan" aria-label="Plan"><?php foreach($plans as $pl):?><option value="<?=e($pl["slug"])?>" <?=$pl["slug"]===$t["plan_slug"]?"selected":""?>><?=e($pl["name"])?></option><?php endforeach;?></select>
<button class="btn btn-sm">Set plan</button></form>
<?php if($t["sub_status"]==="suspended"):?>
<form method="post" action="<?=e(app_url("platform/tenants/".$t["id"]."/reactivate"))?>"><?=csrf_field()?><button class="btn btn-sm">Reactivate</button></form>
<?php else:?>
<form method="post" action="<?=e(app_url("platform/tenants/".$t["id"]."/suspend"))?>" onsubmit="return confirm('Suspend this tenant? Owner keeps billing/export access.')"><?=csrf_field()?><button class="btn btn-sm btn-danger">Suspend</button></form>
<?php endif;?>
</div></td></tr><?php endforeach;?>
</tbody></table></div><?php endif;?></section>
<?php $missing=count(array_filter($stripeSetup,fn($ok)=>!$ok)); ?>
<section class="card"><h2>Stripe setup</h2>
<p class="muted"><?=$missing?"Card payments are not fully set up. Until then, take payment yourself and press Mark paid, or give free access.":"Stripe settings are filled in. Make one test payment before taking real money."?></p>
<ul><?php foreach($stripeSetup as $name=>$ok):?><li><?=e($name)?>: <strong><?=$ok?"set":"missing"?></strong></li><?php endforeach;?></ul>
<p class="muted small">Add the keys to the <code>.env</code> file on the server. Price IDs can also go in Plans &amp; pricing. Webhook address to give Stripe: <code><?=e(app_url("stripe/webhook"))?></code></p>
</section>
