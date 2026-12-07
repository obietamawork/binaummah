<?php
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../application/helpers/RateLimitHelper.php';
ensure_session_started();
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $scheme . ($_SERVER['HTTP_HOST'] ?? '');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");
header('Access-Control-Allow-Origin: ' . $host);
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-Requested-With, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if (!is_admin_authenticated(['admin','super_admin','superadmin'])) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Forbidden']); exit; }
if (!rate_limit_allow('legacy_program_list', 60, 60)) { http_response_code(429); echo json_encode(['success'=>false,'message'=>'Terlalu banyak permintaan']); exit; }
$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
try {
    // Include model for real DB-backed data (naik 3 level ke application/)
    $modelPath = __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/ProgramDonasiModel.php';
    if (!file_exists($modelPath)) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Server error: Model path not found',
            'expected_path' => $modelPath,
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    require_once $modelPath;

    // Read query params
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $limit = isset($_GET['limit']) ? max(1, (int)$_GET['limit']) : 10;
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $kategori = isset($_GET['kategori']) ? $_GET['kategori'] : 'all';
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $beranda = isset($_GET['beranda']) ? $_GET['beranda'] : 'all';
    $export = isset($_GET['export']) ? (int)$_GET['export'] : 0;
    // Optional date filters (YYYY-MM-DD)
    $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
    $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

    // If export mode, increase page size
    if ($export === 1) {
        if (!validate_csrf_token($csrfHeader)) { $export = 0; }
        $page = 1;
        $limit = max($limit, 10000);
    }

    // Build filters for model
    $filters = [];
    if ($status !== 'all' && $status !== '') {
        $filters['status'] = $status;
    }
    if ($kategori !== 'all' && $kategori !== '') {
        $filters['kategori_id'] = is_numeric($kategori) ? (int)$kategori : $kategori;
    }
    if ($search !== '') {
        $filters['search'] = $search;
    }
    if ($beranda !== 'all' && $beranda !== '') {
        $filters['tampil_beranda'] = in_array(strtolower((string)$beranda), ['1','true','ya','yes'], true) ? 1 : 0;
    }
    if (!empty($_GET['sort'])) {
        $filters['sort'] = $_GET['sort'];
        $filters['direction'] = (!empty($_GET['direction']) && strtolower($_GET['direction']) === 'asc') ? 'asc' : 'desc';
    }
    if ($startDate !== '') {
        $filters['start_date'] = $startDate;
    }
    if ($endDate !== '') {
        $filters['end_date'] = $endDate;
    }

    $model = new ProgramDonasiModel();
    $result = $model->getAllPrograms($filters, $page, $limit);

    echo json_encode($result);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
