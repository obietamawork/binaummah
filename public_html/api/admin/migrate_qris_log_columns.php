<?php
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// Only super admin may run migration
enforce_admin_authenticated(['super_admin','superadmin']);

try {
    $db = Database::getInstance()->getConnection();

    // Check existing columns
    $cols = $db->query("SHOW COLUMNS FROM qris_log")->fetchAll(PDO::FETCH_COLUMN, 0);
    $hasNotification = in_array('notification_payload', $cols, true);
    $hasLastStatus = in_array('last_status', $cols, true);

    $changes = [];
    if (!$hasNotification) {
        $db->exec("ALTER TABLE qris_log ADD COLUMN notification_payload MEDIUMTEXT NULL AFTER raw_response");
        $changes[] = 'notification_payload added';
    }
    if (!$hasLastStatus) {
        $db->exec("ALTER TABLE qris_log ADD COLUMN last_status VARCHAR(50) NULL AFTER status");
        $changes[] = 'last_status added';
    }

    echo json_encode(['success'=>true,'message'=>'Migration completed','changes'=>$changes]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
?>
