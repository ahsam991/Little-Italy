<?php
namespace App\Controllers;
use App\Models\Model; use App\Services\AuthService; use App\Services\SaasService; use App\Services\StripeService; use App\Middleware\AuthMiddleware;
// Platform Super Admin (Md). Metadata only: tenant names, plan, status, counts.
// No impersonation and no browsing tenant employee private data in v2.0.
class PlatformController extends BaseController{
 protected function guard(){ $u=AuthMiddleware::requireLogin();
  if(!AuthService::isSuper($u)) abort(403,"Platform admin is for the platform owner only."); return $u; }
 public function index(){ $this->guard();
  $tenants=Model::query("SELECT o.id,o.name,o.email,o.status,o.created_at,o.closure_status,s.id sub_id,s.status sub_status,s.billing_interval,s.trial_ends_at,s.current_period_end,s.cancel_at_period_end,s.is_free,p.name plan_name,p.slug plan_slug FROM organisations o LEFT JOIN subscriptions s ON s.id=(SELECT MAX(id) FROM subscriptions WHERE organisation_id=o.id AND deleted_at IS NULL) LEFT JOIN plans p ON p.id=s.plan_id WHERE o.deleted_at IS NULL AND (o.is_platform IS NULL OR o.is_platform=0) ORDER BY o.id DESC");
  foreach($tenants as &$t){ $t["usage"]=SaasService::usage($t["id"]);
    if($t["sub_id"]){ $sub=SaasService::refresh(Model::find("subscriptions",$t["sub_id"])); $t["sub_status"]=$sub["status"]; } }
  unset($t);
  $trialsEnding=array_filter($tenants,fn($t)=>$t["sub_status"]==="trialing"&&$t["trial_ends_at"]&&strtotime($t["trial_ends_at"])<time()+3*86400);
  $closures=Model::query("SELECT c.*,o.name org_name,u.email owner_email FROM account_closure_requests c JOIN organisations o ON o.id=c.organisation_id LEFT JOIN users u ON u.id=c.requested_by WHERE c.status='pending' AND c.deleted_at IS NULL ORDER BY c.id DESC");
  $plans=SaasService::plans();
  $this->view("platform/index",["tenants"=>$tenants,"plans"=>$plans,"stripeSetup"=>StripeService::setupStatus($plans),"mrr"=>SaasService::mrr(),
    "trialsEnding"=>$trialsEnding,"closures"=>$closures,"title"=>"Platform Admin"]);
 }
 protected function sub($orgId){ $s=SaasService::subscriptionForOrg((int)$orgId,true); if(!$s) abort(404,"Tenant not found"); return $s; }
 public function freeAccess($id){ $this->guard(); csrf_check(); $sub=$this->sub($id);
  if(($_POST["on"]??"")==="1"){ $err=SaasService::grantFree($sub);
    flash($err?"error":"success",$err?:"Free access is on. This business can use the app without paying."); }
  elseif(!empty($sub["is_free"])){ SaasService::endFree($sub);
    flash("success","Free access ended. They have ".SaasService::graceDays()." days to pay before the account is suspended."); }
  redirect("platform"); }
 public function suspend($id){ $this->guard(); csrf_check(); $sub=$this->sub($id);
  SaasService::setStatus($sub,"suspended",["suspended_at"=>now_sql(),"notes"=>"Suspended by platform admin."]);
  flash("success","Tenant suspended. Owner can still log in to Billing and export data."); redirect("platform"); }
 public function reactivate($id){ $this->guard(); csrf_check(); $sub=$this->sub($id);
  $status=($sub["trial_ends_at"]&&strtotime($sub["trial_ends_at"])>time())?"trialing":"active";
  $extra=["suspended_at"=>null,"past_due_since"=>null];
  if($status==="active"&&(!$sub["current_period_end"]||strtotime($sub["current_period_end"])<time())) $extra["current_period_end"]=date("Y-m-d H:i:s",time()+30*86400);
  SaasService::setStatus($sub,$status,$extra);
  flash("success","Tenant reactivated (".$status.")."); redirect("platform"); }
 public function extendTrial($id){ $this->guard(); csrf_check(); $sub=$this->sub($id);
  if(!empty($sub["is_free"])){ flash("error","This business has free access. End it first to start a trial."); redirect("platform"); }
  $days=max(1,min(90,(int)($_POST["days"]??7)));
  $base=($sub["trial_ends_at"]&&strtotime($sub["trial_ends_at"])>time())?strtotime($sub["trial_ends_at"]):time();
  $end=date("Y-m-d H:i:s",$base+$days*86400);
  SaasService::setStatus($sub,"trialing",["trial_ends_at"=>$end,"current_period_end"=>$end,"suspended_at"=>null]);
  flash("success","Trial extended by ".$days." days to ".date("j M Y",strtotime($end))."."); redirect("platform"); }
 public function changePlan($id){ $this->guard(); csrf_check(); $sub=$this->sub($id);
  $plan=SaasService::planBySlug($_POST["plan"]??""); if(!$plan){ flash("error","Unknown plan."); redirect("platform"); }
  $err=SaasService::changePlan($sub,$plan,($_POST["interval"]??"monthly")==="annual"?"annual":"monthly");
  flash($err?"error":"success",$err?:"Plan changed to ".$plan["name"]."."); redirect("platform"); }
 public function markPaid($id){ $this->guard(); csrf_check(); $sub=$this->sub($id);
  $amount=isset($_POST["amount"])&&$_POST["amount"]!==""?(float)$_POST["amount"]:null;
  SaasService::markManualPaid($sub,$amount,($_POST["interval"]??$sub["billing_interval"])==="annual"?"annual":"monthly");
  flash("success","Manual payment recorded. Tenant is active."); redirect("platform"); }
 public function plans(){ $this->guard();
  $this->view("platform/plans",["plans"=>SaasService::plans(),"title"=>"Plans & Pricing"]); }
 public function updatePlan($id){ $this->guard(); csrf_check(); $plan=Model::find("plans",(int)$id); if(!$plan) abort(404,"Plan not found");
  Model::update("plans",$id,[
   "price_monthly"=>max(0,(float)($_POST["price_monthly"]??$plan["price_monthly"])),
   "price_annual"=>max(0,(float)($_POST["price_annual"]??$plan["price_annual"])),
   "employee_limit"=>max(0,(int)($_POST["employee_limit"]??$plan["employee_limit"])),
   "company_limit"=>max(0,(int)($_POST["company_limit"]??$plan["company_limit"])),
   "branch_limit"=>max(0,(int)($_POST["branch_limit"]??$plan["branch_limit"])),
   "stripe_price_monthly"=>trim($_POST["stripe_price_monthly"]??"")?:null,
   "stripe_price_annual"=>trim($_POST["stripe_price_annual"]??"")?:null,
   "description"=>trim($_POST["description"]??$plan["description"])]);
  SaasService::logEvent(null,null,"plan.updated","admin",null,json_encode(["plan"=>$plan["slug"]]));
  flash("success",$plan["name"]." plan updated. Note: existing Stripe subscriptions keep their old Stripe price until you create new Stripe Prices and update the IDs.");
  redirect("platform/plans"); }
 public function events(){ $this->guard();
  $rows=Model::query("SELECT e.*,o.name org_name FROM billing_events e LEFT JOIN organisations o ON o.id=e.organisation_id WHERE e.deleted_at IS NULL ORDER BY e.id DESC LIMIT 200");
  $this->view("platform/events",["rows"=>$rows,"title"=>"Billing Events"]); }
 public function confirmClosure($id){ $u=$this->guard(); csrf_check();
  $req=Model::find("account_closure_requests",(int)$id); if(!$req) abort(404,"Request not found");
  Model::update("account_closure_requests",$id,["status"=>"confirmed","confirmed_by"=>$u["id"],"confirmed_at"=>now_sql(),
    "retention_note"=>"Confirmed by platform admin. Delete tenant personal data per retention policy; keep invoices/financial records as legally required."]);
  Model::update("organisations",$req["organisation_id"],["closure_status"=>"confirmed","status"=>"closed"]);
  $sub=SaasService::subscriptionForOrg($req["organisation_id"]);
  if($sub) SaasService::setStatus($sub,"cancelled",["cancelled_at"=>now_sql()]);
  SaasService::logEvent($req["organisation_id"],$sub["id"]??null,"account.closure_confirmed","admin",null,null);
  flash("success","Closure confirmed and subscription cancelled. Now delete/anonymise tenant personal data per your retention policy (see Operator Guide) — this step is manual on purpose.");
  redirect("platform"); }
}
