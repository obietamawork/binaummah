<?php
// Profile image access gate: returns 404 unless authenticated
require_once dirname(__DIR__,3) . '/application/helpers/SessionHelper.php';
ensure_session_started();
$ok = isset($_SESSION['logged_in']) && (($_SESSION['logged_in']===true)||$_SESSION['logged_in']==='1'||$_SESSION['logged_in']===1);
if(!$ok){
    http_response_code(404);
    require dirname(__DIR__,3) . '/application/views/public/404.php';
    exit; }
// If authenticated, deny direct listing usage; this script can be extended to proxy images if needed.
http_response_code(404);
require dirname(__DIR__,3) . '/application/views/public/404.php';
