<?php
namespace App\Controllers;
use App\Models\Model; use App\Models\Database; use App\Services\AuthService; use App\Services\SaasService; use App\Services\InstallerService; use App\Middleware\AuthMiddleware;
class PublicController extends BaseController{
 protected function installed(){ return is_file(base_path("storage/installed.lock")); }
 public function home(){ if(!$this->installed()) redirect("install");
  $this->plain("public/home",["plans"=>SaasService::plans(),"user"=>AuthService::user()]); }
 public function pricing(){ if(!$this->installed()) redirect("install");
  $this->plain("public/pricing",["plans"=>SaasService::plans(),"user"=>AuthService::user()]); }
 public function faq(){ $this->plain("public/faq",["user"=>AuthService::user()]); }
 public function terms(){ $this->plain("public/terms",["user"=>AuthService::user()]); }
 public function privacy(){ $this->plain("public/privacy",["user"=>AuthService::user()]); }
 protected function captcha(){ $a=random_int(2,9);$b=random_int(2,9); $_SESSION["_captcha"]=[$a,$b]; return [$a,$b]; }
 public function signupForm(){ if(!$this->installed()) redirect("install"); if(AuthService::user()) redirect("dashboard");
  [$a,$b]=$this->captcha();
  $this->plain("public/signup",["plans"=>SaasService::plans(),"error"=>null,"a"=>$a,"b"=>$b,"selected"=>$_GET["plan"]??"growth"]); }
 public function signup(){ if(!$this->installed()) redirect("install"); csrf_check();
  $business=trim($_POST["business_name"]??""); $owner=trim($_POST["owner_name"]??"");
  $email=strtolower(trim($_POST["email"]??"")); $pass=$_POST["password"]??"";
  $planSlug=$_POST["plan"]??"growth"; $interval=($_POST["interval"]??"monthly")==="annual"?"annual":"monthly";
  $branchName=trim($_POST["branch_name"]??"")?:"Head Office"; $branchAddress=trim($_POST["branch_address"]??"");
  $ip=$_SERVER["REMOTE_ADDR"]??"";
  $fail=function($msg) use($email,$ip){ try{ Model::insert("signup_attempts",["email"=>$email,"ip_address"=>$ip,"success"=>0,"attempted_at"=>now_sql()]); }catch(\Throwable $e){}
    [$a,$b]=$this->captcha(); $this->plain("public/signup",["plans"=>SaasService::plans(),"error"=>$msg,"a"=>$a,"b"=>$b,"selected"=>$_POST["plan"]??"growth"]); };
  if(!empty($_POST["website"])) { $fail("Signup could not be completed. Please try again."); return; } // honeypot
  $cap=$_SESSION["_captcha"]??null; unset($_SESSION["_captcha"]);
  if(!$cap||(int)($_POST["captcha"]??-1)!==$cap[0]+$cap[1]){ $fail("Please answer the security question correctly."); return; }
  try{ $recent=(int)Model::scalar("SELECT COUNT(*) FROM signup_attempts WHERE (ip_address=? OR email=?) AND attempted_at>?",[$ip,$email,date("Y-m-d H:i:s",time()-3600)]); }catch(\Throwable $e){ $recent=0; }
  if($recent>=5){ $fail("Too many signup attempts. Please wait an hour and try again."); return; }
  if(!$business||!$owner||!filter_var($email,FILTER_VALIDATE_EMAIL)){ $fail("Please enter your business name, your name and a valid email."); return; }
  if(strlen($pass)<10){ $fail("Password must be at least 10 characters."); return; }
  if(empty($_POST["terms"])){ $fail("Please accept the Terms and Privacy Policy to continue."); return; }
  $plan=SaasService::planBySlug($planSlug); if(!$plan){ $fail("Please choose a plan."); return; }
  if(Model::one("SELECT id FROM users WHERE email=? AND deleted_at IS NULL",[$email])){ $fail("An account with this email already exists. Please log in instead."); return; }
  $pdo=Database::pdo(); $pdo->beginTransaction();
  try{
   $slug=trim(preg_replace("/[^a-z0-9]+/","-",strtolower($business)),"-")?: "business";
   $base=$slug; $i=2; while(Model::one("SELECT id FROM organisations WHERE slug=? AND deleted_at IS NULL",[$slug])) $slug=$base."-".$i++;
   $orgId=Model::insert("organisations",["name"=>$business,"slug"=>$slug,"email"=>$email,"logo_text"=>$business,"primary_color"=>envv("APP_COLOR","#146c52"),"subscription_status"=>"trialing","status"=>"active"]);
   $roleIds=InstallerService::seedRolesPermissions($orgId);
   $companyId=Model::insert("companies",["organisation_id"=>$orgId,"name"=>$business,"email"=>$email,"status"=>"active"]);
   $branchId=Model::insert("branches",["organisation_id"=>$orgId,"company_id"=>$companyId,"name"=>$branchName,"code"=>"MAIN","address"=>$branchAddress?:null,"geofence_radius_m"=>120,"geofence_enabled"=>0,"status"=>"active"]);
   foreach(["Human Resources","Administration","Finance","Operations","Hospitality"] as $d)
     Model::insert("departments",["organisation_id"=>$orgId,"company_id"=>$companyId,"branch_id"=>$branchId,"name"=>$d,"status"=>"active"]);
   foreach([["Annual Leave","AL",1,28],["Sick Leave","SL",1,10],["Emergency Leave","EL",0,3],["Unpaid Leave","UL",0,0]] as $lt)
     Model::insert("leave_types",["organisation_id"=>$orgId,"company_id"=>$companyId,"name"=>$lt[0],"code"=>$lt[1],"is_paid"=>$lt[2],"default_days"=>$lt[3],"status"=>"active"]);
   $userId=Model::insert("users",["organisation_id"=>$orgId,"name"=>$owner,"email"=>$email,"password_hash"=>password_hash($pass,PASSWORD_DEFAULT),"status"=>"active","must_change_password"=>0]);
   Model::insert("user_roles",["organisation_id"=>$orgId,"user_id"=>$userId,"role_id"=>$roleIds["organisation-owner"]]);
   $trialEnd=date("Y-m-d H:i:s",time()+SaasService::trialDays()*86400);
   $subId=Model::insert("subscriptions",["organisation_id"=>$orgId,"plan_id"=>$plan["id"],"status"=>"trialing","billing_interval"=>$interval,"trial_ends_at"=>$trialEnd,"current_period_start"=>now_sql(),"current_period_end"=>$trialEnd]);
   Model::insert("signup_attempts",["organisation_id"=>$orgId,"email"=>$email,"ip_address"=>$ip,"success"=>1,"attempted_at"=>now_sql()]);
   $token=bin2hex(random_bytes(32));
   Model::insert("email_verifications",["organisation_id"=>$orgId,"user_id"=>$userId,"email"=>$email,"token_hash"=>hash("sha256",$token),"expires_at"=>date("Y-m-d H:i:s",time()+86400*3)]);
   $pdo->commit();
  }catch(\Throwable $e){ $pdo->rollBack(); $fail("Signup failed. Please try again."); return; }
  SaasService::logEvent($orgId,$subId,"subscription.trial_started","system",null,json_encode(["plan"=>$planSlug,"trial_days"=>SaasService::trialDays()]));
  $link=app_url("verify-email?token=".$token."&email=".urlencode($email));
  SaasService::sendMailOrLog($email,"Verify your email — ".app_name(),"Welcome to ".app_name().", ".$owner.".\n\nYour ".SaasService::trialDays()."-day free trial for ".$business." has started (no card needed).\nVerify your email: ".$link."\n\nLog in: ".app_url("login")."\n","email-verification.log");
  session_regenerate_id(true); $_SESSION["user_id"]=$userId; $_SESSION["_csrf"]=bin2hex(random_bytes(32));
  flash("success","Welcome! Your ".SaasService::trialDays()."-day free trial has started — no card needed. We sent a verification email to ".$email.".");
  redirect("onboarding");
 }
 public function verifyEmail(){
  $email=strtolower(trim($_GET["email"]??"")); $token=$_GET["token"]??"";
  $r=Model::one("SELECT * FROM email_verifications WHERE email=? AND token_hash=? AND verified_at IS NULL AND expires_at>? ORDER BY id DESC",[$email,hash("sha256",$token),now_sql()]);
  if(!$r){ $this->plain("public/message",["title"=>"Link invalid or expired","body"=>"This verification link is invalid or has expired. Log in and use the resend option on your dashboard, or contact support."]); return; }
  Model::update("email_verifications",$r["id"],["verified_at"=>now_sql()]);
  Model::update("users",$r["user_id"],["email_verified_at"=>now_sql()]);
  $this->plain("public/message",["title"=>"Email verified ✓","body"=>"Thank you — your email address is verified. You can now log in and set up your team."]);
 }
 public function resendVerification(){ $u=AuthMiddleware::requireLogin(); csrf_check();
  if(!empty($u["email_verified_at"])){ flash("success","Your email is already verified."); redirect("dashboard"); }
  $token=bin2hex(random_bytes(32));
  Model::insert("email_verifications",["organisation_id"=>$u["organisation_id"],"user_id"=>$u["id"],"email"=>$u["email"],"token_hash"=>hash("sha256",$token),"expires_at"=>date("Y-m-d H:i:s",time()+86400*3)]);
  SaasService::sendMailOrLog($u["email"],"Verify your email — ".app_name(),"Verify your email: ".app_url("verify-email?token=".$token."&email=".urlencode($u["email"]))."\n","email-verification.log");
  flash("success","Verification email sent to ".$u["email"]."."); redirect("onboarding");
 }
 public function onboarding(){ $u=AuthMiddleware::requireLogin();
  $orgId=$u["organisation_id"];
  $branch=Model::one("SELECT * FROM branches WHERE organisation_id=? AND deleted_at IS NULL ORDER BY id LIMIT 1",[$orgId]);
  $steps=[
   ["done"=>!empty($u["email_verified_at"]),"label"=>"Verify your email","hint"=>$u["email"],"link"=>null],
   ["done"=>$branch&&!empty($branch["geofence_enabled"])&&$branch["latitude"]!==null,"label"=>"Set branch location for geofenced clock in/out","hint"=>"Branches → edit branch → address, latitude, longitude, radius","link"=>$branch?"branches/".$branch["id"]."/edit":"branches"],
   ["done"=>(int)Model::scalar("SELECT COUNT(*) FROM employees WHERE organisation_id=? AND deleted_at IS NULL",[$orgId])>0,"label"=>"Add your first employee","hint"=>"Employees → Add","link"=>"employees/create"],
   ["done"=>$branch&&!empty($branch["break_code_hash"]),"label"=>"Set a manager break code","hint"=>"So breaks can start with a code, or by manager approval","link"=>$branch?"branches/".$branch["id"]:"branches"],
   ["done"=>(int)Model::scalar("SELECT COUNT(*) FROM users WHERE organisation_id=? AND deleted_at IS NULL",[$orgId])>1,"label"=>"Invite staff logins","hint"=>"Users → Add, give each person a role","link"=>"users/create"],
   ["done"=>false,"label"=>"Check your plan and trial end date","hint"=>"Billing page shows usage, limits and payment options","link"=>"billing"],
  ];
  $sub=SaasService::subscriptionForOrg($orgId,true); $plan=$sub?SaasService::plan($sub["plan_id"]):null;
  $this->view("public/onboarding",["steps"=>$steps,"sub"=>$sub,"plan"=>$plan,"title"=>"Getting started"]);
 }
}
