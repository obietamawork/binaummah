<?php
// Kategori List API (for dokumentasi filters & modal)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/../../../application/config/Database.php';

function send($code, $data) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT); exit(); }

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        send(405, [ 'success' => false, 'message' => 'Method not allowed' ]);
    }
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    send(200, [ 'success' => true, 'data' => $rows ]);
} catch (Exception $e) {
    error_log('kategori/list error: '.$e->getMessage());
    send(500, [ 'success' => false, 'message' => 'Internal error', 'error' => $e->getMessage() ]);
}
