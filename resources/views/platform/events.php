
<div class="hero card"><div><h1>Billing Events</h1><p class="muted">Subscription, payment, Stripe webhook and cron activity.</p></div>
<a class="btn" href="<?=e(app_url("platform"))?>">← Tenants</a></div>
<section class="card"><div class="table-wrap"><table><thead><tr><th>When</th><th>Tenant</th><th>Event</th><th>Provider</th><th>Detail</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td class="nowrap"><?=e($r["created_at"])?></td><td><?=e($r["org_name"]??"—")?></td>
<td><span class="badge"><?=e($r["event_type"])?></span></td><td><?=e($r["provider"])?></td>
<td><small class="muted"><?=e(mb_substr((string)$r["payload"],0,160))?></small></td></tr><?php endforeach;?>
</tbody></table></div></section>
