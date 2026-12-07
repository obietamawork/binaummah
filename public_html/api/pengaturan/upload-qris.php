<?php
/**
 * API Endpoint: Upload QRIS Statis
 * Standardized via ApiAuth (CORS/preflight, JWT, RBAC superadmin, rate limit, JSON)
 */

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';

$api = new ApiAuth();

// Preflight OPTIONS
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method not allowed', 405);
    }

    // Require authenticated superadmin
    $api->validateRequest(true, 'superadmin');
    if (!isset($_FILES['qris']) || !is_uploaded_file($_FILES['qris']['tmp_name'])) {
        $api->errorResponse('File QRIS tidak ditemukan', 400);
    }

    $file = $_FILES['qris'];

    // Validasi ukuran (max 2MB)
    $maxSize = 2 * 1024 * 1024; // 2MB
    if ($file['size'] > $maxSize) {
        $api->errorResponse('Ukuran file terlalu besar (maks 2MB)', 400);
    }

    // Validasi ekstensi
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        $api->errorResponse('Format file tidak didukung', 400);
    }

    // Pastikan direktori ada
    $uploadDir = __DIR__ . '/../../assets/uploads/qris-statis/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Nama file unik
    $filename = 'qris_statis_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new Exception('Gagal menyimpan file');
    }

    $relativePath = 'assets/uploads/qris-statis/' . $filename;

    // Update DB qris_statis (id=1)
    $db = Database::getInstance()->getConnection();

    // Pastikan baris ada
    $check = $db->query("SELECT id, gambar_qris FROM qris_statis WHERE id = 1");
    $existing = $check->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        $db->exec("INSERT INTO qris_statis (id, gambar_qris, status, terakhir_dinyalakan, terakhir_dimatikan) VALUES (1, NULL, 'aktif', NOW(), NULL)");
        $existing = ['gambar_qris' => null];
    }

    $oldFilename = $existing['gambar_qris'] ?? null;

    // Simpan hanya nama file pada kolom gambar_qris
    $stmt = $db->prepare("UPDATE qris_statis SET gambar_qris = ?, status = COALESCE(status,'aktif') WHERE id = 1");
    $stmt->execute([$filename]);

    // Hapus file lama jika berbeda dan ada
    if (!empty($oldFilename) && $oldFilename !== $filename) {
        $oldPath = $uploadDir . basename($oldFilename);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    $api->successResponse([
        'filename' => $filename,
        'path' => $relativePath
    ], 'Upload QRIS statis berhasil', 200);
} catch (Exception $e) {
    $api->errorResponse($e->getMessage(), 500);
}
