<?php
// Custom MVC bootstrap — no Composer required.
$root=dirname(__DIR__);
$envFile=$root."/.env";
if(is_file($envFile)){ foreach(file($envFile,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){ $line=trim($line); if($line===""||str_starts_with($line,"#")||!str_contains($line,"=")) continue; [$k,$v]=explode("=",$line,2); $k=trim($k); $v=trim($v); if(strlen($v)>=2&&(($v[0]==="\""&&str_ends_with($v,"\""))||($v[0]==="'"&&str_ends_with($v,"'")))) $v=substr($v,1,-1); $_ENV[$k]=$v; putenv($k."=".$v); } }
$debug=in_array(strtolower((string)($_ENV["APP_DEBUG"]??"0")),["1","true","yes"],true);
error_reporting(E_ALL); ini_set("display_errors",$debug?"1":"0"); ini_set("display_startup_errors",$debug?"1":"0"); ini_set("log_errors","1"); if(is_dir($root."/storage/logs")) ini_set("error_log",$root."/storage/logs/php-errors.log");
require $root."/app/Helpers/functions.php";
spl_autoload_register(function($class){ if(str_starts_with($class,"App\\")){ $p=base_path("app/".str_replace("\\","/",substr($class,4)).".php"); if(is_file($p)) require $p; } });
date_default_timezone_set(envv("APP_TIMEZONE","Europe/London"));
if(session_status()===PHP_SESSION_NONE){ session_set_cookie_params(["httponly"=>true,"samesite"=>"Lax","secure"=>(!empty($_SERVER["HTTPS"])&&$_SERVER["HTTPS"]!=="off")]); session_start(); }
if(!empty($_SESSION["_last"]) && time()-$_SESSION["_last"]> (int)envv("SESSION_LIFETIME",28800) && !empty($_SESSION["user_id"])){ session_unset(); }
$_SESSION["_last"]=time();
