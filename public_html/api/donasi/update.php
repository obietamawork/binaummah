<?php
/**
 * API Endpoint untuk Update Status Donasi
 * BMT Bina Ummah - Donation Update API (Real Database)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT, OPTIONS');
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

require_once '../../../application/config/Database.php';

try {
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        $input = $_POST;
    }

    $donation_id = $input['id'] ?? null;
    $action = $input['action'] ?? null; // 'verify' or 'reject'
    $notes = $input['notes'] ?? '';
    $reason = $input['reason'] ?? '';

    if (!$donation_id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Donation ID is required',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    if (!$action || !in_array($action, ['verify', 'reject'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Valid action is required (verify or reject)',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    // Get database connection
    $db = Database::getInstance()->getConnection();

    // First check if donation exists
    $checkStmt = $db->prepare("SELECT id, status_donasi FROM donasi WHERE id = ?");
    $checkStmt->execute([$donation_id]);
    $existingDonation = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingDonation) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Donation not found',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    // Update donation status
    if ($action === 'verify') {
        // Simpan waktu verifikasi dalam WIB (+07:00)
        $updateStmt = $db->prepare("
            UPDATE donasi
            SET status_donasi = 'berhasil', tanggal_verifikasi = CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00'), tanggal_gagal = NULL
            WHERE id = ?
        ");
        $result = $updateStmt->execute([$donation_id]);

        if ($result) {
            // Read back the saved timestamp to return in response
            $tsStmt = $db->prepare("SELECT tanggal_verifikasi FROM donasi WHERE id = ?");
            $tsStmt->execute([$donation_id]);
            $verifiedAt = $tsStmt->fetchColumn();

            echo json_encode([
                'success' => true,
                'message' => 'Donation verified successfully',
                'data' => [
                    'id' => (int)$donation_id,
                    'status' => 'verified',
                    'verified_at' => $verifiedAt
                ],
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            exit();
        } else {
            throw new Exception('Failed to update donation status');
        }

    } elseif ($action === 'reject') {
        if (empty($reason)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Rejection reason is required',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            exit();
        }

        // Simpan waktu penolakan dalam WIB (+07:00)
        $updateStmt = $db->prepare("
            UPDATE donasi
            SET status_donasi = 'gagal', tanggal_gagal = CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', '+07:00'), tanggal_verifikasi = NULL, alasan_gagal = ?
            WHERE id = ?
        ");
        $result = $updateStmt->execute([$reason, $donation_id]);

        if ($result) {
            // Read back the saved timestamp to return in response
            $tsStmt = $db->prepare("SELECT tanggal_gagal FROM donasi WHERE id = ?");
            $tsStmt->execute([$donation_id]);
            $rejectedAt = $tsStmt->fetchColumn();

            echo json_encode([
                'success' => true,
                'message' => 'Donation rejected successfully',
                'data' => [
                    'id' => (int)$donation_id,
                    'status' => 'rejected',
                    'rejected_at' => $rejectedAt,
                    'reason' => $reason
                ],
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } else {
            throw new Exception('Failed to update donation status');
        }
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
