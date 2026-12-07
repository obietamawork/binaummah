<?php
// Dokumentasi Detail API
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
    $model = new DokumentasiModel();
    $slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';
    if ($slug !== '') {
        $res = $model->detailBySlug($slug);
    } else {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) send(400, [ 'success' => false, 'message' => 'ID atau slug dokumentasi diperlukan' ]);
        $res = $model->detail($id);
    }
    if (!empty($res['success']) && isset($res['data']['youtube_url'])) {
        $raw = $res['data']['youtube_url'];
        if (is_string($raw) && strlen($raw) && $raw[0]=='[') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) { $res['data']['youtube_urls'] = $decoded; }
        } elseif (!empty($raw)) {
            $res['data']['youtube_urls'] = [$raw];
        }
    }
    $code = $res['success'] ? 200 : 404;
    send($code, $res);
} catch (Exception $e) {
    error_log('dokumentasi/detail error: '.$e->getMessage());
    send(500, [ 'success' => false, 'message' => 'Internal error', 'error' => $e->getMessage() ]);
}

function send($code, $data) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT); exit(); }

