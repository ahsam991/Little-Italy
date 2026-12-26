<?php
namespace App\Services;
use App\Models\Model;
// Stripe via direct HTTPS API (no SDK / Composer needed on Hostinger).
class StripeService{
 public static function configured(){ return (bool)envv("STRIPE_SECRET_KEY"); }
 // What the platform owner still has to fill in. Names only, never the values.
 public static function setupStatus($plans){
  $items=["STRIPE_SECRET_KEY"=>(bool)envv("STRIPE_SECRET_KEY"),"STRIPE_WEBHOOK_SECRET"=>(bool)envv("STRIPE_WEBHOOK_SECRET")];
  foreach($plans as $pl) foreach(["monthly","annual"] as $i) $items[$pl["name"]." ".$i." Price ID"]=(bool)self::priceId($pl,$i);
  return $items;
 }
 public static function priceId($plan,$interval){
  $envKey="STRIPE_PRICE_".strtoupper($plan["slug"])."_".strtoupper($interval);
  return envv($envKey)?:($interval==="annual"?($plan["stripe_price_annual"]??null):($plan["stripe_price_monthly"]??null));
 }
 protected static function flatten($params,$prefix="",&$out=[]){
  foreach($params as $k=>$v){ $key=$prefix===""?$k:$prefix."[".$k."]";
    if(is_array($v)) self::flatten($v,$key,$out);
    elseif(is_bool($v)) $out[$key]=$v?"true":"false";
    elseif($v!==null) $out[$key]=(string)$v; }
  return $out;
 }
 public static function api($path,$params=[]){
  if(!self::configured()) return [0,["error"=>["message"=>"Stripe is not configured."]]];
  $ch=curl_init("https://api.stripe.com/v1/".$path);
  curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_TIMEOUT=>30,
    CURLOPT_USERPWD=>envv("STRIPE_SECRET_KEY").":",
    CURLOPT_POSTFIELDS=>http_build_query(self::flatten($params))]);
  $body=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $err=curl_error($ch); curl_close($ch);
  if($body===false) return [0,["error"=>["message"=>"Could not reach Stripe: ".$err]]];
  return [$code,json_decode($body,true)?:[]];
 }
 public static function createCheckout($org,$user,$plan,$interval,$sub){
  $price=self::priceId($plan,$interval);
  if(!$price) return [0,["error"=>["message"=>"No Stripe Price ID is set for ".$plan["name"]." (".$interval."). Add it in .env or Platform admin → Plans."]]];
  $params=["mode"=>"subscription","line_items"=>[["price"=>$price,"quantity"=>1]],
    "success_url"=>app_url("billing?checkout=success"),"cancel_url"=>app_url("billing?checkout=cancelled"),
    "client_reference_id"=>(string)$org["id"],
    "metadata"=>["organisation_id"=>(string)$org["id"],"plan_slug"=>$plan["slug"],"interval"=>$interval],
    "subscription_data"=>["metadata"=>["organisation_id"=>(string)$org["id"],"plan_slug"=>$plan["slug"],"interval"=>$interval]]];
  if(!empty($sub["stripe_customer_id"])) $params["customer"]=$sub["stripe_customer_id"]; else $params["customer_email"]=$user["email"];
  return self::api("checkout/sessions",$params);
 }
 public static function createPortal($customerId){
  return self::api("billing_portal/sessions",["customer"=>$customerId,"return_url"=>app_url("billing")]);
 }
 // Stripe webhook signature: header "t=...,v1=..." ; signed payload "t.rawBody".
 public static function verifySignature($payload,$header,$secret,$tolerance=300){
  if(!$secret||!$header) return false;
  $t=null;$sigs=[];
  foreach(explode(",",$header) as $part){ $kv=explode("=",trim($part),2); if(count($kv)!==2) continue;
    if($kv[0]==="t") $t=$kv[1]; if($kv[0]==="v1") $sigs[]=$kv[1]; }
  if(!$t||!$sigs) return false;
  if($tolerance>0&&abs(time()-(int)$t)>$tolerance) return false;
  $expected=hash_hmac("sha256",$t.".".$payload,$secret);
  foreach($sigs as $sig) if(hash_equals($expected,$sig)) return true;
  return false;
 }
 protected static function findSub($obj){
  $meta=$obj["metadata"]??[];
  if(!empty($meta["organisation_id"])) return SaasService::subscriptionForOrg((int)$meta["organisation_id"]);
  if(!empty($obj["client_reference_id"])) return SaasService::subscriptionForOrg((int)$obj["client_reference_id"]);
  $sid=$obj["subscription"]??($obj["id"]??null);
  if($sid){ $s=Model::one("SELECT * FROM subscriptions WHERE stripe_subscription_id=? AND deleted_at IS NULL",[$sid]); if($s) return SaasService::refresh($s); }
  if(!empty($obj["customer"])){ $s=Model::one("SELECT * FROM subscriptions WHERE stripe_customer_id=? AND deleted_at IS NULL ORDER BY id DESC",[$obj["customer"]]); if($s) return SaasService::refresh($s); }
  return null;
 }
 public static function handleEvent($event){
  $type=$event["type"]??""; $obj=$event["data"]["object"]??[]; $eventId=$event["id"]??null;
  if($eventId&&Model::one("SELECT id FROM billing_events WHERE provider_event_id=?",[$eventId])) return "duplicate";
  // Newer Stripe API versions nest these fields; copy them to where the handlers look.
  $parent=$obj["parent"]["subscription_details"]??[];
  if(empty($obj["subscription"])&&!empty($parent["subscription"])) $obj["subscription"]=$parent["subscription"];
  if(empty($obj["metadata"])&&!empty($parent["metadata"])) $obj["metadata"]=$parent["metadata"];
  foreach(["current_period_end","current_period_start"] as $k) if(empty($obj[$k])&&!empty($obj["items"]["data"][0][$k])) $obj[$k]=$obj["items"]["data"][0][$k];
  $sub=self::findSub($obj);
  if(!$sub){ SaasService::logEvent(null,null,$type,"stripe",$eventId,json_encode($event)); return "no_subscription"; }
  $orgId=$sub["organisation_id"];
  if(!empty($sub["is_free"])){
    // Real money arriving means they are a paying customer again; anything else leaves free access alone.
    if(!in_array($type,["checkout.session.completed","invoice.paid","invoice.payment_succeeded"],true)){
      SaasService::logEvent($orgId,$sub["id"],$type,"stripe",$eventId,json_encode($event)); return "free_access"; }
    Model::update("subscriptions",$sub["id"],["is_free"=>0]); $sub["is_free"]=0;
  }
  if($type==="checkout.session.completed"){
    $planSlug=$obj["metadata"]["plan_slug"]??null; $interval=$obj["metadata"]["interval"]??$sub["billing_interval"]??"monthly";
    $upd=["status"=>"active","billing_interval"=>$interval,"stripe_customer_id"=>$obj["customer"]??$sub["stripe_customer_id"],
      "stripe_subscription_id"=>$obj["subscription"]??$sub["stripe_subscription_id"],"past_due_since"=>null,"suspended_at"=>null,"cancel_at_period_end"=>0,
      "current_period_start"=>now_sql(),"current_period_end"=>date("Y-m-d H:i:s",strtotime($interval==="annual"?"+1 year":"+1 month")),"last_payment_at"=>now_sql()];
    if($planSlug&&($plan=SaasService::planBySlug($planSlug))) $upd["plan_id"]=$plan["id"];
    Model::update("subscriptions",$sub["id"],$upd); Model::update("organisations",$orgId,["subscription_status"=>"active"]);
  } elseif($type==="invoice.paid"||$type==="invoice.payment_succeeded"){
    $amount=isset($obj["amount_paid"])?$obj["amount_paid"]/100:(isset($obj["total"])?$obj["total"]/100:0);
    $period=$obj["lines"]["data"][0]["period"]??null;
    $ex=!empty($obj["id"])?Model::one("SELECT id FROM billing_invoices WHERE provider_invoice_id=?",[$obj["id"]]):null;
    $inv=["organisation_id"=>$orgId,"subscription_id"=>$sub["id"],"invoice_number"=>$obj["number"]??("STRIPE-".($obj["id"]??"")),
      "amount"=>$amount,"currency"=>strtoupper($obj["currency"]??"GBP"),"status"=>"paid","provider"=>"stripe","provider_invoice_id"=>$obj["id"]??null,
      "period_start"=>$period?date("Y-m-d H:i:s",$period["start"]):null,"period_end"=>$period?date("Y-m-d H:i:s",$period["end"]):null,
      "paid_at"=>now_sql(),"hosted_invoice_url"=>$obj["hosted_invoice_url"]??null];
    if($ex) Model::update("billing_invoices",$ex["id"],$inv); else Model::insert("billing_invoices",$inv);
    $upd=["status"=>"active","past_due_since"=>null,"suspended_at"=>null,"last_payment_at"=>now_sql()];
    if($period) $upd["current_period_end"]=date("Y-m-d H:i:s",$period["end"]);
    if(!empty($obj["customer"])) $upd["stripe_customer_id"]=$obj["customer"];
    if(!empty($obj["subscription"])) $upd["stripe_subscription_id"]=$obj["subscription"];
    Model::update("subscriptions",$sub["id"],$upd); Model::update("organisations",$orgId,["subscription_status"=>"active"]);
  } elseif($type==="invoice.payment_failed"){
    $amount=isset($obj["amount_due"])?$obj["amount_due"]/100:0;
    $ex=!empty($obj["id"])?Model::one("SELECT id FROM billing_invoices WHERE provider_invoice_id=?",[$obj["id"]]):null;
    $inv=["organisation_id"=>$orgId,"subscription_id"=>$sub["id"],"invoice_number"=>$obj["number"]??("STRIPE-".($obj["id"]??"")),
      "amount"=>$amount,"currency"=>strtoupper($obj["currency"]??"GBP"),"status"=>"payment_failed","provider"=>"stripe","provider_invoice_id"=>$obj["id"]??null,
      "due_at"=>!empty($obj["due_date"])?date("Y-m-d H:i:s",$obj["due_date"]):now_sql(),"hosted_invoice_url"=>$obj["hosted_invoice_url"]??null];
    if($ex) Model::update("billing_invoices",$ex["id"],$inv); else Model::insert("billing_invoices",$inv);
    if($sub["status"]!=="suspended"){ Model::update("subscriptions",$sub["id"],["status"=>"past_due","past_due_since"=>$sub["past_due_since"]?:now_sql()]);
      Model::update("organisations",$orgId,["subscription_status"=>"past_due"]); }
    $owner=SaasService::ownerOf($orgId);
    if($owner) AuthService::notify($owner["id"],$orgId,"Payment failed","Your card payment failed. Please update payment on the Billing page.","billing","billing");
  } elseif($type==="customer.subscription.updated"||$type==="customer.subscription.deleted"){
    $map=["active"=>"active","trialing"=>"trialing","past_due"=>"past_due","unpaid"=>"past_due","canceled"=>"cancelled","incomplete_expired"=>"cancelled","paused"=>"suspended"];
    $status=$type==="customer.subscription.deleted"?"cancelled":($map[$obj["status"]??""]??$sub["status"]);
    $upd=["status"=>$status,"stripe_subscription_id"=>$obj["id"]??$sub["stripe_subscription_id"],"stripe_customer_id"=>$obj["customer"]??$sub["stripe_customer_id"],
      "cancel_at_period_end"=>!empty($obj["cancel_at_period_end"])?1:0];
    if(!empty($obj["current_period_end"])) $upd["current_period_end"]=date("Y-m-d H:i:s",$obj["current_period_end"]);
    if(!empty($obj["current_period_start"])) $upd["current_period_start"]=date("Y-m-d H:i:s",$obj["current_period_start"]);
    if(!empty($obj["trial_end"])) $upd["trial_ends_at"]=date("Y-m-d H:i:s",$obj["trial_end"]);
    if($status==="past_due"&&empty($sub["past_due_since"])) $upd["past_due_since"]=now_sql();
    if($status==="active"){ $upd["past_due_since"]=null; $upd["suspended_at"]=null; }
    if($status==="cancelled") $upd["cancelled_at"]=now_sql();
    $planSlug=$obj["metadata"]["plan_slug"]??null;
    if($planSlug&&($plan=SaasService::planBySlug($planSlug))) $upd["plan_id"]=$plan["id"];
    Model::update("subscriptions",$sub["id"],$upd); Model::update("organisations",$orgId,["subscription_status"=>$status]);
  }
  SaasService::logEvent($orgId,$sub["id"],$type,"stripe",$eventId,json_encode($event));
  return "ok";
 }
}
