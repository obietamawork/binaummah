<?php
// Dokumentasi List API (publik - read-only)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/DokumentasiModel.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }

    $model = new DokumentasiModel();
    $page = (int)($_GET['page'] ?? 1);
    $limit = (int)($_GET['limit'] ?? 10);
    $filters = [
        'search' => trim($_GET['search'] ?? ''),
        'status' => $_GET['status'] ?? 'all', // Default tampilkan semua untuk admin
        'kategori_id' => $_GET['kategori'] ?? '',
        'featured' => isset($_GET['featured']) ? (int)$_GET['featured'] : null,
        // Allow filter by related program
        'program_donasi_id' => isset($_GET['program_donasi_id'])
            ? (int)$_GET['program_donasi_id']
            : (isset($_GET['program_id']) ? (int)$_GET['program_id'] : null),
    ];
    
    $res = $model->list($filters, max(1,$page), max(1,$limit));
    
    if (!empty($res['success'])) {
        echo json_encode($res);
    } else {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $res['message'] ?? 'Gagal mengambil data',
            'error' => $res['error'] ?? null
        ]);
    }
} catch (Exception $e) {
    error_log('dokumentasi/list error: '.$e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage()
    ]);
}

