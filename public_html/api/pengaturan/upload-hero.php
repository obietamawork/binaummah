<?php
/**
 * API Endpoint: Upload Hero Carousel Image (hero_1, hero_2, hero_3)
 */
require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';

$api = new ApiAuth();
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method not allowed', 405);
    }
    // Auth superadmin
    $api->validateRequest(true, 'superadmin');

    $slot = isset($_POST['slot']) ? strtolower(trim($_POST['slot'])) : 'hero_1';
    if (!in_array($slot, ['hero_1','hero_2','hero_3'])) {
        $slot = 'hero_1';
    }
    if (!isset($_FILES['hero']) || !is_uploaded_file($_FILES['hero']['tmp_name'])) {
        $api->errorResponse('File hero tidak ditemukan', 400);
    }
    $file = $_FILES['hero'];

    $maxSize = 2 * 1024 * 1024; // 2MB
    if ($file['size'] > $maxSize) {
        $api->errorResponse('Ukuran file terlalu besar (maks 2MB)', 400);
    }
    $allowed = ['jpg','jpeg','png']; // sesuai requirement hanya png/jpg
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        $api->errorResponse('Format file harus PNG atau JPG', 400);
    }
    // Validasi MIME real
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = ['image/jpeg','image/png'];
    if (!in_array($mime, $allowedMimes)) {
        $api->errorResponse('MIME type tidak valid', 400);
    }
    // Validasi dimensi (cegah image bomb)
    $dim = @getimagesize($file['tmp_name']);
    if (!$dim) { $api->errorResponse('Gambar tidak valid', 400); }
    [$w,$h] = $dim;
    if ($w > 4000 || $h > 4000) { $api->errorResponse('Dimensi gambar terlalu besar (maks 4000x4000)', 400); }

    $uploadDir = __DIR__ . '/../../assets/uploads/hero-images/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    $filename = $slot . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new Exception('Gagal menyimpan file');
    }

    $db = Database::getInstance()->getConnection();
    // Ambil file lama
    $stmtOld = $db->prepare("SELECT $slot AS old_file FROM pengaturan_website WHERE id = 1");
    $stmtOld->execute();
    $old = $stmtOld->fetch(PDO::FETCH_ASSOC);
    $oldFile = $old['old_file'] ?? null;

    // Update DB simpan hanya nama file
    $upd = $db->prepare("UPDATE pengaturan_website SET $slot = ?, terakhir_diubah = NOW() WHERE id = 1");
    $upd->execute([$filename]);

    // Hapus file lama
    if ($oldFile && $oldFile !== $filename) {
        $oldPath = $uploadDir . basename($oldFile);
        if (is_file($oldPath)) @unlink($oldPath);
    }

    $api->successResponse([
        'slot' => $slot,
        'filename' => $filename,
        'path' => 'assets/uploads/hero-images/' . $filename
    ], 'Upload hero berhasil', 200);
} catch (Exception $e) {
    $api->errorResponse($e->getMessage(), 500);
}
