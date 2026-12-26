
<div class="hero card"><div><h1>Plans &amp; Pricing</h1><p class="muted">Changes apply to new signups and manual billing immediately. Existing Stripe subscriptions keep their Stripe price until you create new Stripe Prices and update the IDs below.</p></div>
<a class="btn" href="<?=e(app_url("platform"))?>">← Tenants</a></div>
<?php foreach($plans as $pl):?>
<section class="card"><h2><?=e($pl["name"])?> <small class="muted">(<?=e($pl["slug"])?>)</small></h2>
<form method="post" action="<?=e(app_url("platform/plans/".$pl["id"]))?>"><?=csrf_field()?>
<div class="grid2">
<label>Monthly price £<input name="price_monthly" type="number" step="0.01" min="0" value="<?=e($pl["price_monthly"])?>"></label>
<label>Annual price £ (2 months free)<input name="price_annual" type="number" step="0.01" min="0" value="<?=e($pl["price_annual"])?>"></label>
<label>Employee limit<input name="employee_limit" type="number" min="0" value="<?=e($pl["employee_limit"])?>"></label>
<label>Company limit<input name="company_limit" type="number" min="0" value="<?=e($pl["company_limit"])?>"></label>
<label>Branch limit<input name="branch_limit" type="number" min="0" value="<?=e($pl["branch_limit"])?>"></label>
<label>Description<input name="description" value="<?=e($pl["description"])?>"></label>
<label>Stripe Price ID (monthly)<input name="stripe_price_monthly" value="<?=e($pl["stripe_price_monthly"]??"")?>" placeholder="price_..."></label>
<label>Stripe Price ID (annual)<input name="stripe_price_annual" value="<?=e($pl["stripe_price_annual"]??"")?>" placeholder="price_..."></label>
</div><button class="btn btn-primary">Save <?=e($pl["name"])?></button></form></section>
<?php endforeach; ?>
