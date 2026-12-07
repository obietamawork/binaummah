<?php
/**
 * API Endpoint: Delete Hero Image (reset slot to NULL and remove file)
 */
require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';

$api = new ApiAuth();
$api->handlePreflight();

try {
    if (!in_array($_SERVER['REQUEST_METHOD'], ['POST','DELETE'])) {
        $api->errorResponse('Method not allowed', 405);
    }
    $api->validateRequest(true, 'superadmin');
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) $input = $_POST;
    $slot = isset($input['slot']) ? strtolower(trim($input['slot'])) : '';
    if (!in_array($slot, ['hero_1','hero_2','hero_3'])) {
        $api->errorResponse('Slot tidak valid', 400);
    }
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT $slot AS f FROM pengaturan_website WHERE id=1");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $old = $row['f'] ?? null;

    $upd = $db->prepare("UPDATE pengaturan_website SET $slot = NULL, terakhir_diubah = NOW() WHERE id=1");
    $upd->execute();

    if ($old) {
        $path = __DIR__ . '/../../assets/uploads/hero-images/' . basename($old);
        if (is_file($path)) @unlink($path);
    }

    $api->successResponse(['slot'=>$slot,'deleted'=>$old?true:false], 'Hero dihapus', 200);
} catch (Exception $e) {
    $api->errorResponse($e->getMessage(), 500);
}
