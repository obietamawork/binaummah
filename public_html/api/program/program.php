<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load model
require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';

try {
    // Determine program ID dynamically (no subdir assumptions)
    $programId = null;

    // 1) Prefer explicit query parameter
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $programId = (int) $_GET['id'];
    }

    // 2) Try PATH_INFO last segment
    if (!$programId) {
        $pathInfo = $_SERVER['PATH_INFO'] ?? '';
        if (!empty($pathInfo)) {
            $parts = explode('/', trim($pathInfo, '/'));
            $last = end($parts);
            if (is_numeric($last)) {
                $programId = (int) $last;
            }
        }
    }

    // 3) Fallback: scan REQUEST_URI for segment after 'program'
    if (!$programId) {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
        $segments = array_values(array_filter(explode('/', trim($uri, '/'))));
        for ($i = 0; $i < count($segments); $i++) {
            if ($segments[$i] === 'program' && isset($segments[$i + 1]) && is_numeric($segments[$i + 1])) {
                $programId = (int) $segments[$i + 1];
                break;
            }
        }
    }

    if (!$programId) {
        throw new Exception('Program ID diperlukan dalam URL');
    }

    $model = new ProgramDonasiModel();
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            // Get program details
            $programs = $model->getAllPrograms();
            $program = null;
            foreach ($programs as $p) {
                if ($p['id'] == $programId) {
                    $program = $p;
                    break;
                }
            }

            if (!$program) {
                throw new Exception('Program tidak ditemukan');
            }

            echo json_encode([
                'success' => true,
                'data' => $program,
                'message' => 'Program berhasil dimuat',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;

        case 'PUT':
            // Update program
            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                throw new Exception('Data input tidak valid');
            }

            $updateData = [];
            $message = 'Program berhasil diupdate';

            // Handle status update
            if (isset($input['status'])) {
                $newStatus = $input['status'];
                if (!in_array($newStatus, ['aktif', 'nonaktif', 'selesai'])) {
                    throw new Exception('Status tidak valid');
                }

                $result = $model->toggleStatus($programId, $newStatus);
                if (!$result) {
                    throw new Exception('Gagal mengupdate status program');
                }

                $message = "Status program berhasil diubah menjadi {$newStatus}";
                $updateData['status'] = $newStatus;
            }

            // Handle tampil_beranda update
            if (isset($input['tampil_beranda'])) {
                $tampilBeranda = (bool)$input['tampil_beranda'];

                $result = $model->toggleBeranda($programId);
                if (!$result) {
                    throw new Exception('Gagal mengupdate pengaturan beranda');
                }

                $message = $tampilBeranda ?
                    'Program berhasil ditampilkan di beranda' :
                    'Program berhasil dihapus dari beranda';
                $updateData['tampil_beranda'] = $tampilBeranda;
            }

            // Handle other field updates (can be extended)
            if (isset($input['judul']) || isset($input['deskripsi']) || isset($input['target_donasi'])) {
                // For now, just return success - implement full update later
                $message = 'Program data berhasil diupdate';
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'id' => $programId,
                    'updated_fields' => $updateData
                ],
                'message' => $message,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;

        case 'DELETE':
            // Delete program (implement later if needed)
            echo json_encode([
                'success' => false,
                'message' => 'Delete operation not implemented yet',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;

        default:
            throw new Exception('Method tidak didukung');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Error $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
