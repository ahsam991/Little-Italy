<?php $done=count(array_filter($steps,fn($s)=>$s["done"])); ?>
<div class="hero card"><div><h1>Getting started</h1>
<p class="muted"><?=$sub&&$sub["status"]==="trialing"?"Your free trial ends ".date("j F Y",strtotime($sub["trial_ends_at"]))." on the ".e($plan["name"]??"")." plan. No card needed until then.":"Follow these steps to get your team running."?></p></div>
<span class="badge badge-approved"><?=$done?> of <?=count($steps)?> done</span></div>
<div class="card"><ul class="list">
<?php foreach($steps as $s):?><li class="row-between" style="margin:0"><span><span class="tick <?=$s["done"]?"on":""?>"><?=icon("check")?></span> <strong><?=e($s["label"])?></strong><br><small class="muted"><?=e($s["hint"])?></small></span>
<?php if($s["link"]):?><a class="btn btn-sm" href="<?=e(app_url($s["link"]))?>">Open</a><?php endif;?></li><?php endforeach;?>
</ul>
<?php if(empty($user["email_verified_at"])):?><form method="post" action="<?=e(app_url("verify-email/resend"))?>"><?=csrf_field()?><button class="btn">Resend verification email</button></form><?php endif;?>
<p><a class="btn btn-primary" href="<?=e(app_url("dashboard"))?>">Go to dashboard</a></p></div>
