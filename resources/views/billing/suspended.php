
<section class="card center" style="max-width:640px;margin:30px auto">
<h1>Account suspended</h1>
<p>This business account is currently <strong><?=e($sub["status"]??"suspended")?></strong>, so staff access is paused.</p>
<p class="muted">Your data is safe and has not been deleted.</p>
<?php if(\App\Services\SaasService::isOwner($user)):?>
<p>As the owner you can pay to reactivate, or export all your data.</p>
<p><a class="btn btn-primary" href="<?=e(app_url("billing"))?>">Go to Billing</a>
<a class="btn" href="<?=e(app_url("billing/export"))?>">Export my data</a></p>
<?php else:?>
<p>Please ask your account owner to check the Billing page, or contact support: <?=e(envv("SUPPORT_EMAIL","support@example.com"))?></p>
<?php endif;?>
<form method="post" action="<?=e(app_url("logout"))?>"><?=csrf_field()?><button class="btn btn-ghost">Log out</button></form>
</section>
