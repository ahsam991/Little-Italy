<?php
namespace App\Controllers;
use App\Models\Model; use App\Services\AuthService; use App\Services\SaasService; use App\Middleware\AuthMiddleware;
class CrudController extends BaseController{
 protected function module($slug){ $m=require base_path("config/modules.php"); if(!isset($m[$slug])) abort(404,"Module not found"); return $m[$slug]; }
 public static function fkOptions($table,$field=""){ [$scope,$sp]=AuthService::scopeSql($table); if($field==="recipient_id"){ $scope="organisation_id=? AND status='active'"; $sp=[AuthService::user()["organisation_id"]]; } try{ $rows=Model::query("SELECT * FROM `$table` WHERE deleted_at IS NULL AND ($scope) ORDER BY id DESC LIMIT 500",$sp); }catch(\Throwable $e){ $rows=[]; }
  $out=[]; foreach($rows as $r){ $label=$r["name"]??$r["title"]??(isset($r["first_name"])?trim($r["first_name"]." ".($r["last_name"]??"")):null)??$r["email"]??$r["employee_code"]??$r["payslip_number"]??("#".$r["id"]); if($table==="shifts") $label=($r["shift_date"]??"")." ".($r["title"]??"")." ".($r["start_time"]??""); if($table==="payroll_periods") $label=($r["name"]??"")." (".($r["start_date"]??"")." to ".($r["end_date"]??"").")"; $out[$r["id"]]=$label." (#".$r["id"].")"; } return $out; }
 public static function fkLabel($table,$id){ if(!$id) return ""; $r=Model::find($table,(int)$id); if(!$r) return "#".$id; return $r["name"]??$r["title"]??(isset($r["first_name"])?trim($r["first_name"]." ".($r["last_name"]??"")):null)??$r["email"]??("#".$r["id"]); }
 protected function readOnly($slug){ return in_array($slug,["audit-log"],true); }
 protected function guardWrite($slug,$verb){ if($this->readOnly($slug)) abort(403,"Read only"); if(!AuthService::mayWrite($slug,$verb)) abort(403,"Your role cannot ".$verb." this record."); }
 protected function guardSlug($slug){ if(AuthService::isEmployeeOnly()&&!in_array($slug,AuthService::employeeAllowedSlugs(),true)) abort(403,"This section is for managers/admins. Your own records are on your dashboard."); }
 public function index($slug){ $mod=$this->module($slug); $this->guardSlug($slug); AuthMiddleware::requirePermission($mod["permission"].".view");
  $table=$mod["table"]; [$scope,$params]=AuthService::scopeSql($table); $where=["deleted_at IS NULL","($scope)"];
  $q=trim($_GET["q"]??"");
  if($q!==""){ $cols=Model::tableColumns($table); $likes=[]; foreach($cols as $c){ if(preg_match("/name|title|email|phone|code|status|subject|category|slug|employee_code/",$c)){ $likes[]="`$c` LIKE ?"; $params[]="%".$q."%"; } } if($likes) $where[]="(".implode(" OR ",$likes).")"; }
  foreach($mod["fields"] as $f){ if($f["type"]==="fk"&&!empty($_GET[$f["name"]])){ $where[]="`".$f["name"]."`=?"; $params[]=(int)$_GET[$f["name"]]; } if($f["name"]==="status"&&!empty($_GET["status"])){ $where[]="status=?"; $params[]=$_GET["status"]; } }
  if(!empty($_GET["from"])&&in_array("created_at",Model::tableColumns($table),true)){ $where[]="created_at>=?"; $params[]=$_GET["from"]." 00:00:00"; }
  if(!empty($_GET["to"])){ $where[]="created_at<=?"; $params[]=$_GET["to"]." 23:59:59"; }
  $page=max(1,(int)($_GET["page"]??1)); $per=20; $offset=($page-1)*$per;
  $total=(int)Model::scalar("SELECT COUNT(*) FROM `$table` WHERE ".implode(" AND ",$where),$params);
  $rows=Model::query("SELECT * FROM `$table` WHERE ".implode(" AND ",$where)." ORDER BY id DESC LIMIT $per OFFSET $offset",$params);
  if(($_GET["export"]??"")==="csv"){ if(!AuthService::can($mod["permission"].".export")&&!AuthService::can($mod["permission"].".view")) abort(403,"No export permission");
    header("Content-Type: text/csv"); header("Content-Disposition: attachment; filename=".$slug.".csv"); $out=fopen("php://output","w"); $all=Model::query("SELECT * FROM `$table` WHERE ".implode(" AND ",$where)." ORDER BY id DESC LIMIT 5000",$params); $hide=array_flip(["password_hash","break_code_hash","token_hash","session_token_hash"]); if($all){ fputcsv($out,array_keys(array_diff_key($all[0],$hide))); foreach($all as $r) csv_row($out,array_diff_key($r,$hide)); } fclose($out); exit; }
  $expiring=[]; if($slug==="documents"){ [$s2,$p2]=AuthService::scopeSql($table); $expiring=Model::query("SELECT * FROM employee_documents WHERE deleted_at IS NULL AND expiry_date IS NOT NULL AND expiry_date<=? AND ($s2) ORDER BY expiry_date LIMIT 20",array_merge([date("Y-m-d",time()+2592000)],$p2)); }
  $this->view("crud/list",["slug"=>$slug,"mod"=>$mod,"rows"=>$rows,"total"=>$total,"page"=>$page,"per"=>$per,"q"=>$q,"expiring"=>$expiring]);
 }
 public function create($slug){ $mod=$this->module($slug); $this->guardSlug($slug); $this->guardWrite($slug,"create"); AuthMiddleware::requirePermission($mod["permission"].".create"); $this->view("crud/form",["slug"=>$slug,"mod"=>$mod,"row"=>null]); }
 public function show($slug,$id){ $mod=$this->module($slug); $this->guardSlug($slug); AuthMiddleware::requirePermission($mod["permission"].".view"); $row=Model::find($mod["table"],(int)$id); if(!$row) abort(404,"Record not found"); if(!AuthService::canAccessRecord($row,$mod["table"])) abort(403,"You cannot access this record (different company/branch or not yours).");
  $extra=[]; if($slug==="employees"){ $extra["documents"]=Model::query("SELECT * FROM employee_documents WHERE employee_id=? AND deleted_at IS NULL ORDER BY id DESC LIMIT 20",[$id]); $extra["attendance"]=Model::query("SELECT * FROM attendance_records WHERE employee_id=? AND deleted_at IS NULL ORDER BY work_date DESC LIMIT 20",[$id]); $extra["leave"]=Model::query("SELECT * FROM leave_requests WHERE employee_id=? AND deleted_at IS NULL ORDER BY id DESC LIMIT 20",[$id]); }
  if($slug==="payroll-runs"){ $extra["items"]=Model::query("SELECT pi.*,e.first_name,e.last_name FROM payroll_items pi LEFT JOIN employees e ON e.id=pi.employee_id WHERE pi.run_id=? AND pi.deleted_at IS NULL ORDER BY pi.id",[$id]); }
  if($slug==="users"){ $extra["roles"]=Model::query("SELECT r.* FROM roles r JOIN user_roles ur ON ur.role_id=r.id WHERE ur.user_id=?",[$id]); $extra["companies"]=Model::query("SELECT c.* FROM companies c JOIN user_company_access a ON a.company_id=c.id WHERE a.user_id=? AND a.deleted_at IS NULL",[$id]); $extra["branches"]=Model::query("SELECT b.* FROM branches b JOIN user_branch_access a ON a.branch_id=b.id WHERE a.user_id=? AND a.deleted_at IS NULL",[$id]); $extra["allRoles"]=Model::query("SELECT * FROM roles WHERE deleted_at IS NULL ORDER BY id"); [$s,$p]=AuthService::scopeSql("companies"); $extra["allCompanies"]=Model::query("SELECT * FROM companies WHERE deleted_at IS NULL AND ($s) ORDER BY name",$p); [$s,$p]=AuthService::scopeSql("branches"); $extra["allBranches"]=Model::query("SELECT * FROM branches WHERE deleted_at IS NULL AND ($s) ORDER BY name",$p); }
  if($slug==="roles"){ $extra["permissions"]=Model::query("SELECT p.* FROM permissions p JOIN role_permissions rp ON rp.permission_id=p.id WHERE rp.role_id=? ORDER BY p.slug",[$id]); $extra["allPermissions"]=Model::query("SELECT * FROM permissions ORDER BY slug"); }
  $this->view("crud/show",["slug"=>$slug,"mod"=>$mod,"row"=>$row,"extra"=>$extra]);
 }
 public function edit($slug,$id){ $mod=$this->module($slug); $this->guardSlug($slug); $this->guardWrite($slug,"edit"); AuthMiddleware::requirePermission($mod["permission"].".edit"); $row=Model::find($mod["table"],(int)$id); if(!$row) abort(404,"Not found"); if(!AuthService::canAccessRecord($row,$mod["table"])) abort(403,"Access denied"); $this->view("crud/form",["slug"=>$slug,"mod"=>$mod,"row"=>$row]); }
 protected function collect($slug,$mod,$existing=null){
  $u=AuthService::user(); $data=[]; $errors=[];
  foreach($mod["fields"] as $f){ $n=$f["name"]; if($f["type"]==="file") continue; if($n==="password"){ if(!empty($_POST["password"])) $data["password_hash"]=password_hash($_POST["password"],PASSWORD_DEFAULT); elseif(!$existing) $errors[]="Password is required for a new user."; continue; }
   if($slug!=="messages"&&$slug!=="tasks"&&AuthService::isEmployeeOnly()&&in_array($n,["employee_id","company_id","branch_id","status","verification_status"],true)) continue;
   $v=$_POST[$n]??null; if($f["type"]==="checkbox") $v=!empty($_POST[$n])?1:0;
   if($f["required"]&&($v===null||$v==="")) $errors[]=field_label($n)." is required.";
   if($v==="" ) $v=null;
   if(in_array($f["type"],["number","money"],true)&&$v!==null) $v=is_numeric($v)?$v:null;
   if($f["type"]==="fk"&&$v!==null){ $v=(int)$v; $target=Model::find($f["options"],$v); if(!$target) $errors[]=field_label($n)." not found."; elseif(!AuthService::canAccessRecord($target,$f["options"])&&$f["options"]!=="organisations") $errors[]="You cannot select a ".field_label($n)." from another company/branch."; }
   if($f["type"]==="datetime"&&$v) $v=str_replace("T"," ",$v).(strlen($v)===16?":00":"");
   $data[$n]=$v;
  }
  // tenant scoping: never trust posted organisation_id
  $cols=Model::tableColumns($mod["table"]);
  if(in_array("organisation_id",$cols,true)){ $data["organisation_id"]=AuthService::isSuper($u)?($existing["organisation_id"]??($_POST["organisation_id"]??$u["organisation_id"])): $u["organisation_id"]; if($slug==="companies"&&AuthService::isSuper($u)&&!empty($_POST["organisation_id"])) $data["organisation_id"]=(int)$_POST["organisation_id"]; }
  if($slug==="messages"){ $data["sender_id"]=$u["id"]; $data["is_read"]=0; }
  if($slug==="tasks"&&empty($existing)) $data["created_by"]=$u["id"];
  if($slug==="announcements"&&empty($existing)){ $data["created_by"]=$u["id"]; if(($data["status"]??"")==="published"&&empty($data["published_at"])) $data["published_at"]=now_sql(); }
  if($slug==="employees"&&empty($data["employee_code"])){ $data["employee_code"]="EMP-".strtoupper(substr(bin2hex(random_bytes(3)),0,6)); }
  // Self-service employees can only file records about themselves; approval fields are not theirs to set.
  if(AuthService::isEmployeeOnly()&&$slug!=="messages"&&$slug!=="tasks"){
   $me=!empty($u["employee_id"])?Model::find("employees",(int)$u["employee_id"]):null;
   if(!$me) $errors[]="No employee profile is linked to your account.";
   else { $data["employee_id"]=(int)$me["id"]; $data["company_id"]=$me["company_id"]; if(in_array("branch_id",Model::tableColumns($mod["table"]),true)) $data["branch_id"]=$me["branch_id"]; }
   if($slug==="documents"){ $data["verification_status"]="pending"; }
  }
  if($slug==="documents"&&!AuthService::can("documents.verify")) $data["verification_status"]=$existing["verification_status"]??"pending";
  // Workflow status only changes through the Approve / Reject actions.
  $flow=["leave-requests"=>"pending","expenses"=>"pending","attendance-adjustments"=>"pending","shift-swaps"=>"pending","break-requests"=>"pending","payroll-runs"=>"draft","payroll-items"=>"draft","payslips"=>"issued"];
  if(isset($flow[$slug])){ $cancel=$slug==="leave-requests"&&$existing&&($data["status"]??"")==="cancelled"; if(!$cancel) $data["status"]=$existing["status"]??$flow[$slug]; }
  if($slug==="leave-requests"){
   if($existing&&$existing["status"]!=="pending"){ foreach(["employee_id","company_id","leave_type_id","start_date","end_date","days"] as $k) $data[$k]=$existing[$k]; }
   elseif(!empty($data["start_date"])&&!empty($data["end_date"])){ $days=(int)round((strtotime($data["end_date"])-strtotime($data["start_date"]))/86400)+1; if($days<1) $errors[]="End date must be after start date."; $given=(float)($data["days"]??0); if(AuthService::isEmployeeOnly()||$given<=0||$given>$days) $data["days"]=$days; } }
  if($slug==="attendance"){ if(!empty($data["clock_in_at"])&&!empty($data["clock_out_at"])&&strtotime($data["clock_out_at"])<strtotime($data["clock_in_at"])) $errors[]="Clock out must be after clock in."; $data=$this->calcAttendance($data,$existing); }
  if($slug==="roles"){ $reserved=array_keys(\App\Services\InstallerService::roleNames()); if($existing&&!empty($existing["is_system"])) $data["slug"]=$existing["slug"]; elseif(in_array(strtolower(trim((string)($data["slug"]??""))),$reserved,true)) $errors[]="That role slug is reserved."; }
  if($slug==="organisations"&&$existing&&!AuthService::isSuper($u)) unset($data["subscription_status"],$data["status"]);
  if($slug==="payroll-items"){ $data=$this->calcPayrollItem($data); $run=Model::find("payroll_runs",(int)($data["run_id"]??0)); if($run&&$run["status"]!=="draft") $errors[]="This payroll run is ".$run["status"]." and can no longer be edited."; }
  if(in_array($slug,["branches","workplaces"],true)){
   if(($data["latitude"]??null)!==null&&((float)$data["latitude"]<-90||(float)$data["latitude"]>90)) $errors[]="Latitude must be between -90 and 90.";
   if(($data["longitude"]??null)!==null&&((float)$data["longitude"]<-180||(float)$data["longitude"]>180)) $errors[]="Longitude must be between -180 and 180.";
   if(!empty($data["geofence_enabled"])&&(($data["latitude"]??null)===null||($data["longitude"]??null)===null)) $errors[]="Set latitude and longitude before turning the geofence on.";
   if(($data["geofence_radius_m"]??null)!==null) $data["geofence_radius_m"]=max(25,min(1000,(int)$data["geofence_radius_m"]));
   elseif(!empty($data["geofence_enabled"])) $data["geofence_radius_m"]=120;
  }
  if($slug==="users"&&!empty($data["email"])){ $data["email"]=strtolower(trim($data["email"])); $dup=Model::one("SELECT id FROM users WHERE email=? AND deleted_at IS NULL AND id<>?",[$data["email"],$existing["id"]??0]); if($dup) $errors[]="A user with this email already exists."; }
  return [$data,$errors];
 }
 public function calcAttendance($data,$existing=null){ $in=$data["clock_in_at"]??($existing["clock_in_at"]??null); $out=$data["clock_out_at"]??($existing["clock_out_at"]??null); $br=(int)($data["break_minutes"]??($existing["break_minutes"]??0)); $sched=(int)($data["scheduled_minutes"]??($existing["scheduled_minutes"]??480)); if(!$sched) $sched=480; $data["scheduled_minutes"]=$sched;
  if($in&&$out){ $worked=max(0,(int)((strtotime($out)-strtotime($in))/60)-$br); $data["worked_minutes"]=$worked; $data["overtime_minutes"]=max(0,$worked-$sched); }
  if(!empty($data["shift_id"])){ $sh=Model::find("shifts",(int)$data["shift_id"]); if($sh&&$in) $data["is_late"]=strtotime($in)>strtotime($sh["shift_date"]." ".$sh["start_time"])+300?1:0; }
  return $data; }
 public function calcPayrollItem($data){ $reg=(int)($data["regular_minutes"]??0); $ot=(int)($data["overtime_minutes"]??0); $hr=(float)($data["hourly_rate"]??0); $otr=(float)($data["overtime_rate"]??0); if(!$otr) $otr=$hr*1.5; $data["overtime_rate"]=$otr;
  $data["regular_pay"]=round($reg/60*$hr,2); $data["overtime_pay"]=round($ot/60*$otr,2);
  $data["gross_pay"]=round($data["regular_pay"]+$data["overtime_pay"]+(float)($data["bonus"]??0)+(float)($data["commission"]??0)+(float)($data["holiday_pay"]??0),2);
  $data["net_pay"]=round($data["gross_pay"]-(float)($data["tax_amount"]??0)-(float)($data["ni_amount"]??0)-(float)($data["other_deductions"]??0)-(float)($data["advance_deduction"]??0),2); return $data; }
 protected function handleUpload($slug,&$data){
  $field=$slug==="expenses"?"receipt":"file"; if(empty($_FILES[$field])||($_FILES[$field]["error"]??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
  $file=$_FILES[$field]; if($file["error"]!==UPLOAD_ERR_OK) return "Upload failed.";
  if($file["size"]>10*1024*1024) return "File too large (max 10 MB).";
  $ext=strtolower(pathinfo($file["name"],PATHINFO_EXTENSION)); $allowed=["pdf","jpg","jpeg","png","gif","webp","doc","docx","xls","xlsx","csv","txt"];
  if(!in_array($ext,$allowed,true)) return "File type not allowed. Allowed: ".implode(", ",$allowed);
  $mime=mime_content_type($file["tmp_name"])?:($file["type"]??"application/octet-stream");
  $dir=base_path("storage/".($slug==="expenses"?"expenses":"documents")); @mkdir($dir,0775,true);
  $stored=bin2hex(random_bytes(16)).".".$ext; if(!move_uploaded_file($file["tmp_name"],$dir."/".$stored)) return "Could not store uploaded file.";
  if($slug==="documents"){ $data["original_name"]=$file["name"]; $data["stored_path"]="documents/".$stored; $data["mime_type"]=$mime; $data["file_size"]=$file["size"]; }
  if($slug==="expenses"){ $data["receipt_path"]="expenses/".$stored; }
  return null;
 }
 protected function checkShiftConflict($data,$existingId=null){
  $shift=Model::find("shifts",(int)($data["shift_id"]??0)); if(!$shift) return null;
  $rows=Model::query("SELECT sa.id,s.title,s.start_time,s.end_time FROM shift_assignments sa JOIN shifts s ON s.id=sa.shift_id WHERE sa.employee_id=? AND sa.deleted_at IS NULL AND sa.status<>'cancelled' AND s.shift_date=? AND sa.id<>?",[$data["employee_id"],$shift["shift_date"],$existingId??0]);
  foreach($rows as $r){ $s1=strtotime($shift["start_time"]); $e1=$s1+60*shift_minutes($shift["start_time"],$shift["end_time"]); $s2=strtotime($r["start_time"]); $e2=$s2+60*shift_minutes($r["start_time"],$r["end_time"]); if($s1<$e2&&$s2<$e1) return "Shift conflict: employee already assigned to '".$r["title"]."' (".$r["start_time"]."-".$r["end_time"].") on ".$shift["shift_date"]."."; }
  return null;
 }
 public function store($slug){ $mod=$this->module($slug); $this->guardSlug($slug); $this->guardWrite($slug,"create"); AuthMiddleware::requirePermission($mod["permission"].".create"); csrf_check();
  [$data,$errors]=$this->collect($slug,$mod);
  if($slug==="shift-assignments"&&!$errors){ $c=$this->checkShiftConflict($data); if($c) $errors[]=$c; }
  if(in_array($slug,["employees","companies","branches"],true)&&!$errors){ $u=AuthService::user(); $le=SaasService::limitError($u["organisation_id"],$slug); if($le) $errors[]=$le; }
  if($slug==="organisations"&&!$errors&&!AuthService::isSuper(AuthService::user())) $errors[]="New businesses join by signing up — organisations cannot be created here.";
  if($slug==="users"&&!$errors&&!empty($data["email"])){ $dupe=Model::one("SELECT id FROM users WHERE email=? AND deleted_at IS NULL",[strtolower($data["email"])]); if($dupe) $errors[]="A login with this email already exists."; }
  if($slug==="payroll-runs"&&!$errors){ $dup=Model::one("SELECT id FROM payroll_runs WHERE period_id=? AND company_id=? AND status<>'cancelled' AND deleted_at IS NULL",[$data["period_id"],$data["company_id"]]); if($dup) $errors[]="A payroll run already exists for this period and company. Cancel it first (controlled action) before creating another."; }
  $upErr=$this->handleUpload($slug,$data); if($upErr) $errors[]=$upErr;
  if($errors){ $_SESSION["_old"]=$_POST; foreach($errors as $e) flash("error",$e); redirect($slug."/create"); }
  $id=Model::insert($mod["table"],$data); AuthService::audit("create",$mod["table"],$id,$mod["label"]." created");
  if($slug==="messages"){ AuthService::notify($data["recipient_id"],$data["organisation_id"]??null,"New message: ".($data["subject"]??""),"",$slug."/".$id,"message"); }
  if($slug==="announcements"&&($data["status"]??"")==="published"){ $users=Model::query("SELECT id FROM users WHERE organisation_id=? AND status='active' AND deleted_at IS NULL LIMIT 500",[$data["organisation_id"]]); foreach($users as $usr){ $e=Model::one("SELECT company_id,branch_id FROM employees WHERE user_id=? AND deleted_at IS NULL",[$usr["id"]]); if($e&&((!empty($data["company_id"])&&(int)$e["company_id"]!==(int)$data["company_id"])||(!empty($data["branch_id"])&&(int)$e["branch_id"]!==(int)$data["branch_id"]))) continue; AuthService::notify($usr["id"],$data["organisation_id"],"Announcement: ".$data["title"],"","announcements/".$id,"announcement"); } }
  if($slug==="tasks"&&!empty($data["assigned_employee_id"])){ $emp=Model::find("employees",(int)$data["assigned_employee_id"]); if($emp&&!empty($emp["user_id"])) AuthService::notify($emp["user_id"],$data["organisation_id"],"Task assigned: ".$data["title"],"","tasks/".$id,"task"); }
  flash("success",$mod["label"]." record created."); redirect($slug."/".$id);
 }
 public function update($slug,$id){ $mod=$this->module($slug); $this->guardSlug($slug); $this->guardWrite($slug,"edit"); AuthMiddleware::requirePermission($mod["permission"].".edit"); csrf_check(); $row=Model::find($mod["table"],(int)$id); if(!$row) abort(404,"Not found"); if(!AuthService::canAccessRecord($row,$mod["table"])) abort(403,"Access denied");
  if($slug==="users"&&!AuthService::canManageUser($row)) abort(403,"You cannot change this account.");
  if($slug==="tasks"&&AuthService::isEmployeeOnly()){ $st=$_POST["status"]??""; if(in_array($st,["pending","in_progress","completed"],true)) Model::update("tasks",(int)$id,["status"=>$st]); flash("success","Task status saved."); redirect("tasks/".$id); }
  [$data,$errors]=$this->collect($slug,$mod,$row);
  if($slug==="shift-assignments"&&!$errors){ $c=$this->checkShiftConflict($data,(int)$id); if($c) $errors[]=$c; }
  if($slug==="users"&&!$errors&&!empty($data["email"])){ $dupe=Model::one("SELECT id FROM users WHERE email=? AND id<>? AND deleted_at IS NULL",[strtolower($data["email"]),(int)$id]); if($dupe) $errors[]="A login with this email already exists."; }
  $upErr=$this->handleUpload($slug,$data); if($upErr) $errors[]=$upErr;
  if($errors){ $_SESSION["_old"]=$_POST; foreach($errors as $e) flash("error",$e); redirect($slug."/".$id."/edit"); }
  Model::update($mod["table"],(int)$id,$data);
  if($slug==="payroll-items") PayrollController::syncItem((int)$id);
  if($slug==="leave-requests"&&$row["status"]==="approved"&&$data["status"]==="cancelled") WorkforceController::adjustLeave($row,-1);
  AuthService::audit("update",$mod["table"],(int)$id,$mod["label"]." updated"); flash("success","Saved."); redirect($slug."/".$id);
 }
 public function destroy($slug,$id){ $mod=$this->module($slug); $this->guardSlug($slug); $this->guardWrite($slug,"delete"); AuthMiddleware::requirePermission($mod["permission"].".delete"); csrf_check(); $row=Model::find($mod["table"],(int)$id); if(!$row) abort(404,"Not found"); if(!AuthService::canAccessRecord($row,$mod["table"])) abort(403,"Access denied");
  if($slug==="organisations") abort(403,"Use Billing to request account closure.");
  if($slug==="roles"&&!empty($row["is_system"])) abort(403,"Built-in roles cannot be deleted.");
  if($slug==="users"&&((int)$id===(int)AuthService::user()["id"]||!AuthService::canManageUser($row))) abort(403,"You cannot delete this account.");
  if(in_array($slug,["payroll-runs","payroll-items","payslips"],true)){ $run=$slug==="payroll-runs"?$row:Model::find("payroll_runs",(int)($slug==="payroll-items"?$row["run_id"]:(Model::find("payroll_items",(int)$row["payroll_item_id"])["run_id"]??0))); if($run&&in_array($run["status"],["approved","paid"],true)) abort(403,"Approved or paid payroll cannot be deleted."); }
  Model::softDelete($mod["table"],(int)$id);
  if($slug==="leave-requests"&&$row["status"]==="approved") WorkforceController::adjustLeave($row,-1);
  if($slug==="payroll-runs") foreach(Model::query("SELECT id FROM payroll_items WHERE run_id=? AND deleted_at IS NULL",[$id]) as $it){ Model::softDelete("payroll_items",$it["id"]); Model::query("UPDATE payslips SET deleted_at=? WHERE payroll_item_id=?",[now_sql(),$it["id"]]); }
  if($slug==="payroll-items"){ Model::query("UPDATE payslips SET deleted_at=? WHERE payroll_item_id=?",[now_sql(),$id]); PayrollController::syncRun((int)$row["run_id"]); }
  AuthService::audit("delete",$mod["table"],(int)$id,$mod["label"]." deleted"); flash("success","Deleted."); redirect($slug);
 }
}
