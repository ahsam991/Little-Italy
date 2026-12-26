<?php
function e($v){ return htmlspecialchars((string)($v??""),ENT_QUOTES,"UTF-8"); }
function envv($k,$d=null){ $v=$_ENV[$k]??getenv($k); return ($v===false||$v===null||$v==="")?$d:$v; }
function base_path($p=""){ return dirname(__DIR__,2).($p?"/".$p:""); }
function app_url($p=""){ $b=rtrim((string)envv("APP_URL",""),"/"); if($b===""){ $s=(!empty($_SERVER["HTTPS"])&&$_SERVER["HTTPS"]!=="off")?"https":"http"; $b=$s."://".($_SERVER["HTTP_HOST"]??"localhost"); } return $b."/".ltrim($p,"/"); }
function redirect($p){ header("Location: ".(str_starts_with($p,"http")?$p:app_url($p))); exit; }
function flash($type,$msg){ $_SESSION["_flash"][]=["type"=>$type,"msg"=>$msg]; }
function flashes(){ $f=$_SESSION["_flash"]??[]; unset($_SESSION["_flash"]); return $f; }
function csrf_token(){ if(empty($_SESSION["_csrf"])) $_SESSION["_csrf"]=bin2hex(random_bytes(32)); return $_SESSION["_csrf"]; }
function csrf_field(){ return "<input type=\"hidden\" name=\"_csrf\" value=\"".e(csrf_token())."\">"; }
function csrf_check(){ if(($_SERVER["REQUEST_METHOD"]??"GET")==="POST"){ $t=$_POST["_csrf"]??""; if(!is_string($t)||empty($_SESSION["_csrf"])||!hash_equals($_SESSION["_csrf"],$t)){ http_response_code(419); exit("CSRF token mismatch. Please go back and try again."); } } }
function old($k,$d=""){ return $_SESSION["_old"][$k]??$d; }
function money($v){ return "£".number_format((float)$v,2); }
function minutes_label($m){ $m=(int)$m; return intdiv($m,60)."h ".str_pad((string)($m%60),2,"0",STR_PAD_LEFT)."m"; }
function labelize($s){ $s=(string)$s; $map=["full_time"=>"Full-time","part_time"=>"Part-time","organisation-owner"=>"Organisation Owner","platform-super-admin"=>"Platform Super Admin","organisation-admin"=>"Organisation Admin","company-admin"=>"Company Admin","hr-manager"=>"HR Manager","operations-manager"=>"Operations Manager","branch-manager"=>"Branch Manager","department-manager"=>"Department Manager","payroll-manager"=>"Payroll Manager","finance-manager"=>"Finance Manager","bank_transfer"=>"Bank transfer","in_progress"=>"In progress","active_employee"=>"Active employee"]; if(isset($map[$s])) return $map[$s]; return ucwords(str_replace(["_","-"]," ",$s)); }
function field_label($k){ $map=["company_id"=>"Company","branch_id"=>"Branch","department_id"=>"Department","position_id"=>"Job position","employee_id"=>"Employee","organisation_id"=>"Organisation","manager_id"=>"Manager","reporting_manager_id"=>"Reporting manager","user_id"=>"Login account","latitude"=>"Latitude","longitude"=>"Longitude","geofence_radius_m"=>"Geofence radius (metres)","geofence_enabled"=>"Geofence clock in/out","gps_latitude"=>"Clock-in latitude","gps_longitude"=>"Clock-in longitude","gps_accuracy_m"=>"Clock-in GPS accuracy (m)","clock_in_distance_m"=>"Clock-in distance from branch (m)","clock_out_distance_m"=>"Clock-out distance from branch (m)","clock_out_latitude"=>"Clock-out latitude","clock_out_longitude"=>"Clock-out longitude","clock_out_accuracy_m"=>"Clock-out GPS accuracy (m)","is_late"=>"Late","is_paid"=>"Paid break","is_read"=>"Read","approved_via"=>"Approved via","requested_minutes"=>"Requested break (minutes)","break_minutes"=>"Break (minutes)","worked_minutes"=>"Worked","overtime_minutes"=>"Overtime","scheduled_minutes"=>"Scheduled","employee_code"=>"Employee ID","payslip_number"=>"Payslip number","date_of_birth"=>"Date of birth","joining_date"=>"Joining date","leaving_date"=>"Leaving date","employment_status"=>"Employment status","employee_type"=>"Employee type","employment_type"=>"Employment type","work_date"=>"Date","clock_in_at"=>"Clock in","clock_out_at"=>"Clock out","break_start_at"=>"Break start","break_end_at"=>"Break end","requested_at"=>"Requested at","reviewed_at"=>"Reviewed at","created_at"=>"Created","updated_at"=>"Last updated"]; if(isset($map[$k])) return $map[$k]; if(str_ends_with($k,"_id")) $k=substr($k,0,-3); return labelize($k); }
function value_label($k,$v){ if($v===null||$v==="") return "—"; if(str_starts_with($k,"is_")||str_ends_with($k,"_enabled")) return $v?"Yes":"No"; if(is_string($v)&&preg_match("/^[a-z][a-z0-9_-]*$/",$v)) return labelize($v); return $v; }
function haversine_m($lat1,$lng1,$lat2,$lng2){ $r=6371000; $dLat=deg2rad($lat2-$lat1); $dLng=deg2rad($lng2-$lng1); $a=sin($dLat/2)**2+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)**2; return (int)round(2*$r*asin(min(1,sqrt($a)))); }
function now_sql(){ return date("Y-m-d H:i:s"); }
// Settings are per tenant: platform values are the default, the signed-in user's organisation overrides them.
function setting($k,$d=null){ static $cache=[]; $u=null; try{ $u=\App\Services\AuthService::user(); }catch(Throwable $ex){}
 $org=(int)($u["organisation_id"]??0);
 if(!isset($cache[$org])){ $cache[$org]=[]; try{ $st=\App\Models\Database::pdo()->prepare("SELECT s.setting_key,s.setting_value FROM system_settings s LEFT JOIN organisations o ON o.id=s.organisation_id WHERE s.deleted_at IS NULL AND (o.is_platform=1 OR s.organisation_id=?) ORDER BY CASE WHEN s.organisation_id=? THEN 1 ELSE 0 END,s.id"); $st->execute([$org,$org]); foreach($st->fetchAll() as $r) $cache[$org][$r["setting_key"]]=$r["setting_value"]; }catch(Throwable $ex){} }
 return $cache[$org][$k]??$d; }
// Spreadsheet apps execute cells starting with = + - @, so neutralise them.
function csv_safe($v){ return is_string($v)&&$v!==""&&!is_numeric($v)&&strpbrk($v[0],"=+-@\t\r")!==false?"'".$v:$v; }
function csv_row($fh,$row){ fputcsv($fh,array_map("csv_safe",$row)); }
function singular($label){ $s=(string)$label; $odd=["Shifts & Rota"=>"Shift","Assets & Equipment"=>"Asset"]; if(isset($odd[$s])) return $odd[$s]; if(preg_match("/(ches|shes|sses|xes)$/",$s)) return substr($s,0,-2); if(str_ends_with($s,"ies")) return substr($s,0,-3)."y"; return str_ends_with($s,"s")&&!str_ends_with($s,"ss")?substr($s,0,-1):$s; }
// Longest a shift can stay open; lets overnight shifts clock out after midnight.
function open_shift_cutoff(){ return date("Y-m-d H:i:s",time()-16*3600); }
function current_attendance($employeeId){
 return \App\Models\Model::one("SELECT * FROM attendance_records WHERE employee_id=? AND deleted_at IS NULL AND clock_in_at IS NOT NULL AND clock_out_at IS NULL AND clock_in_at>=? ORDER BY clock_in_at DESC",[$employeeId,open_shift_cutoff()])
  ?: \App\Models\Model::one("SELECT * FROM attendance_records WHERE employee_id=? AND work_date=? AND deleted_at IS NULL ORDER BY id DESC",[$employeeId,date("Y-m-d")]); }
function shift_minutes($start,$end){ $m=(int)((strtotime($end)-strtotime($start))/60); return $m<0?$m+1440:$m; }
// Inline SVG from resources/icons (Lucide, ISC licence).
function icon($name,$cls=""){ static $c=[]; if(!isset($c[$name])){ $f=base_path("resources/icons/".basename($name).".svg"); $c[$name]=is_file($f)?trim(preg_replace_callback('/<svg\b[^>]*>/s',fn($m)=>preg_replace('/\s(class|width|height)="[^"]*"/','',$m[0]),preg_replace('/<!--.*?-->/s','',file_get_contents($f)))):""; }
 return str_replace("<svg",'<svg class="ic '.$cls.'" aria-hidden="true"',$c[$name]); }
function app_name(){ return setting("app_name",envv("APP_NAME","Staff & Workforce Management")); }
function primary_color(){ $c=setting("primary_color",envv("APP_COLOR","#146c52")); if(strtolower((string)$c)==="#1d4ed8") $c="#146c52"; return preg_match("/^#[0-9a-fA-F]{6}$/",(string)$c)?$c:"#146c52"; }
function abort($code,$msg=""){ http_response_code($code); $title=$code===403?"Access denied":($code===404?"Not found":"Error"); echo "<!doctype html><html><head><meta charset=utf-8><meta name=viewport content=\"width=device-width,initial-scale=1\"><title>".e($title)."</title><link rel=stylesheet href=\"".e(app_url("static/css/app.css"))."\"></head><body><main class=auth-wrap><div class=card><h1>".e($code." ".$title)."</h1><p>".e($msg?:$title)."</p><p><a class=btn href=\"".e(app_url("dashboard"))."\">Go to dashboard</a></p></div></main></body></html>"; exit; }
