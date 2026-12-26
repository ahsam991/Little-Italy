<?php
namespace App\Controllers;
use App\Services\StripeService; use App\Services\SaasService;
class StripeController extends BaseController{
 public function webhook(){
  $payload=file_get_contents("php://input")?: "";
  $sig=$_SERVER["HTTP_STRIPE_SIGNATURE"]??"";
  $secret=envv("STRIPE_WEBHOOK_SECRET");
  if(!StripeService::verifySignature($payload,$sig,$secret)){
    http_response_code(400); header("Content-Type: application/json");
    echo json_encode(["error"=>"Invalid signature"]); exit;
  }
  $event=json_decode($payload,true);
  if(!is_array($event)){ http_response_code(400); echo json_encode(["error"=>"Invalid JSON"]); exit; }
  $result=StripeService::handleEvent($event);
  header("Content-Type: application/json"); echo json_encode(["received"=>true,"result"=>$result]); exit;
 }
 public function cron(){
  $token=$_GET["token"]??"";
  $expected=envv("CRON_TOKEN");
  if(!$expected||!hash_equals($expected,(string)$token)){ http_response_code(403); echo "Forbidden"; exit; }
  $summary=SaasService::cronRun();
  header("Content-Type: application/json"); echo json_encode(["ok"=>true,"summary"=>$summary]); exit;
 }
}
