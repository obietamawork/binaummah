<?php
/**
 * API Endpoint untuk Toggle Status Metode Pembayaran
 * BMT Bina Ummah - Real Database Integration
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

require_once __DIR__ . '/../../../application/config/Database.php';

try {
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        $input = $_POST;
    }

    $id = $input['id'] ?? null;

    if (!$id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'ID metode pembayaran diperlukan',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    // Get database connection
    $db = Database::getInstance()->getConnection();

    // Toggle status metode pembayaran
    $stmt = $db->prepare("
        UPDATE metode_pembayaran
        SET
            status = CASE WHEN status = 'aktif' THEN 'nonaktif' ELSE 'aktif' END,
            updated_at = NOW()
        WHERE id = ?
    ");

    $result = $stmt->execute([$id]);

    if ($result) {
        // Get updated status
        $checkStmt = $db->prepare("SELECT status FROM metode_pembayaran WHERE id = ?");
        $checkStmt->execute([$id]);
        $updatedStatus = $checkStmt->fetchColumn();

        echo json_encode([
            'success' => true,
            'message' => 'Status metode pembayaran berhasil diubah',
            'data' => [
                'id' => (int)$id,
                'status' => $updatedStatus
            ],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    } else {
        throw new Exception('Gagal mengubah status metode pembayaran');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
