<?php
namespace App\Middleware;
use App\Services\AuthService; use App\Services\SaasService;
class AuthMiddleware{
 public static function currentPath(){
  $path=trim(parse_url($_SERVER["REQUEST_URI"]??"/",PHP_URL_PATH),"/");
  $scriptDir=trim(str_replace("\\","/",dirname($_SERVER["SCRIPT_NAME"]??"")),"/");
  if($scriptDir!==""&&str_starts_with($path,$scriptDir)) $path=trim(substr($path,strlen($scriptDir)),"/");
  if(str_starts_with($path,"public/")) $path=substr($path,7);
  return $path;
 }
 public static function requireLogin($allowPasswordChange=false){
  if(!is_file(base_path("storage/installed.lock")) && !str_contains($_SERVER["REQUEST_URI"]??"","/install")) redirect("install");
  $u=AuthService::user(); if(!$u) redirect("login");
  if(!empty($u["must_change_password"])&&!$allowPasswordChange) redirect("change-password");
  self::enforceSubscription($u);
  return $u;
 }
 // Server-side subscription enforcement on every tenant request.
 public static function enforceSubscription($u){
  if(AuthService::isSuper($u)||SaasService::isPlatformOrg($u["organisation_id"])) return;
  $sub=SaasService::subscriptionForOrg($u["organisation_id"],true);
  if(!$sub||!SaasService::isBlocked($sub)) return;
  $path=self::currentPath();
  $ownerAllowed=["billing","billing/plan","billing/checkout","billing/portal","billing/cancel","billing/reactivate","billing/export","billing/closure-request","suspended","logout","change-password"];
  if(SaasService::isOwner($u)&&in_array($path,$ownerAllowed,true)) return;
  if($path==="suspended"||$path==="logout") return;
  if(SaasService::isOwner($u)) redirect("billing");
  redirect("suspended");
 }
 public static function requirePermission($perm){ $u=self::requireLogin();
  // Platform super admin is metadata-only: no browsing tenant private data,
  // no impersonation. Branding/settings of the platform itself is allowed.
  if(AuthService::isSuper($u)&&!str_starts_with($perm,"settings."))
    abort(403,"Platform admin is metadata-only (tenants, plans, billing). Tenant employee data is private to each business — use Platform Admin instead.");
  if(!AuthService::can($perm)) abort(403,"You do not have permission: ".$perm);
  return $u; }
}
