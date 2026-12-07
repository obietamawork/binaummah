<?php
// Dokumentasi Stats API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/DokumentasiModel.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        send(405, [ 'success' => false, 'message' => 'Method not allowed' ]);
    }
    $filters = [
        'search' => trim($_GET['search'] ?? ''),
        'status' => $_GET['status'] ?? '',
        'kategori_id' => $_GET['kategori'] ?? '',
        'featured' => isset($_GET['featured']) ? (int)$_GET['featured'] : null,
    ];
    $model = new DokumentasiModel();
    $res = $model->stats($filters);
    send(200, $res);
} catch (Exception $e) {
    error_log('dokumentasi/stats error: '.$e->getMessage());
    send(500, [ 'success' => false, 'message' => 'Internal error', 'error' => $e->getMessage() ]);
}

function send($code, $data) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT); exit(); }

