<?php
// Program Delete API (standardized via ApiAuth)

require_once __DIR__ . '/../middleware/ApiAuth.php';

$api = new ApiAuth();

// Preflight OPTIONS
$api->handlePreflight();

// Simulate delete program (business rules placeholder)
function deleteProgram($id) {
    // Sample data to check if program exists and can be deleted
    $programs = [
        1 => ['judul' => 'Bantuan Pendidikan Anak Yatim', 'status' => 'aktif', 'collected' => 75000000],
        2 => ['judul' => 'Bantuan Kesehatan Masyarakat', 'status' => 'aktif', 'collected' => 30000000],
        3 => ['judul' => 'Bantuan Korban Bencana Alam', 'status' => 'selesai', 'collected' => 180000000],
        4 => ['judul' => 'Operasional Masjid Al-Ikhlas', 'status' => 'aktif', 'collected' => 45000000],
        5 => ['judul' => 'Program Pemberdayaan Ekonomi', 'status' => 'aktif', 'collected' => 85000000],
        6 => ['judul' => 'Infaq Umum BMT Bina Ummah', 'status' => 'aktif', 'collected' => 120000000],
        7 => ['judul' => 'Bantuan Air Bersih Desa Terpencil', 'status' => 'nonaktif', 'collected' => 15000000],
        8 => ['judul' => 'Program Hafidz Qur\'an', 'status' => 'selesai', 'collected' => 55000000]
    ];

    if (!isset($programs[$id])) {
        return false;
    }

    $program = $programs[$id];

    // Business rule: Don't allow deleting programs with donations
    if ($program['collected'] > 0) {
        throw new Exception('Program yang sudah memiliki donasi tidak dapat dihapus. Silakan ubah status menjadi nonaktif.');
    }

    // Business rule: Don't allow deleting completed programs
    if ($program['status'] === 'selesai') {
        throw new Exception('Program yang sudah selesai tidak dapat dihapus.');
    }

    // In real implementation, delete from database here
    // DELETE FROM program_donasi WHERE id = $id

    return [
        'deleted_program' => $program,
        'deleted_at' => date('Y-m-d H:i:s')
    ];
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
        $api->errorResponse('Method tidak diizinkan. Gunakan DELETE.', 405);
    }

    // Require authenticated admin
    $api->validateRequest(true, ['admin', 'superadmin']);

    // Get program ID from URL
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    $pathParts = explode('/', trim($pathInfo, '/'));
    $programId = end($pathParts);

    if (empty($programId) || !is_numeric($programId)) {
        $api->errorResponse('ID program donasi tidak valid', 400);
    }

    $result = deleteProgram((int)$programId);

    if (!$result) {
        $api->errorResponse('Program donasi tidak ditemukan', 404);
    }

    $api->successResponse([
        'deleted' => $result,
        'id' => (int)$programId
    ], "Program '{$result['deleted_program']['judul']}' berhasil dihapus", 200);

} catch (Exception $e) {
    $api->errorResponse($e->getMessage(), 400);
}
?>
