<?php
// Simple kategori endpoint (fallback) to avoid 404 on form page.
// If admin.php?action=kategori already provides categories, this file can remain as lightweight.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../application/config/Database.php';
try {
    $dbConf = new Database();
    $pdo = $dbConf->getConnection();
    $stmt = $pdo->query("SELECT id, nama_kategori FROM program_kategori WHERE status = 'aktif' ORDER BY nama_kategori ASC");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>$rows]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Gagal memuat kategori']);
}