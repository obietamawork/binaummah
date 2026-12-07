<?php
// Suppress any PHP errors/warnings that might contaminate JSON output
error_reporting(E_ERROR);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Clean output buffer to prevent contaminated JSON
ob_clean();

// Load model
require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';
require_once __DIR__ . '/../../../application/config/Database.php';

try {
    $programId = $_GET['id'] ?? null;
    $slug = isset($_GET['slug']) ? trim($_GET['slug']) : null;

    // Resolve by slug if provided and id is not provided
    if ($slug && !$programId) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT id FROM program_donasi WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && isset($row['id'])) {
            $programId = $row['id'];
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Program tidak ditemukan',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            exit;
        }
    }

    if (!$programId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID program atau slug harus disediakan',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    // Initialize model and get program
    $model = new ProgramDonasiModel();
    $result = $model->getById($programId);

    if ($result['success'] && !empty($result['data'])) {
        $data = $result['data'];
        // Enrich data: include slug and image_url
        if (!isset($data['slug'])) {
            try {
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare('SELECT slug, gambar FROM program_donasi WHERE id = ? LIMIT 1');
                $stmt->execute([$programId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $data['slug'] = $row['slug'] ?? ($slug ?: null);
                    if (!empty($row['gambar'])) {
                        $img = $row['gambar'];
                        if (preg_match('~^https?://~i', $img)) {
                            $data['image_url'] = $img;
                        } else {
                            // If stored path already contains uploads base, preserve subfolder
                            $rel = (strpos($img, 'assets/uploads/program-donasi/') !== false)
                                ? '/' . ltrim($img, '/')
                                : '/assets/uploads/program-donasi/' . basename($img);
                            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                            // Derive project base path (directory before /api/...)
                            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/'); // e.g. /binaummah/public_html/api/program
                            $publicBase = preg_replace('~/(api|API)/.*$~', '', $scriptDir); // -> /binaummah/public_html
                            $data['image_url'] = rtrim($scheme . '://' . $host . $publicBase, '/') . $rel;
                        }
                    } else {
                        $data['image_url'] = null;
                    }
                }
            } catch (Exception $e) {
                // ignore enrichment failures silently
            }
        }

        // Load multi-images sidecar and attach as images array
        try {
            $sidecar = __DIR__ . '/../../assets/uploads/program-donasi/program-' . $programId . '.json';
            $images = [];
            if (file_exists($sidecar)) {
                $json = json_decode(@file_get_contents($sidecar), true);
                if (is_array($json) && isset($json["images"]) && is_array($json["images"])) {
                    $images = array_values(array_filter($json["images"], function($v){ return is_string($v) && $v !== ''; }));
                }
            } elseif (!empty($data['gambar'])) {
                // Fallback seed with legacy single image if no sidecar exists
                $images = [ $data['gambar'] ];
            }

            // Normalize to absolute URLs similar to image_url enrichment
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
            $publicBase = preg_replace('~/(api|API)/.*$~', '', $scriptDir);
            $normalized = [];
            foreach ($images as $img) {
                if (preg_match('~^https?://~i', $img)) {
                    $normalized[] = $img;
                } else {
                    // Preserve folder if already contains uploads base
                    $rel = (strpos($img, 'assets/uploads/program-donasi/') !== false)
                        ? '/' . ltrim($img, '/')
                        : '/assets/uploads/program-donasi/' . basename($img);
                    $normalized[] = rtrim($scheme . '://' . $host . $publicBase, '/') . $rel;
                }
            }
            $data['images'] = $normalized;
        } catch (Exception $e) {
            // non-fatal
        }

        echo json_encode([
            'success' => true,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s'),
            'request_id' => 'req_' . uniqid() . '.' . random_int(10000, 99999)
        ]);
        exit();
    } else {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Program tidak ditemukan',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

} catch (Exception $e) {
    error_log("Detail API Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan sistem',
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit();
}
?>
