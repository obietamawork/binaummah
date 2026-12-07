<?php
// Admin Dashboard Lists API
// URL: /api/dashboard/list.php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/../../../application/config/Database.php';

function json_response($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();

    // Recent donations: kirim waktu asli dari DB (WIB) dan tentukan urutan berdasar status
    $sqlDonasi = "SELECT d.id,
                         d.nama_lengkap AS nama,
                         d.nominal_donasi AS amount,
                         d.tanggal_dibuat AS created_at,
                         d.tanggal_verifikasi AS verified_at,
                         d.tanggal_gagal AS rejected_at,
                         pd.judul AS program,
                         mp.nama_metode AS metode,
                         d.status_donasi AS status
                  FROM donasi d
                  LEFT JOIN program_donasi pd ON pd.id = d.program_donasi_id
                  LEFT JOIN metode_pembayaran mp ON mp.id = d.metode_pembayaran_id
                  WHERE d.status_donasi IN ('menunggu','berhasil')
                  ORDER BY CASE WHEN d.status_donasi = 'berhasil' THEN d.tanggal_verifikasi ELSE d.tanggal_dibuat END DESC
                  LIMIT 5";
    $donations = [];
    foreach ($db->query($sqlDonasi) as $row) {
        $donations[] = [
            'id' => (int)$row['id'],
            'nama' => $row['nama'] ?: 'Donatur',
            'amount' => (int)$row['amount'],
            'created_at' => $row['created_at'],
            'verified_at' => $row['verified_at'],
            'rejected_at' => $row['rejected_at'],
            'program' => $row['program'],
            'metode' => $row['metode'],
            'status' => $row['status']
        ];
    }

    // Recent programs (latest created, include progress) - gunakan waktu asli WIB dari DB
    $sqlPrograms = "SELECT pd.id,
                           pd.judul,
                           COALESCE(k.nama_kategori, 'Lainnya') AS kategori,
                           COALESCE(pd.target_nominal, 0) AS target_nominal,
                           COALESCE(pd.tanggal_dibuat, NOW()) AS dibuat_pada,
                           (SELECT COALESCE(SUM(nominal_donasi),0)
                            FROM donasi d
                            WHERE d.program_donasi_id = pd.id AND d.status_donasi='berhasil') AS terkumpul
                     FROM program_donasi pd
                     LEFT JOIN kategori k ON k.id = pd.kategori_id
                     ORDER BY COALESCE(pd.tanggal_dibuat, NOW()) DESC
                     LIMIT 5";
    $programs = [];
    foreach ($db->query($sqlPrograms) as $row) {
        $target = (int)($row['target_nominal'] ?? 0);
        $collected = (int)$row['terkumpul'];
        $percentage = $target > 0 ? round(($collected / $target) * 100) : 0;
        $programs[] = [
            'id' => (int)$row['id'],
            'judul' => $row['judul'],
            'kategori' => $row['kategori'] ?: 'Lainnya',
            'target' => $target,
            'terkumpul' => $collected,
            'progress' => $percentage,
            'created_at' => date('Y-m-d H:i:s', strtotime($row['dibuat_pada']))
        ];
    }

    // Last update timestamp berdasarkan waktu asli WIB dari DB
    $stmtLast = $db->query("SELECT MAX(CASE WHEN status_donasi='berhasil'
                                             THEN tanggal_verifikasi
                                             ELSE tanggal_dibuat END) AS last_update
                             FROM donasi");
    $lastUpdateRaw = $stmtLast->fetchColumn();
    $lastUpdate = $lastUpdateRaw ?: null;

    json_response(['success' => true, 'data' => [
        'recent_donations' => $donations,
        'recent_programs' => $programs,
        'last_update' => $lastUpdate
    ]]);

} catch (Throwable $e) {
    error_log('dashboard/list error: ' . $e->getMessage());
    $resp = ['success' => false, 'error' => 'Internal Server Error'];
    if (isset($_GET['debug']) && $_GET['debug'] == '1') {
        $resp['detail'] = $e->getMessage();
    }
    json_response($resp, 500);
}
?>
