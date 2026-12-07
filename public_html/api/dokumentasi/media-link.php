<?php
// Link temporary uploaded media to documentation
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
    rate_limit_check('dokumentasi_media_link', 40, 60);

    $dokumentasiId = (int)($body['dokumentasi_id'] ?? 0);
    $mediaFiles = $body['media_files'] ?? [];

    if ($dokumentasiId <= 0) {
        $api->errorResponse('dokumentasi_id wajib diisi', 400);
    }

    if (empty($mediaFiles) || !is_array($mediaFiles)) {
        $api->errorResponse('media_files wajib diisi', 400);
    }

    $db = Database::getInstance()->getConnection();

    // Verify documentation exists
    $chk = $db->prepare('SELECT id FROM dokumentasi WHERE id = ?');
    $chk->execute([$dokumentasiId]);
    if (!$chk->fetchColumn()) {
        $api->errorResponse('Dokumentasi tidak ditemukan', 404);
    }

    $insert = $db->prepare('INSERT INTO media_dokumentasi (dokumentasi_id, nama, tipe) VALUES (?, ?, ?)');
    $linked = [];

    foreach ($mediaFiles as $media) {
        if (!isset($media['nama']) || !isset($media['tipe'])) {
            continue; // Skip invalid entries
        }

        $nama = $media['nama'];
        $tipe = $media['tipe'];

        // Verify file exists on disk
        $filePath = __DIR__ . '/../../assets/uploads/dokumentasi/' . $nama;
        if (!file_exists($filePath)) {
            continue; // Skip missing files
        }

        try {
            $insert->execute([$dokumentasiId, $nama, $tipe]);
            $linked[] = [
                'nama' => $nama,
                'tipe' => $tipe,
                'file_path' => 'assets/uploads/dokumentasi/' . $nama
            ];
        } catch (Exception $e) {
            error_log('Failed to link media: ' . $e->getMessage());
            // Continue with other files
        }
    }

    $api->successResponse([
        'linked' => $linked,
        'count' => count($linked)
    ], 'Media berhasil dihubungkan', 200);

} catch (Exception $e) {
    error_log('dokumentasi/media-link error: '.$e->getMessage());
    $api->errorResponse('Internal error', 500, ['error' => $e->getMessage()]);
}
