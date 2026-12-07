<?php
require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';
$api = new ApiAuth();
$api->handlePreflight();
try {
 if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $api->errorResponse('Method not allowed',405);}
 $api->validateRequest(true,'superadmin');
 $raw=file_get_contents('php://input'); $input=json_decode($raw,true); if(json_last_error()!==JSON_ERROR_NONE){$input=$_POST;}
 $slot=isset($input['slot'])?strtolower(trim($input['slot'])):''; // utama|partner
 if(!in_array($slot,['utama','partner'])) $api->errorResponse('Slot tidak valid',400);
 $db=Database::getInstance()->getConnection();
 $col=$slot==='partner'?'logo_partner':'logo_utama';
 $stmt=$db->prepare("SELECT $col AS f FROM pengaturan_website WHERE id=1");
 $stmt->execute();
 $row=$stmt->fetch(PDO::FETCH_ASSOC);
 $filename=$row['f']??null;
 if($filename){
   $path=__DIR__ . '/../../assets/uploads/logo/' . basename($filename);
   if(is_file($path)) @unlink($path);
 }
 $upd=$db->prepare("UPDATE pengaturan_website SET $col=NULL, terakhir_diubah=NOW() WHERE id=1");
 $upd->execute();
 $api->successResponse(['slot'=>$slot,'deleted'=>$filename!==null],'Logo dihapus',200);
} catch(Exception $e){ $api->errorResponse($e->getMessage(),500);}
