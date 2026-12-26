<?php
namespace App\Controllers;
use App\Models\Model; use App\Services\AuthService; use App\Services\SaasService; use App\Services\StripeService; use App\Middleware\AuthMiddleware;
class BillingController extends BaseController{
 protected function owner(){ $u=AuthMiddleware::requireLogin();
  if(AuthService::isSuper($u)) redirect("platform");
  if(!SaasService::isOwner($u)) abort(403,"Only the account owner can manage billing.");
  return $u; }
 public function index(){ $u=$this->owner(); $orgId=$u["organisation_id"];
  $sub=SaasService::subscriptionForOrg($orgId,true); $plan=$sub?SaasService::plan($sub["plan_id"]):null;
  $invoices=Model::query("SELECT * FROM billing_invoices WHERE organisation_id=? AND deleted_at IS NULL ORDER BY id DESC LIMIT 50",[$orgId]);
  $closure=Model::one("SELECT * FROM account_closure_requests WHERE organisation_id=? AND status='pending' AND deleted_at IS NULL ORDER BY id DESC",[$orgId]);
  $this->view("billing/index",["sub"=>$sub,"plan"=>$plan,"plans"=>SaasService::plans(),"usage"=>SaasService::usage($orgId),
    "invoices"=>$invoices,"stripe"=>StripeService::configured(),"closure"=>$closure,"title"=>"Billing & Plan"]);
 }
 // With free access there is nothing to buy, change or cancel.
 protected function stopIfFree($sub){ if(!empty($sub["is_free"])){ flash("success","Your account has free access. There is nothing to pay or cancel."); redirect("billing"); } }
 // A live Stripe subscription must be changed in the portal; a second Checkout would bill twice.
 protected function portalIfSubscribed($sub){ if(!StripeService::configured()||empty($sub["stripe_subscription_id"])||empty($sub["stripe_customer_id"])||!in_array($sub["status"],["active","past_due"],true)) return;
  [$code,$res]=StripeService::createPortal($sub["stripe_customer_id"]); if($code===200&&!empty($res["url"])) redirect($res["url"]);
  flash("error","Stripe portal could not open: ".($res["error"]["message"]??"unknown error")); redirect("billing"); }
 public function changePlan(){ $u=$this->owner(); csrf_check(); $orgId=$u["organisation_id"];
  $sub=SaasService::subscriptionForOrg($orgId,true);
  $this->stopIfFree($sub);
  $plan=SaasService::planBySlug($_POST["plan"]??""); $interval=($_POST["interval"]??"monthly")==="annual"?"annual":"monthly";
  if(!$plan){ flash("error","Please choose a plan."); redirect("billing"); }
  $usage=SaasService::usage($orgId); foreach(["employees"=>"employee_limit","companies"=>"company_limit","branches"=>"branch_limit"] as $r=>$col){ if((int)$plan[$col]>0&&$usage[$r]>(int)$plan[$col]){ flash("error","You have ".$usage[$r]." ".$r.", but ".$plan["name"]." allows ".(int)$plan[$col]."."); redirect("billing"); } }
  if($plan["id"]!=$sub["plan_id"]||$interval!==$sub["billing_interval"]) $this->portalIfSubscribed($sub);
  // Paid upgrade through Stripe Checkout when Stripe is configured and not trialing.
  if(StripeService::configured()&&$sub["status"]!=="trialing"&&($plan["id"]!=$sub["plan_id"]||$interval!=$sub["billing_interval"])){
    $org=SaasService::org($orgId); [$code,$res]=StripeService::createCheckout($org,$u,$plan,$interval,$sub);
    if($code===200&&!empty($res["url"])) redirect($res["url"]);
    flash("error","Stripe checkout could not start: ".($res["error"]["message"]??"unknown error")); redirect("billing");
  }
  $err=SaasService::changePlan($sub,$plan,$interval);
  if($err){ flash("error",$err); redirect("billing"); }
  flash("success","Plan changed to ".$plan["name"]." (".$interval.").".($sub["status"]==="trialing"?" Your trial continues to ".date("j M Y",strtotime($sub["trial_ends_at"])).".":""));
  redirect("billing");
 }
 public function checkout(){ $u=$this->owner(); csrf_check(); $orgId=$u["organisation_id"];
  $sub=SaasService::subscriptionForOrg($orgId,true);
  $this->stopIfFree($sub);
  $plan=SaasService::planBySlug($_POST["plan"]??"")?:SaasService::plan($sub["plan_id"]);
  $interval=($_POST["interval"]??$sub["billing_interval"]??"monthly")==="annual"?"annual":"monthly";
  if(!StripeService::configured()){ flash("error","Card payment is not switched on yet. Please use the manual payment instructions on this page."); redirect("billing"); }
  $this->portalIfSubscribed($sub);
  [$code,$res]=StripeService::createCheckout(SaasService::org($orgId),$u,$plan,$interval,$sub);
  if($code===200&&!empty($res["url"])) redirect($res["url"]);
  flash("error","Stripe checkout could not start: ".($res["error"]["message"]??"unknown error")); redirect("billing");
 }
 public function portal(){ $u=$this->owner(); csrf_check();
  $sub=SaasService::subscriptionForOrg($u["organisation_id"],true);
  if(!StripeService::configured()||empty($sub["stripe_customer_id"])){ flash("error","Card management is available after your first card payment."); redirect("billing"); }
  [$code,$res]=StripeService::createPortal($sub["stripe_customer_id"]);
  if($code===200&&!empty($res["url"])) redirect($res["url"]);
  flash("error","Stripe portal could not open: ".($res["error"]["message"]??"unknown error")); redirect("billing");
 }
 protected function stripeCancelFlag($sub,$flag){ if(!StripeService::configured()||empty($sub["stripe_subscription_id"])) return true;
  [$code,$res]=StripeService::api("subscriptions/".rawurlencode($sub["stripe_subscription_id"]),["cancel_at_period_end"=>$flag]); if($code===200) return true;
  flash("error","Stripe could not be updated: ".($res["error"]["message"]??"unknown error").". Nothing was changed."); return false; }
 public function cancel(){ $u=$this->owner(); csrf_check();
  $sub=SaasService::subscriptionForOrg($u["organisation_id"],true);
  $this->stopIfFree($sub);
  if($sub["status"]==="trialing"){ SaasService::setStatus($sub,"cancelled",["cancelled_at"=>now_sql()]); flash("success","Trial cancelled. Your data stays available to export — contact us if you want to restart."); }
  else { if(!$this->stripeCancelFlag($sub,true)) redirect("billing");
    Model::update("subscriptions",$sub["id"],["cancel_at_period_end"=>1]);
    SaasService::logEvent($sub["organisation_id"],$sub["id"],"subscription.cancel_scheduled","owner",null,null);
    flash("success","Subscription will cancel on ".date("j M Y",strtotime($sub["current_period_end"]??now_sql())).". You keep full access until then."); }
  redirect("billing");
 }
 public function reactivate(){ $u=$this->owner(); csrf_check();
  $sub=SaasService::subscriptionForOrg($u["organisation_id"],true);
  $this->stopIfFree($sub);
  if(!empty($sub["cancel_at_period_end"])&&$sub["status"]==="active"){ if(!$this->stripeCancelFlag($sub,false)) redirect("billing");
    Model::update("subscriptions",$sub["id"],["cancel_at_period_end"=>0]);
    SaasService::logEvent($sub["organisation_id"],$sub["id"],"subscription.reactivated","owner",null,null);
    flash("success","Subscription reactivated — it will renew as normal."); }
  else flash("error","To restart a cancelled or suspended account, please pay using the options on this page or contact support.");
  redirect("billing");
 }
 public function export(){ $u=$this->owner();
  $file=SaasService::exportZip($u["organisation_id"]);
  AuthService::audit("data_export","organisations",$u["organisation_id"],"Owner exported tenant data (CSV ZIP)");
  header("Content-Type: application/zip");
  header("Content-Disposition: attachment; filename=my-business-data-".date("Y-m-d").".zip");
  header("Content-Length: ".filesize($file)); readfile($file); @unlink($file); exit;
 }
 public function closureRequest(){ $u=$this->owner(); csrf_check();
  $ex=Model::one("SELECT id FROM account_closure_requests WHERE organisation_id=? AND status='pending' AND deleted_at IS NULL",[$u["organisation_id"]]);
  if($ex){ flash("error","A closure request is already pending. We will confirm by email."); redirect("billing"); }
  Model::insert("account_closure_requests",["organisation_id"=>$u["organisation_id"],"requested_by"=>$u["id"],"reason"=>trim($_POST["reason"]??""),"status"=>"pending"]);
  SaasService::logEvent($u["organisation_id"],null,"account.closure_requested","owner",null,trim($_POST["reason"]??""));
  flash("success","Closure requested. Please export your data first. We will confirm by email before anything is deleted, and keep only what the law requires us to retain.");
  redirect("billing");
 }
 public function suspended(){ $u=AuthMiddleware::requireLogin();
  $sub=SaasService::subscriptionForOrg($u["organisation_id"],true);
  $this->view("billing/suspended",["sub"=>$sub,"title"=>"Account suspended"]);
 }
}
