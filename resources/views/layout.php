<?php $viewFile=base_path("resources/views/".$view.".php"); $roles=$user?\App\Services\AuthService::roles($user["id"]):[]; $unread=0; if($user){ try{ $unread=(int)\App\Models\Model::scalar("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0 AND deleted_at IS NULL",[$user["id"]]); }catch(Throwable $e){} }
$groups=[]; $empOnly=\App\Services\AuthService::isEmployeeOnly($user); $allowed=\App\Services\AuthService::employeeAllowedSlugs(); foreach($modules as $slug=>$m){ if(\App\Services\AuthService::isSuper($user)) continue; if($empOnly&&!in_array($slug,$allowed,true)) continue; if(\App\Services\AuthService::can($m["permission"].".view")) $groups[$m["group"]][$slug]=$m; }
$current=trim(parse_url($_SERVER["REQUEST_URI"]??"",PHP_URL_PATH),"/"); ?>
<?php $isAt=function($p)use($current){ return (bool)preg_match('~(^|/)'.preg_quote($p,'~').'(/|$)~',$current); };
$link=function($path,$label,$ic="",$extra="")use($isAt){ $on=$isAt($path); echo '<a href="'.e(app_url($path)).'"'.($on?' class="active" aria-current="page"':'').'>'.($ic?icon($ic):'').'<span>'.e($label).'</span>'.$extra.'</a>'; }; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=e($title??app_name())?> · <?=e(app_name())?></title><link rel="stylesheet" href="<?=e(app_url("static/css/app.css"))?>">
<style>:root{--brand:<?=e(primary_color())?>}</style><meta name="theme-color" content="<?=e(primary_color())?>"></head><body class="app">
<div class="shell">
<aside class="sidebar" id="sidebar"><button class="sidebar-close" id="menuClose" aria-label="Close menu"><?=icon("x")?></button>
 <div class="brand"><div class="brand-mark"><?=e(mb_substr(setting("logo_text",app_name()),0,1))?></div><div><strong><?=e(app_name())?></strong><small>Staff &amp; Workforce</small></div></div>
 <nav aria-label="Main">
  <?php $link("dashboard","Dashboard","house"); $link("notifications","Notifications","bell",$unread?'<b class="pill">'.(int)$unread.'</b>':''); ?>
  <?php if(\App\Services\AuthService::isSuper($user)){ $link("platform","Platform admin","wrench"); $link("platform/plans","Plans and pricing","banknote"); $link("platform/events","Billing events","receipt"); } ?>
  <?php if(\App\Services\SaasService::isOwner($user)){ $link("billing","Billing and plan","credit-card"); $link("onboarding","Getting started","rocket"); } ?>
  <?php if(!$empOnly&&!\App\Services\AuthService::isSuper($user)&&\App\Services\AuthService::can("reports.view")) $link("reports","Reports","chart-column"); ?>
  <?php if(!$empOnly&&!\App\Services\AuthService::isSuper($user)&&\App\Services\AuthService::can("payroll.create")) $link("payroll/generate","Generate payroll","wallet"); ?>
  <?php foreach($groups as $g=>$items): $open=(bool)array_filter(array_keys($items),$isAt)||$empOnly; ?><details class="nav-group" <?=$open?"open":""?>><summary><?=e(strlen($g)<3?strtoupper($g):ucfirst(strtolower($g)))?><?=icon("chevron-right")?></summary><div>
   <?php foreach($items as $slug=>$m) $link($slug,$m["label"]); ?></div></details>
  <?php endforeach;?>
  <?php if(\App\Services\AuthService::can("settings.view")) $link("settings-page","Branding and settings","settings"); ?>
 </nav>
</aside>
<div class="scrim" id="scrim" hidden></div>
<div class="main">
 <header class="topbar"><button class="icon-btn" id="menuBtn" aria-label="Open menu"><?=icon("menu")?></button>
  <div class="top-title"><?=e($title??"Dashboard")?></div>
  <div class="userbox"><span><?=e($user["name"]??"")?><small><?=e(implode(", ",array_map("labelize",$roles)))?></small></span>
  <form method="post" action="<?=e(app_url("logout"))?>"><?=csrf_field()?><button class="btn btn-ghost" type="submit" aria-label="Log out"><?=icon("log-out")?><span>Log out</span></button></form></div>
 </header>
 <main class="content">
  <?php $subBanner=\App\Services\SaasService::bannerFor($user); if($subBanner):?><div class="alert alert-<?=e($subBanner["type"])?>" role="status"><?=e($subBanner["msg"])?> <?php if(\App\Services\SaasService::isOwner($user)):?><a href="<?=e(app_url("billing"))?>"><strong>Open Billing</strong></a><?php endif;?></div><?php endif;?>
  <?php if($user&&empty($user["email_verified_at"])&&!\App\Services\AuthService::isSuper($user)):?><div class="alert" role="status">Please verify your email (<?=e($user["email"])?>) — check your inbox, or <a href="<?=e(app_url("onboarding"))?>">resend from Getting Started</a>.</div><?php endif;?>
  <?php foreach(flashes() as $fl):?><div class="alert alert-<?=e($fl["type"])?>" role="status"><?=e($fl["msg"])?></div><?php endforeach;?>
  <?= $content ?? "" ?>
  <footer class="foot"><?=e(app_name())?> v<?=e(trim(file_get_contents(base_path("VERSION"))))?> · Payroll records only — not a statutory HMRC PAYE/NI engine.</footer>
 </main>
</div></div>
<?php $all=[]; foreach($groups as $items) $all+=$items; if($all):?><nav class="tabbar" aria-label="Quick"><?php $link("dashboard","Home","house"); $n=0; foreach(["shifts"=>["Rota","calendar-days"],"leave-requests"=>["Leave","palmtree"],"payslips"=>["Pay","wallet"],"employees"=>["Team","users"]] as $sl=>$t){ if(isset($all[$sl])&&$n<3){ $link($sl,$t[0],$t[1]); $n++; } } ?><button type="button" data-menu><?=icon("layout-grid")?><span>More</span></button></nav><?php endif;?>
<script src="<?=e(app_url("static/js/app.js"))?>"></script></body></html>
