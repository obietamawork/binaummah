<?php
/**
 * API: Create Kategori
 * Method: POST JSON { nama_kategori: string }
 * Auth: superadmin + CSRF
 */

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/core/Auth.php';

$api = new ApiAuth();
$api->handlePreflight();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $api->errorResponse('Method not allowed', 405);
}

$auth = Auth::getInstance();
$auth->requireCSRF();
if (!$auth->isAuthenticated() || !$auth->hasRole('superadmin')) {
    $api->errorResponse('Access denied: superadmin only', 403);
}

try {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) { $input = $_POST; }

    $nama = isset($input['nama_kategori']) ? trim($input['nama_kategori']) : '';
    if ($nama === '') {
        $api->errorResponse('Nama kategori wajib diisi', 422);
    }

    $db = Database::getInstance()->getConnection();

    // Cek duplikat (case-insensitive)
    $cek = $db->prepare('SELECT id FROM kategori WHERE LOWER(nama_kategori) = LOWER(?) LIMIT 1');
    $cek->execute([$nama]);
    $exists = $cek->fetch(PDO::FETCH_ASSOC);
    if ($exists) {
        $api->errorResponse('Kategori sudah ada', 409);
    }

    $stmt = $db->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
    $stmt->execute([$nama]);
    $newId = (int)$db->lastInsertId();

    $api->successResponse([
        'id' => $newId,
        'nama_kategori' => $nama
    ], 'Kategori berhasil dibuat', 201);
} catch (Exception $e) {
    error_log('kategori/create error: '.$e->getMessage());
    $api->errorResponse('Internal server error', 500, ['detail' => $e->getMessage()]);
}
