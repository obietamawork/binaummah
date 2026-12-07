<?php
// Secure profile image proxy: /secure-profile.php?f=filename.png
require_once __DIR__ . '/../application/helpers/SessionHelper.php';
ensure_session_started();
$authOk = isset($_SESSION['logged_in']) && (($_SESSION['logged_in']===true)||$_SESSION['logged_in']==='1'||$_SESSION['logged_in']===1);
if(!$authOk){
    http_response_code(404);
    require __DIR__ . '/../application/views/public/404.php';
    exit;
}
$fname = $_GET['f'] ?? '';
$fname = basename($fname);
if($fname===''){ http_response_code(404); require __DIR__ . '/../application/views/public/404.php'; exit; }
$baseDir = __DIR__ . '/assets/uploads/profil';
$path = realpath($baseDir . '/' . $fname);
if($path===false || strpos($path, realpath($baseDir))!==0 || !is_file($path)){
    http_response_code(404);
    require __DIR__ . '/../application/views/public/404.php';
    exit;
}
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mimeMap = [ 'png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','webp'=>'image/webp','gif'=>'image/gif','svg'=>'image/svg+xml'];
$mime = $mimeMap[$ext] ?? 'application/octet-stream';
header('Content-Type: '.$mime);
header('Content-Disposition: inline; filename="'.preg_replace('~[^a-zA-Z0-9_.-]~','',$fname).'"');
header('Cache-Control: private, max-age=3600');
readfile($path);
