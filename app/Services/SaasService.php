<?php
namespace App\Services;
use App\Models\Model; use App\Models\Database;
class SaasService{
 public static function trialDays(){ return max(1,(int)envv("TRIAL_DAYS",14)); }
 public static function graceDays(){ return max(0,(int)envv("PAST_DUE_GRACE_DAYS",7)); }
 public static function defaultPlans(){ return [
  ["name"=>"Starter","slug"=>"starter","description"=>"For a single small team getting organised.","price_monthly"=>19,"price_annual"=>190,"employee_limit"=>10,"company_limit"=>1,"branch_limit"=>1,"sort_order"=>1],
  ["name"=>"Growth","slug"=>"growth","description"=>"For growing businesses with more than one site.","price_monthly"=>39,"price_annual"=>390,"employee_limit"=>30,"company_limit"=>2,"branch_limit"=>3,"sort_order"=>2],
  ["name"=>"Pro","slug"=>"pro","description"=>"For multi-company groups that need room to scale.","price_monthly"=>79,"price_annual"=>790,"employee_limit"=>100,"company_limit"=>5,"branch_limit"=>10,"sort_order"=>3],
 ]; }
 public static function seedPlans(){ $ids=[]; foreach(self::defaultPlans() as $pl){ $ex=Model::one("SELECT id FROM plans WHERE slug=? AND deleted_at IS NULL",[$pl["slug"]]);
   $ids[$pl["slug"]]=$ex?$ex["id"]:Model::insert("plans",array_merge($pl,["currency"=>"GBP","is_active"=>1,"status"=>"active"])); } return $ids; }
 public static function plans(){ try{ self::seedPlans(); return Model::query("SELECT * FROM plans WHERE deleted_at IS NULL AND is_active=1 ORDER BY sort_order,id"); }catch(\Throwable $e){ return []; } }
 public static function planBySlug($slug){ self::seedPlans(); return Model::one("SELECT * FROM plans WHERE slug=? AND deleted_at IS NULL",[$slug]); }
 public static function plan($id){ return $id?Model::find("plans",(int)$id):null; }
 public static function org($id){ return $id?Model::find("organisations",(int)$id):null; }
 public static function isPlatformOrg($orgId){ $o=self::org($orgId); return $o&&!empty($o["is_platform"]); }
 public static function subscriptionForOrg($orgId,$createLegacy=false){
  if(!$orgId) return null;
  try{ $sub=Model::one("SELECT * FROM subscriptions WHERE organisation_id=? AND deleted_at IS NULL ORDER BY id DESC",[$orgId]); }catch(\Throwable $e){ return null; }
  if(!$sub&&$createLegacy&&!self::isPlatformOrg($orgId)){
   // v1.1.0 upgrade path: an existing single-organisation install gets a Pro
   // subscription so nobody is locked out by the upgrade itself.
   $plan=self::planBySlug("pro");
   $id=Model::insert("subscriptions",["organisation_id"=>$orgId,"plan_id"=>$plan["id"],"status"=>"active","billing_interval"=>"monthly","current_period_start"=>now_sql(),"current_period_end"=>date("Y-m-d H:i:s",time()+30*86400),"notes"=>"Created automatically on SaaS upgrade — review in Platform admin."]);
   self::logEvent($orgId,$id,"subscription.legacy_created","system",null,"Legacy organisation given Pro subscription on upgrade");
   $sub=Model::find("subscriptions",$id);
  }
  if($sub) $sub=self::refresh($sub);
  return $sub;
 }
 // Lazy lifecycle transitions, also run by cron for every tenant.
 public static function refresh($sub){
  if(!$sub||!empty($sub["is_free"])) return $sub; $now=time(); $upd=[];
  $status=$sub["status"];
  if($status==="trialing"&&$sub["trial_ends_at"]&&strtotime($sub["trial_ends_at"])<$now){ $upd=["status"=>"suspended","suspended_at"=>now_sql(),"notes"=>"Trial ended without a paid plan."]; }
  elseif($status==="active"&&$sub["current_period_end"]&&strtotime($sub["current_period_end"])<$now){
    if(!empty($sub["cancel_at_period_end"])) $upd=["status"=>"cancelled","cancelled_at"=>now_sql()];
    else $upd=["status"=>"past_due","past_due_since"=>$sub["current_period_end"]];
  }
  if(($upd["status"]??$status)==="past_due"){
    $since=strtotime($upd["past_due_since"]??$sub["past_due_since"]??now_sql());
    if($since+self::graceDays()*86400<$now) $upd=["status"=>"suspended","suspended_at"=>now_sql(),"notes"=>"Payment overdue beyond ".self::graceDays()."-day grace period."];
  }
  if($upd){ Model::update("subscriptions",$sub["id"],$upd); $org=self::org($sub["organisation_id"]);
    if($org) Model::update("organisations",$org["id"],["subscription_status"=>$upd["status"]]);
    self::logEvent($sub["organisation_id"],$sub["id"],"subscription.".$upd["status"],"system",null,"Automatic lifecycle transition");
    $sub=array_merge($sub,$upd);
  }
  return $sub;
 }
 public static function blockedStatuses(){ return ["suspended","expired","cancelled"]; }
 public static function isBlocked($sub){ return $sub&&in_array($sub["status"],self::blockedStatuses(),true); }
 public static function isOwner($user){ return $user&&in_array("organisation-owner",AuthService::roles($user["id"]),true); }
 public static function usage($orgId){
  $c=function($t) use($orgId){ try{ return (int)Model::scalar("SELECT COUNT(*) FROM `$t` WHERE organisation_id=? AND deleted_at IS NULL",[$orgId]); }catch(\Throwable $e){ return 0; } };
  return ["employees"=>$c("employees"),"companies"=>$c("companies"),"branches"=>$c("branches")];
 }
 // Returns an error string when creating one more of $resource would break the plan.
 public static function limitError($orgId,$resource){
  if(self::isPlatformOrg($orgId)) return null;
  $sub=self::subscriptionForOrg($orgId,true); if(!$sub) return null;
  $plan=self::plan($sub["plan_id"]); if(!$plan) return null;
  $map=["employees"=>"employee_limit","companies"=>"company_limit","branches"=>"branch_limit"];
  if(!isset($map[$resource])) return null;
  $limit=(int)$plan[$map[$resource]]; $used=self::usage($orgId)[$resource];
  if($limit>0&&$used>=$limit) return "Your ".$plan["name"]." plan allows ".$limit." ".$resource." and you already have ".$used.". Upgrade your plan on the Billing page to add more.";
  return null;
 }
 public static function logEvent($orgId,$subId,$type,$provider="system",$providerEventId=null,$payload=null){
  try{ if($providerEventId){ $ex=Model::one("SELECT id FROM billing_events WHERE provider_event_id=?",[$providerEventId]); if($ex) return $ex["id"]; }
   return Model::insert("billing_events",["organisation_id"=>$orgId,"subscription_id"=>$subId,"provider"=>$provider,"event_type"=>$type,"provider_event_id"=>$providerEventId,"payload"=>is_string($payload)?$payload:json_encode($payload),"processed_at"=>now_sql()]);
  }catch(\Throwable $e){ return null; }
 }
 public static function setStatus($sub,$status,$extra=[]){
  // Any admin status change (suspend, trial, closure) ends free access.
  $upd=array_merge(["status"=>$status,"is_free"=>0],$extra); Model::update("subscriptions",$sub["id"],$upd);
  Model::update("organisations",$sub["organisation_id"],["subscription_status"=>$status]);
  self::logEvent($sub["organisation_id"],$sub["id"],"subscription.".$status,"admin",null,json_encode($extra));
  return Model::find("subscriptions",$sub["id"]);
 }
 public static function priceFor($plan,$interval){ return $interval==="annual"?(float)$plan["price_annual"]:(float)$plan["price_monthly"]; }
 public static function markManualPaid($sub,$amount=null,$interval=null,$provider="manual"){
  $plan=self::plan($sub["plan_id"]); $interval=$interval?:($sub["billing_interval"]?: "monthly");
  $amount=$amount===null?self::priceFor($plan,$interval):(float)$amount;
  $start=time(); $base=($sub["current_period_end"]&&strtotime($sub["current_period_end"])>$start&&$sub["status"]==="active")?strtotime($sub["current_period_end"]):$start;
  $end=strtotime($interval==="annual"?"+1 year":"+1 month",$base);
  $invId=Model::insert("billing_invoices",["organisation_id"=>$sub["organisation_id"],"subscription_id"=>$sub["id"],
    "invoice_number"=>"INV-".date("Ym")."-".strtoupper(substr(bin2hex(random_bytes(3)),0,6)),"amount"=>$amount,"currency"=>"GBP",
    "status"=>"paid","provider"=>$provider,"period_start"=>date("Y-m-d H:i:s",$base),"period_end"=>date("Y-m-d H:i:s",$end),"paid_at"=>now_sql()]);
  $upd=["status"=>"active","billing_interval"=>$interval,"current_period_start"=>date("Y-m-d H:i:s",$base),"current_period_end"=>date("Y-m-d H:i:s",$end),
        "past_due_since"=>null,"suspended_at"=>null,"cancel_at_period_end"=>0,"is_free"=>0,"last_payment_at"=>now_sql()];
  Model::update("subscriptions",$sub["id"],$upd); Model::update("organisations",$sub["organisation_id"],["subscription_status"=>"active"]);
  self::logEvent($sub["organisation_id"],$sub["id"],"payment.manual_paid",$provider,null,json_encode(["invoice_id"=>$invId,"amount"=>$amount,"interval"=>$interval]));
  return Model::find("subscriptions",$sub["id"]);
 }
 // Platform admin lets a business use the app without paying. Plan limits still apply.
 // Returns an error string when a live card subscription could still charge them.
 public static function grantFree($sub){
  if(!empty($sub["stripe_subscription_id"])&&$sub["status"]!=="cancelled") return "This business has a card subscription in Stripe. Cancel it in the Stripe dashboard first, so they are not charged, then give free access.";
  self::setStatus($sub,"active",["is_free"=>1,"past_due_since"=>null,"suspended_at"=>null,"cancelled_at"=>null,"cancel_at_period_end"=>0,
    "trial_ends_at"=>null,"current_period_end"=>null,"stripe_subscription_id"=>null]);
  return null;
 }
 // Ending free access starts the normal grace period, so nobody is locked out on the spot.
 public static function endFree($sub){
  self::setStatus($sub,"past_due",["past_due_since"=>now_sql(),"current_period_end"=>now_sql()]);
 }
 public static function changePlan($sub,$plan,$interval=null){
  $usage=self::usage($sub["organisation_id"]);
  foreach(["employees"=>"employee_limit","companies"=>"company_limit","branches"=>"branch_limit"] as $r=>$col){
    if((int)$plan[$col]>0&&$usage[$r]>(int)$plan[$col]) return "You have ".$usage[$r]." ".$r.", but ".$plan["name"]." allows ".(int)$plan[$col].". Remove some ".$r." first, or choose a bigger plan.";
  }
  Model::update("subscriptions",$sub["id"],["plan_id"=>$plan["id"],"billing_interval"=>$interval?:$sub["billing_interval"]]);
  self::logEvent($sub["organisation_id"],$sub["id"],"subscription.plan_changed","admin",null,json_encode(["plan"=>$plan["slug"],"interval"=>$interval]));
  return null;
 }
 public static function bannerFor($user){
  if(!$user||AuthService::isSuper($user)||self::isPlatformOrg($user["organisation_id"])) return null;
  $sub=self::subscriptionForOrg($user["organisation_id"],true); if(!$sub) return null;
  $plan=self::plan($sub["plan_id"]); $pname=$plan?$plan["name"]:"";
  if($sub["status"]==="trialing"&&$sub["trial_ends_at"]){ $days=max(0,(int)ceil((strtotime($sub["trial_ends_at"])-time())/86400));
    return ["type"=>"info","msg"=>"Free trial: ".$days." day".($days===1?"":"s")." left on the ".$pname." plan (ends ".date("j M Y",strtotime($sub["trial_ends_at"]))."). ".(self::isOwner($user)?"Add payment on the Billing page to keep access.":"Ask your account owner to add payment before the trial ends.")]; }
  if($sub["status"]==="past_due"){ $left=self::graceDays()-(int)floor((time()-strtotime($sub["past_due_since"]?:now_sql()))/86400);
    return ["type"=>"error","msg"=>"Payment overdue. Access continues for ".max(0,$left)." more day".($left===1?"":"s")." (grace period), then this account will be suspended. ".(self::isOwner($user)?"Please pay on the Billing page.":"Please tell your account owner.")]; }
  if(!empty($sub["cancel_at_period_end"])&&$sub["current_period_end"]) return ["type"=>"info","msg"=>"This subscription is set to cancel on ".date("j M Y",strtotime($sub["current_period_end"])).". Access continues until then."];
  return null;
 }
 public static function sendMailOrLog($email,$subject,$body,$logName="mail.log"){
  $sent=false;
  if(envv("MAIL_ENABLED","0")==="1") $sent=@mail($email,$subject,$body,"From: ".envv("MAIL_FROM","no-reply@example.com"));
  if(!$sent){ @mkdir(base_path("storage/logs"),0775,true); file_put_contents(base_path("storage/logs/".$logName),now_sql()." TO ".$email." SUBJECT ".$subject."\n".$body."\n---\n",FILE_APPEND); }
  return $sent;
 }
 public static function ownerOf($orgId){
  return Model::one("SELECT u.* FROM users u JOIN user_roles ur ON ur.user_id=u.id JOIN roles r ON r.id=ur.role_id WHERE u.organisation_id=? AND r.slug='organisation-owner' AND u.deleted_at IS NULL ORDER BY u.id LIMIT 1",[$orgId]);
 }
 public static function cronRun(){
  $summary=["checked"=>0,"suspended"=>0,"past_due"=>0,"cancelled"=>0,"reminders"=>0];
  $subs=Model::query("SELECT * FROM subscriptions WHERE deleted_at IS NULL");
  foreach($subs as $sub){ $summary["checked"]++; $before=$sub["status"]; $sub=self::refresh($sub);
    if($sub["status"]!==$before&&isset($summary[$sub["status"]])) $summary[$sub["status"]]++;
    $owner=self::ownerOf($sub["organisation_id"]); $org=self::org($sub["organisation_id"]);
    if($sub["status"]==="trialing"&&$sub["trial_ends_at"]){
      $days=(strtotime($sub["trial_ends_at"])-time())/86400;
      if($days<=3&&$days>0){ $key="trial_reminder_".date("Y-m-d",strtotime($sub["trial_ends_at"]));
        $ex=Model::one("SELECT id FROM billing_events WHERE subscription_id=? AND event_type=?",[$sub["id"],$key]);
        if(!$ex){ self::logEvent($sub["organisation_id"],$sub["id"],$key,"cron",null,"Trial ending reminder");
          if($owner){ self::sendMailOrLog($owner["email"],"Your trial ends soon — ".app_name(),"Hello ".$owner["name"].",\n\nYour free trial for ".($org["name"]??"your business")." ends on ".date("j F Y",strtotime($sub["trial_ends_at"])).". Add payment here to keep access: ".app_url("billing")."\n","billing-reminders.log");
            AuthService::notify($owner["id"],$sub["organisation_id"],"Trial ending soon","Your trial ends ".date("j M Y",strtotime($sub["trial_ends_at"])).". Open Billing to add payment.","billing","billing"); }
          $summary["reminders"]++; } }
    }
    if($sub["status"]==="past_due"&&$owner){ $key="past_due_reminder_".date("Y-m-d");
      $ex=Model::one("SELECT id FROM billing_events WHERE subscription_id=? AND event_type=?",[$sub["id"],$key]);
      if(!$ex){ self::logEvent($sub["organisation_id"],$sub["id"],$key,"cron",null,"Past due reminder");
        self::sendMailOrLog($owner["email"],"Payment overdue — ".app_name(),"Hello ".$owner["name"].",\n\nPayment for ".($org["name"]??"your business")." is overdue. Access continues during the ".self::graceDays()."-day grace period, then the account is suspended. Pay here: ".app_url("billing")."\n","billing-reminders.log");
        AuthService::notify($owner["id"],$sub["organisation_id"],"Payment overdue","Please pay on the Billing page before the grace period ends.","billing","billing");
        $summary["reminders"]++; } }
  }
  return $summary;
 }
 public static function mrr(){
  $total=0;$trialPotential=0;
  foreach(Model::query("SELECT s.*,p.price_monthly,p.price_annual FROM subscriptions s JOIN plans p ON p.id=s.plan_id WHERE s.deleted_at IS NULL") as $s){
    $monthly=$s["billing_interval"]==="annual"?(float)$s["price_annual"]/12:(float)$s["price_monthly"];
    if(!empty($s["is_free"])) continue;
    if($s["status"]==="active") $total+=$monthly;
    if($s["status"]==="trialing") $trialPotential+=$monthly;
    if($s["status"]==="past_due") $total+=$monthly;
  }
  return ["mrr"=>round($total,2),"trial_potential"=>round($trialPotential,2)];
 }
 // Owner data export: ZIP of CSVs, own tenant only, secrets stripped.
 public static function exportZip($orgId){
  $tables=["organisations","companies","branches","departments","positions","employees","attendance_records","attendance_breaks","break_requests","shifts","shift_assignments","leave_requests","leave_balances","payroll_periods","payroll_runs","payroll_items","payslips","expenses","tasks","clients","workplaces","assets","subscriptions","billing_invoices"];
  $strip=["password_hash","break_code_hash","token_hash"];
  $tmp=tempnam(sys_get_temp_dir(),"export"); $zip=new \ZipArchive(); $zip->open($tmp,\ZipArchive::OVERWRITE);
  foreach($tables as $t){ $cols=Model::tableColumns($t); if(!$cols) continue;
    if($t==="organisations") $rows=Model::query("SELECT * FROM organisations WHERE id=?",[$orgId]);
    elseif($t==="attendance_breaks") $rows=Model::query("SELECT ab.* FROM attendance_breaks ab JOIN attendance_records a ON a.id=ab.attendance_id WHERE a.organisation_id=?",[$orgId]);
    elseif(in_array("organisation_id",$cols,true)) $rows=Model::query("SELECT * FROM `$t` WHERE organisation_id=?",[$orgId]);
    else continue;
    $fh=fopen("php://temp","r+"); $keep=array_values(array_diff($cols,$strip)); fputcsv($fh,$keep);
    foreach($rows as $r){ $line=[]; foreach($keep as $c) $line[]=$r[$c]??""; csv_row($fh,$line); }
    rewind($fh); $zip->addFromString($t.".csv",stream_get_contents($fh)); fclose($fh);
  }
  $zip->addFromString("README.txt","Data export for organisation #".$orgId." generated ".now_sql().".\nContains your business data as CSV files. Passwords and manager break codes are never included.\n");
  $zip->close(); return $tmp;
 }
}
