<?php
/**
 * Public Program Donasi API
 * Endpoint untuk mendapatkan data program donasi untuk halaman public
 * Integrasi dengan Database.php dan binaummah.sql
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

// Include required files
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/models/PublicDonationModel.php';

/**
 * Handle API requests
 */
function handleRequest() {
    $method = $_SERVER['REQUEST_METHOD'];
    $path = $_GET['action'] ?? 'list';

    if ($method !== 'GET') {
        return sendError('Method not allowed', 405);
    }

    $model = new PublicDonationModel();

    switch ($path) {
        case 'list':
            return getPrograms($model);

        case 'beranda':
            return getBerandaPrograms($model);

        case 'detail':
            return getProgramDetail($model);

        case 'stats':
            return getStats($model);

        default:
            return sendError('Action not found', 404);
    }
}

/**
 * Get all programs
 */
function getPrograms($model) {
    try {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : null;
        $programs = $model->getPublicPrograms($limit);

        return sendSuccess([
            'programs' => $programs,
            'total' => count($programs)
        ]);

    } catch (Exception $e) {
        error_log("Error getting programs: " . $e->getMessage());
        return sendError('Failed to get programs');
    }
}

/**
 * Get beranda programs (tampil_beranda = 1)
 */
function getBerandaPrograms($model) {
    try {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 6;
        $programs = $model->getPublicPrograms($limit, true);

        // Debug logging
        error_log("DEBUG: Beranda programs query - limit: $limit, found: " . count($programs));
        if (empty($programs)) {
            error_log("DEBUG: No beranda programs found - checking database directly");
            // Check if there are any programs with tampil_beranda = 1
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT id, judul, tampil_beranda, status FROM program_donasi WHERE tampil_beranda = 1 AND status = 'aktif'");
            $stmt->execute();
            $directCheck = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("DEBUG: Direct database check found " . count($directCheck) . " programs with tampil_beranda=1");
            foreach ($directCheck as $prog) {
                error_log("DEBUG: Program ID {$prog['id']}: {$prog['judul']} - tampil_beranda: {$prog['tampil_beranda']}, status: {$prog['status']}");
            }
        }

        return sendSuccess([
            'programs' => $programs,
            'total' => count($programs),
            'debug' => [
                'limit' => $limit,
                'found_count' => count($programs),
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ]);

    } catch (Exception $e) {
        error_log("Error getting beranda programs: " . $e->getMessage());
        return sendError('Failed to get beranda programs');
    }
}

/**
 * Get program detail
 */
function getProgramDetail($model) {
    try {
        $id = $_GET['id'] ?? null;

        if (!$id) {
            return sendError('Program ID required', 400);
        }

        $program = $model->getProgramDetails($id);

        if (!$program) {
            return sendError('Program not found', 404);
        }

        return sendSuccess(['program' => $program]);

    } catch (Exception $e) {
        error_log("Error getting program detail: " . $e->getMessage());
        return sendError('Failed to get program detail');
    }
}

/**
 * Get donation statistics
 */
function getStats($model) {
    try {
        $stats = $model->getDonationStats();

        return sendSuccess(['stats' => $stats]);

    } catch (Exception $e) {
        error_log("Error getting stats: " . $e->getMessage());
        return sendError('Failed to get statistics');
    }
}

/**
 * Send success response
 */
function sendSuccess($data, $message = 'Success') {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data,
        'timestamp' => time()
    ]);
    exit;
}

/**
 * Send error response
 */
function sendError($message, $code = 500) {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message,
        'timestamp' => time()
    ]);
    exit;
}

// Handle the request
try {
    handleRequest();
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendError('Internal server error');
}
?>
