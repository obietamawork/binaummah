<?php
/**
 * API: Daftar Metode Pembayaran (aktif saja secara default)
 * GET /api/metode-pembayaran/list.php
 * Query:
 *   - status: optional, 'aktif' | 'nonaktif' | 'all' (default: 'aktif')
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method not allowed']); exit(); }

require_once '../../../application/config/Database.php';

try {
    $status = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : 'aktif';
    $allowed = ['aktif','nonaktif','all'];
    if (!in_array($status, $allowed, true)) { $status = 'aktif'; }

    $db = Database::getInstance()->getConnection();

    $sql = "SELECT id, nama_metode, kode, status, type_table, type_id, deskripsi, created_at, updated_at FROM metode_pembayaran WHERE 1=1";
    $params = [];
    if ($status !== 'all') {
        $sql .= " AND status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY FIELD(kode, 'qris_statis','qris_dinamis','bank_muamalat'), id";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => array_map(function($r){
            return [
                'id' => (int)$r['id'],
                'nama_metode' => $r['nama_metode'],
                'kode' => $r['kode'],
                'status' => $r['status'],
                'type_table' => $r['type_table'],
                'type_id' => $r['type_id'] !== null ? (int)$r['type_id'] : null,
                'deskripsi' => $r['deskripsi'],
                'created_at' => $r['created_at'],
                'updated_at' => $r['updated_at'],
            ];
        }, $rows),
        'count' => count($rows),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
