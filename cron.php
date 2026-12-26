<?php
// CLI cron: php cron.php  (run daily). Expires trials, applies past-due grace,
// sends/logs trial-ending and payment-failed reminders.
// Hostinger alternative: cron job URL https://your-domain/cron/run?token=CRON_TOKEN
if(PHP_SAPI!=="cli"){ http_response_code(403); exit("CLI only. Use /cron/run?token=... on the web."); }
require __DIR__."/app/bootstrap.php";
$summary=\App\Services\SaasService::cronRun();
echo "Cron done: ".json_encode($summary)."\n";
