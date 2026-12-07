<?php
// Program Toggle Beranda API (standardized via ApiAuth)

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';

$api = new ApiAuth();

// Preflight OPTIONS
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method tidak diizinkan. Gunakan POST.', 405);
    }

    // Require authenticated admin
    $api->validateRequest(true, ['admin', 'superadmin']);

    // Get input data
    $input = json_decode(file_get_contents('php://input'), true) ?: [];
    $programId = isset($input['id']) ? (int)$input['id'] : 0;
    if ($programId <= 0) {
        $api->errorResponse('ID program harus disediakan', 400);
    }

    // Initialize model and toggle beranda
    $model = new ProgramDonasiModel();
    $result = $model->toggleBeranda($programId);

    if (!is_array($result) || !isset($result['success'])) {
        throw new RuntimeException('Unexpected model response');
    }

    if ($result['success']) {
        $api->successResponse([
            'id' => $programId,
            'new_status' => $result['new_status'] ?? null
        ], $result['message'] ?? 'Status beranda diperbarui', 200);
    } else {
        // If limit reached, respond with 409 Conflict and explicit flag
        if (!empty($result['limit_reached'])) {
            $api->errorResponse($result['message'] ?? 'Batas beranda tercapai', 409, ['limit_reached' => true]);
        }
        $api->errorResponse($result['message'] ?? 'Gagal memperbarui status beranda', 400);
    }

} catch (Exception $e) {
    error_log("Toggle Beranda API Error: " . $e->getMessage());
    $api->errorResponse('Terjadi kesalahan sistem', 500, ['error' => $e->getMessage()]);
}
?>
