<?php
/**
 * 🎯 ADMIN PROGRAM DONASI API - BMT BINA UMMAH
 *
 * API endpoint untuk pengelolaan program donasi admin
 * Mendukung CRUD operations, filtering, pagination
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-08
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';

try {
    $model = new ProgramDonasiModel();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';
    $id = $_GET['id'] ?? null;

    // Security: Basic API key check (optional)
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';
    // For now, allow all requests - nanti bisa ditambahkan auth

    switch ($method) {
        case 'GET':
            handleGet($model, $action, $id);
            break;

        case 'POST':
            handlePost($model, $action, $id);
            break;

        case 'PUT':
            handlePut($model, $action, $id);
            break;

        case 'DELETE':
            handleDelete($model, $id);
            break;

        default:
            sendResponse(405, [
                'success' => false,
                'message' => 'Method not allowed'
            ]);
    }

} catch (Exception $e) {
    error_log("Admin Program API Error: " . $e->getMessage());
    sendResponse(500, [
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
}

/**
 * Handle GET requests
 */
function handleGet($model, $action, $id) {
    error_log("🔍 API DEBUG: handleGet called with action='$action', id='$id'");

    switch ($action) {
        case 'list':
            // Get programs dengan filter dan pagination
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 10);
            $filters = [
                'search' => $_GET['search'] ?? '',
                'status' => $_GET['status'] ?? '',
                'tampil_beranda' => $_GET['beranda'] ?? '',
                'kategori_id' => $_GET['kategori'] ?? '',
                'sort' => $_GET['sort'] ?? 'tanggal_dibuat',
                'direction' => $_GET['dir'] ?? 'desc'
            ];

            error_log("🔍 API DEBUG: Calling getAllPrograms with filters: " . json_encode($filters));
            $result = $model->getAllPrograms($filters, $page, $limit);
            error_log("🔍 API DEBUG: getAllPrograms result: " . json_encode($result));
            sendResponse(200, $result);
            break;

        case 'stats':
            // Get statistics untuk dashboard
            error_log("🔍 API DEBUG: Calling getStatistics");
            $result = $model->getStatistics();
            error_log("🔍 API DEBUG: getStatistics result: " . json_encode($result));
            sendResponse(200, $result);
            break;

        case 'detail':
            // Get program detail
            if (!$id) {
                error_log("🔍 API DEBUG: detail - ID not provided");
                sendResponse(400, [
                    'success' => false,
                    'message' => 'ID program diperlukan'
                ]);
                return;
            }

            error_log("🔍 API DEBUG: Calling getById with id='$id'");
            $result = $model->getById($id);
            error_log("🔍 API DEBUG: getById result: " . json_encode($result));
            sendResponse(200, $result);
            break;

        case 'kategori':
            // Get kategori untuk dropdown
            error_log("🔍 API DEBUG: Calling getKategori");
            $result = $model->getKategori();
            error_log("🔍 API DEBUG: getKategori result: " . json_encode($result));
            sendResponse(200, $result);
            break;

        default:
            // Default: return program list
            error_log("🔍 API DEBUG: Default case - calling getAllPrograms");
            $result = $model->getAllPrograms();
            error_log("🔍 API DEBUG: Default getAllPrograms result: " . json_encode($result));
            sendResponse(200, $result);
    }
}

/**
 * Handle POST requests (Create)
 */
function handlePost($model, $action, $id) {
    $input = json_decode(file_get_contents('php://input'), true);

    // For toggle actions, input can be empty
    $allowEmptyInput = in_array($action, ['toggle-beranda', 'toggle-status']);

    if (!$input && !$allowEmptyInput) {
        sendResponse(400, [
            'success' => false,
            'message' => 'Data input tidak valid'
        ]);
        return;
    }

    switch ($action) {
        case 'create':
            // Validate required fields
            $required = ['judul', 'deskripsi', 'target_nominal'];
            foreach ($required as $field) {
                if (empty($input[$field])) {
                    sendResponse(400, [
                        'success' => false,
                        'message' => "Field {$field} diperlukan"
                    ]);
                    return;
                }
            }

            $result = $model->createProgram($input);
            $statusCode = $result['success'] ? 201 : 400;
            sendResponse($statusCode, $result);
            break;

        case 'toggle-beranda':
            if (!$id) {
                sendResponse(400, [
                    'success' => false,
                    'message' => 'ID program diperlukan'
                ]);
                return;
            }

            $result = $model->toggleBeranda($id);
            sendResponse(200, $result);
            break;

        case 'toggle-status':
            if (!$id) {
                sendResponse(400, [
                    'success' => false,
                    'message' => 'ID program diperlukan'
                ]);
                return;
            }

            $newStatus = $input['status'] ?? null;
            $result = $model->toggleStatus($id, $newStatus);
            sendResponse(200, $result);
            break;

        case 'update-progress':
            // Bulk update progress semua program
            $result = $model->updateAllProgress();
            sendResponse(200, $result);
            break;

        default:
            sendResponse(400, [
                'success' => false,
                'message' => 'Action tidak valid'
            ]);
    }
}

/**
 * Handle PUT requests (Update)
 */
function handlePut($model, $action, $id) {
    if (!$id) {
        sendResponse(400, [
            'success' => false,
            'message' => 'ID program diperlukan'
        ]);
        return;
    }

    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        sendResponse(400, [
            'success' => false,
            'message' => 'Data input tidak valid'
        ]);
        return;
    }

    $result = $model->updateProgram($id, $input);
    sendResponse(200, $result);
}

/**
 * Handle DELETE requests
 */
function handleDelete($model, $id) {
    if (!$id) {
        sendResponse(400, [
            'success' => false,
            'message' => 'ID program diperlukan'
        ]);
        return;
    }

    $result = $model->deleteProgram($id);
    sendResponse(200, $result);
}

/**
 * Send JSON response
 */
function sendResponse($statusCode, $data) {
    http_response_code($statusCode);

    // Add timestamp dan request info
    $response = array_merge($data, [
        'timestamp' => date('Y-m-d H:i:s'),
        'request_id' => uniqid('req_', true)
    ]);

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

/**
 * Security helper - validate API access
 */
function validateApiAccess($apiKey) {
    // For now, basic validation
    // Nanti bisa ditambahkan session check, role check, etc.
    return true;
}

/**
 * Log API access untuk audit
 */
function logApiAccess($method, $action, $id, $success) {
    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'method' => $method,
        'action' => $action,
        'id' => $id,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'success' => $success
    ];

    // Write to log file
    $logFile = __DIR__ . '/../../logs/api_admin_program.log';
    $logDir = dirname($logFile);

    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    file_put_contents($logFile, json_encode($logData) . "\n", FILE_APPEND | LOCK_EX);
}
?>
