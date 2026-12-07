<?php
/**
 * API: Delete Kategori
 * Methods: DELETE (JSON { id }), or POST with JSON/Form and _method=DELETE
 * Auth: superadmin + CSRF
 */

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/core/Auth.php';

$api = new ApiAuth();
$api->handlePreflight();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Normalize method override
if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) { $json = $_POST; }
    if (isset($json['_method']) && strtoupper($json['_method']) === 'DELETE') {
        $method = 'DELETE';
    }
}

if ($method !== 'DELETE') {
    $api->errorResponse('Method not allowed', 405);
}

$auth = Auth::getInstance();
$auth->requireCSRF();
if (!$auth->isAuthenticated() || !$auth->hasRole('superadmin')) {
    $api->errorResponse('Access denied: superadmin only', 403);
}

try {
    // Read input JSON for DELETE or POST override
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        // fallback to form or query
        $input = $_POST + $_GET;
    }

    $id = isset($input['id']) ? (int)$input['id'] : 0;
    if ($id <= 0) {
        $api->errorResponse('ID kategori tidak valid', 422);
    }

    $db = Database::getInstance()->getConnection();

    // Pastikan kategori ada
    $cek = $db->prepare('SELECT id, nama_kategori FROM kategori WHERE id = ? LIMIT 1');
    $cek->execute([$id]);
    $row = $cek->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $api->errorResponse('Kategori tidak ditemukan', 404);
    }

    // Hapus kategori. Tangani kemungkinan FK constraint.
    try {
        $del = $db->prepare('DELETE FROM kategori WHERE id = ?');
        $del->execute([$id]);
    } catch (PDOException $e) {
        // 23000: integrity constraint violation (e.g., foreign key)
        if ($e->getCode() === '23000') {
            $api->errorResponse('Tidak dapat menghapus: kategori sedang digunakan pada data lain', 409, [ 'sqlstate' => $e->getCode() ]);
        }
        throw $e;
    }

    $api->successResponse([
        'id' => $id,
        'nama_kategori' => $row['nama_kategori']
    ], 'Kategori berhasil dihapus');
} catch (Exception $e) {
    error_log('kategori/delete error: '.$e->getMessage());
    $api->errorResponse('Internal server error', 500, ['detail' => $e->getMessage()]);
}
