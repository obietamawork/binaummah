<?php
/**
 * API Endpoint: Upload Logo (utama/partner)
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
    // Validasi input type
    $type = isset($_POST['type']) ? strtolower(trim($_POST['type'])) : 'utama';
    if (!in_array($type, ['utama', 'partner'])) {
        $type = 'utama';
    }

    if (!isset($_FILES['logo']) || !is_uploaded_file($_FILES['logo']['tmp_name'])) {
        $api->errorResponse('File logo tidak ditemukan', 400);
    }

    $file = $_FILES['logo'];

    // Validasi ukuran (max 2MB)
    $maxSize = 2 * 1024 * 1024; // 2MB
    if ($file['size'] > $maxSize) {
        $api->errorResponse('Ukuran file terlalu besar (maks 2MB)', 400);
    }

    // Validasi ekstensi & MIME
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        $api->errorResponse('Format file tidak didukung', 400);
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'jpg' => 'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp','svg'=>'image/svg+xml'
    ];
    $expected = $allowedMimes[$ext] ?? null;
    if ($ext !== 'svg') { // raster validation
        if ($expected && $mime !== $expected) {
            $api->errorResponse('MIME type tidak valid', 400);
        }
        $dim = @getimagesize($file['tmp_name']);
        if (!$dim) { $api->errorResponse('Gambar tidak valid', 400); }
        [$w,$h]=$dim; if($w>3000||$h>3000){ $api->errorResponse('Dimensi terlalu besar (maks 3000x3000)',400);}
    } else {
        // Basic SVG sanitization (strip scripts) - NOTE: for produksi gunakan parser khusus (e.g. enshrined/svg-sanitizer)
        $rawSvg = file_get_contents($file['tmp_name']);
        if (stripos($rawSvg,'<script') !== false) { $api->errorResponse('SVG mengandung script tidak diizinkan',400); }
        if (strlen($rawSvg) > 500*1024) { $api->errorResponse('SVG terlalu besar',400); }
    }

    // Pastikan direktori ada
    $uploadDir = __DIR__ . '/../../assets/uploads/logo/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Nama file unik
    $filename = 'logo_' . $type . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new Exception('Gagal menyimpan file');
    }

    $relativePath = 'assets/uploads/logo/' . $filename;

    // Update DB pengaturan_website logo dan hapus file lama
    $db = Database::getInstance()->getConnection();
    $col = $type === 'partner' ? 'logo_partner' : 'logo_utama';

    // Ambil filename lama
    $stmtOld = $db->prepare("SELECT $col AS old_logo FROM pengaturan_website WHERE id = 1");
    $stmtOld->execute();
    $oldRow = $stmtOld->fetch(PDO::FETCH_ASSOC);
    $oldFilename = $oldRow['old_logo'] ?? null;

    // Simpan hanya filename baru
    $stmtUpd = $db->prepare("UPDATE pengaturan_website SET $col = ?, terakhir_diubah = NOW() WHERE id = 1");
    $stmtUpd->execute([$filename]);

    // Hapus file lama jika ada dan berbeda
    if (!empty($oldFilename) && $oldFilename !== $filename) {
        $oldPath = $uploadDir . basename($oldFilename);
        if (is_file($oldPath)) {
            @unlink($oldPath);
        }
    }

    $api->successResponse([
        'type' => $type,
        'path' => $relativePath,
        'filename' => $filename
    ], 'Upload logo berhasil', 200);
} catch (Exception $e) {
    $api->errorResponse($e->getMessage(), 500);
}
