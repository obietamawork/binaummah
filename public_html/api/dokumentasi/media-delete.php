<?php
// Dokumentasi Media Delete API (standardized via ApiAuth)

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../middleware/SecurityMiddleware.php';
require_once __DIR__ . '/../../../application/config/Database.php';

$api = new ApiAuth();

// Preflight OPTIONS
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method not allowed', 405);
    }

    // Require authenticated admin or superadmin
    $api->validateRequest(true, ['admin','superadmin']);

    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) $body = $_POST;
    csrf_validate_or_fail($body);
    rate_limit_check('dokumentasi_media_delete', 40, 60);

    $id = isset($body['id']) ? (int)$body['id'] : 0;
    if ($id <= 0) $api->errorResponse('ID media diperlukan', 400);

    $db = Database::getInstance()->getConnection();

    // Ambil info media (table stores filename in 'nama')
    $stmt = $db->prepare('SELECT id, dokumentasi_id, nama, tipe FROM media_dokumentasi WHERE id = ?');
    $stmt->execute([$id]);
    $media = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$media) $api->errorResponse('Media tidak ditemukan', 404);

    // Hapus file fisik jika berada di dalam assets/uploads/dokumentasi
    // Gunakan hanya basename untuk menghindari path ganda/keluar dari folder upload
    $filename = isset($media['nama']) ? basename($media['nama']) : '';
    $uploadsDir = realpath(__DIR__ . '/../../assets/uploads/dokumentasi');
    $fileAbs = $filename && $uploadsDir ? realpath($uploadsDir . DIRECTORY_SEPARATOR . $filename) : false;

    if ($fileAbs && $uploadsDir && strpos($fileAbs, $uploadsDir) === 0 && file_exists($fileAbs)) {
        @unlink($fileAbs);
    }

    // Hapus record DB
    $del = $db->prepare('DELETE FROM media_dokumentasi WHERE id = ?');
    $del->execute([$id]);

    $api->successResponse([ 'deleted_id' => $id ], 'Media dihapus', 200);
} catch (Exception $e) {
    error_log('dokumentasi/media-delete error: '.$e->getMessage());
    $api->errorResponse('Internal error', 500, ['error' => $e->getMessage()]);
}

