<?php
// Admin Dashboard Stats API
// URL: /api/dashboard/stats.php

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

    // Total donasi berhasil
    $stmt = $db->query("SELECT COALESCE(SUM(nominal_donasi),0) FROM donasi WHERE status_donasi='berhasil'");
    $totalDonasi = (int)$stmt->fetchColumn();

    // Total donatur unik berdasarkan nomor_whatsapp dinormalisasi
    $stmt = $db->query("SELECT COUNT(DISTINCT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')',''))
                      FROM donasi WHERE status_donasi='berhasil' AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp)<>''");
    $totalDonatur = (int)$stmt->fetchColumn();

    // Program aktif
    $stmt = $db->query("SELECT COUNT(*) FROM program_donasi WHERE status='aktif'");
    $programAktif = (int)$stmt->fetchColumn();

    // Total program (untuk progress program aktif)
    $stmt = $db->query("SELECT COUNT(*) FROM program_donasi");
    $totalProgram = (int)$stmt->fetchColumn();

    // Total transaksi berhasil
    $stmt = $db->query("SELECT COUNT(*) FROM donasi WHERE status_donasi='berhasil'");
    $totalTransaksi = (int)$stmt->fetchColumn();

    // Total transaksi pada program donasi yang statusnya aktif (semua waktu)
    $sqlActiveTx = "SELECT COUNT(*)
                    FROM donasi d
                    INNER JOIN program_donasi pd ON pd.id = d.program_donasi_id
                    WHERE d.status_donasi='berhasil' AND pd.status='aktif'";
    $stmt = $db->query($sqlActiveTx);
    $activeProgramTransactions = (int)$stmt->fetchColumn();

    // Pending verifikasi (status menunggu)
    $stmt = $db->query("SELECT COUNT(*) FROM donasi WHERE status_donasi='menunggu'");
    $pendingVerifikasi = (int)$stmt->fetchColumn();

    // Growth month-over-month (donasi & donatur)
    $thisMonth = date('Y-m');
    $lastMonth = date('Y-m', strtotime('-1 month'));
    $stmt = $db->prepare("SELECT COALESCE(SUM(nominal_donasi),0) FROM donasi WHERE status_donasi='berhasil' AND DATE_FORMAT(tanggal_dibuat,'%Y-%m')=?");
    $stmt->execute([$thisMonth]);
    $thisAmt = (int)$stmt->fetchColumn();
    $stmt->execute([$lastMonth]);
    $lastAmt = (int)$stmt->fetchColumn();
    $donasiGrowth = ($lastAmt > 0) ? sprintf('%+d%%', (int)round((($thisAmt - $lastAmt) / $lastAmt) * 100)) : '+0%';

    // Donatur baru: jumlah donor unik (by WA dinormalisasi) yang FIRST successful donation-nya terjadi bulan ini
    // Gunakan waktu verifikasi jika tersedia agar konsisten dengan publik
    $sqlNewDonors = "SELECT COUNT(*) FROM (
                        SELECT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','') AS wa_norm,
                               MIN(COALESCE(tanggal_verifikasi, tanggal_dibuat)) AS first_success
                        FROM donasi
                        WHERE status_donasi='berhasil' AND nomor_whatsapp IS NOT NULL AND TRIM(nomor_whatsapp)<>''
                        GROUP BY wa_norm
                     ) t
                     WHERE DATE_FORMAT(first_success, '%Y-%m') = ?";
    $stmt = $db->prepare($sqlNewDonors);
    $stmt->execute([$thisMonth]);
    $newDonorsThisMonth = (int)$stmt->fetchColumn();
    // Growth label for donatur becomes textual: "+N donatur baru"
    $donaturGrowth = '+' . number_format($newDonorsThisMonth, 0, ',', '.') . ' donatur baru';

    // Growth transaksi (count berhasil bulan ini vs bulan lalu)
    $stmt = $db->prepare("SELECT COUNT(*) FROM donasi WHERE status_donasi='berhasil' AND DATE_FORMAT(tanggal_dibuat,'%Y-%m')=?");
    $stmt->execute([$thisMonth]);
    $thisTx = (int)$stmt->fetchColumn();
    $stmt->execute([$lastMonth]);
    $lastTx = (int)$stmt->fetchColumn();
    $transaksiGrowth = ($lastTx > 0) ? sprintf('%+d%%', (int)round((($thisTx - $lastTx) / $lastTx) * 100)) : '+0%';

    // Progress metrics (0..100)
    // - donasi: total donasi berhasil (all time) dibanding total target nominal dari program aktif
    $stmt = $db->query("SELECT COALESCE(SUM(target_nominal),0) FROM program_donasi WHERE status='aktif'");
    $sumTargetAktif = (int)$stmt->fetchColumn();
    // gunakan total donasi bulan ini untuk progress bulanan
    $progressDonasi = ($sumTargetAktif > 0) ? min(100, (int)round(($thisAmt / $sumTargetAktif) * 100)) : 0;
    // - transaksi: transaksi berhasil bulan ini dibanding bulan lalu
    $progressTransaksi = ($lastTx > 0) ? min(100, (int)round(($thisTx / max(1, $lastTx)) * 100)) : 0;
    // - program_aktif: completion rate = (program aktif yang selesai / total program aktif) * 100
    //   program selesai: total donasi berhasil pada program >= target_nominal program
    $sqlCompleted = "SELECT COUNT(*)
                     FROM program_donasi pd
                     LEFT JOIN (
                        SELECT program_donasi_id, COALESCE(SUM(nominal_donasi),0) AS terkumpul
                        FROM donasi WHERE status_donasi='berhasil'
                        GROUP BY program_donasi_id
                     ) s ON s.program_donasi_id = pd.id
                     WHERE pd.status='aktif' AND COALESCE(s.terkumpul,0) >= COALESCE(pd.target_nominal,0) AND COALESCE(pd.target_nominal,0) > 0";
    $stmt = $db->query($sqlCompleted);
    $completedActive = (int)$stmt->fetchColumn();
    $progressProgramAktif = ($programAktif > 0) ? min(100, (int)round(($completedActive / $programAktif) * 100)) : 0;

    json_response([
        'success' => true,
        'data' => [
            'total_donasi' => $totalDonasi,
            'total_donatur' => $totalDonatur,
            'program_aktif' => $programAktif,
            'total_transaksi' => $totalTransaksi,
            'pending_verifikasi' => $pendingVerifikasi,
            'growth' => [
                'donasi' => $donasiGrowth,
                'donatur' => $donaturGrowth,
                'transaksi' => $transaksiGrowth,
                // Untuk kartu Program Aktif, gunakan teks total transaksi pada program aktif
                'program' => $activeProgramTransactions . ' transaksi',
            ],
            'progress' => [
                'donasi' => $progressDonasi,
                'transaksi' => $progressTransaksi,
                'program_aktif' => $progressProgramAktif
            ],
            'timestamp' => time(),
        ]
    ]);

} catch (Throwable $e) {
    error_log('dashboard/stats error: ' . $e->getMessage());
    json_response(['success' => false, 'error' => 'Internal Server Error'], 500);
}
?>
