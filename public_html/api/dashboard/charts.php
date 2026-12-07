<?php
// Admin Dashboard Charts API
// URL: /api/dashboard/charts.php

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

    // Support both legacy months and new period filter (+ adaptive granularity)
    $period = isset($_GET['period']) ? trim($_GET['period']) : '';
    $months = isset($_GET['months']) ? (int)$_GET['months'] : 0;
    $requestedGranularity = isset($_GET['granularity']) ? trim($_GET['granularity']) : 'auto'; // auto|hour|day|week|month|bimonth|quarter
    $maxPoints = isset($_GET['max_points']) ? (int)$_GET['max_points'] : 0;

    // Determine range and effective granularity (Option B)
    $granularity = 'month'; // effective
    $intervalSpec = '-12 months';
    if ($period) {
        switch ($period) {
            case '1d':
                $intervalSpec = '-1 day';
                $granularity = ($requestedGranularity !== 'auto') ? $requestedGranularity : 'hour';
                break;
            case '1w':
                $intervalSpec = '-7 days';
                $granularity = ($requestedGranularity !== 'auto') ? $requestedGranularity : 'day';
                break;
            case '1m':
                $intervalSpec = '-1 month';
                $granularity = ($requestedGranularity !== 'auto') ? $requestedGranularity : 'week';
                break;
            case '3m':
                $intervalSpec = '-3 months';
                $granularity = ($requestedGranularity !== 'auto') ? $requestedGranularity : 'month'; // 3 points
                break;
            case '6m':
                $intervalSpec = '-6 months';
                $granularity = ($requestedGranularity !== 'auto') ? $requestedGranularity : 'month';
                break;
            case '12m':
            default:
                $intervalSpec = '-12 months';
                if ($requestedGranularity !== 'auto') {
                    $granularity = $requestedGranularity;
                } else {
                    // Default month (12 points), fallback to bimonth (6 points) if maxPoints too small
                    if ($maxPoints > 0 && $maxPoints < 10) {
                        $granularity = 'bimonth';
                    } else {
                        $granularity = 'month';
                    }
                }
                break;
        }
    } else {
        // Legacy fallback: months=6 or 12
        if ($months !== 6 && $months !== 12) { $months = 12; }
        $granularity = 'month';
        $intervalSpec = '-' . $months . ' months';
    }

    $result = [
        'donasi_bulanan' => [],
        'program_distribusi' => []
    ];

    // Hitung tanggal mulai (menghindari parameter binding di INTERVAL)
    $dt = new DateTime('now', new DateTimeZone('UTC'));
    // Normalize start to beginning of day/month
    if ($granularity === 'day' || $granularity === 'hour') {
        $dt->setTime(0, 0, 0);
    } else {
        $dt->modify('first day of this month');
        $dt->setTime(0, 0, 0);
    }
    $startDate = $dt->modify($intervalSpec)->format('Y-m-d H:i:s');

    // Donasi agregasi berdasarkan granularity
    if (in_array($granularity, ['hour','day','month'], true)) {
        if ($granularity === 'hour') {
            $dateExpr = "DATE_FORMAT(tanggal_dibuat, '%Y-%m-%d %H:00')";
            $orderAlias = 'yh';
        } elseif ($granularity === 'day') {
            $dateExpr = "DATE_FORMAT(tanggal_dibuat, '%Y-%m-%d')";
            $orderAlias = 'yd';
        } else { // month
            $dateExpr = "DATE_FORMAT(tanggal_dibuat, '%Y-%m')";
            $orderAlias = 'ym';
        }

        $sql = "SELECT {$dateExpr} AS {$orderAlias},
                        COALESCE(SUM(nominal_donasi),0) AS amount,
                        COUNT(*) AS count
                 FROM donasi
                 WHERE status_donasi='berhasil'
                   AND tanggal_dibuat >= :startDate
                 GROUP BY {$dateExpr}
                 ORDER BY {$orderAlias} DESC";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':startDate', $startDate, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = array_reverse($rows);

        // Format friendly labels
        foreach ($rows as $r) {
            $labelRaw = isset($r['ym']) ? $r['ym'] : (isset($r['yd']) ? $r['yd'] : (isset($r['yh']) ? $r['yh'] : ''));
            $label = $labelRaw;
            if ($granularity === 'hour') {
                $label = date('H:00', strtotime($labelRaw));
            } elseif ($granularity === 'day') {
                $label = date('d M', strtotime($labelRaw));
            } elseif ($granularity === 'month') {
                $label = date('M Y', strtotime($labelRaw . '-01'));
            }
            $result['donasi_bulanan'][] = [
                'month' => $label,
                'amount' => (int)$r['amount'],
                'count' => (int)$r['count']
            ];
        }
    } elseif ($granularity === 'week') {
        // Ambil 4 minggu terakhir (YEARWEEK ISO mode 3)
        $sql = "SELECT YEARWEEK(tanggal_dibuat,3) AS yw,
                       COALESCE(SUM(nominal_donasi),0) AS amount,
                       COUNT(*) AS count
                FROM donasi
                WHERE status_donasi='berhasil'
                  AND tanggal_dibuat >= :startDate
                GROUP BY YEARWEEK(tanggal_dibuat,3)
                ORDER BY yw DESC
                LIMIT 4";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':startDate', $startDate, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rows = array_reverse($rows);
        $weekIndex = 1;
        foreach ($rows as $r) {
            $result['donasi_bulanan'][] = [
                'month' => 'Minggu ke-' . $weekIndex++,
                'amount' => (int)$r['amount'],
                'count' => (int)$r['count']
            ];
        }
    } elseif ($granularity === 'bimonth') {
        // Ambil 12 bulan terakhir, lalu gabungkan per 2 bulan menjadi 6 titik
        $sql = "SELECT DATE_FORMAT(tanggal_dibuat, '%Y-%m') AS ym,
                       COALESCE(SUM(nominal_donasi),0) AS amount,
                       COUNT(*) AS count
                FROM donasi
                WHERE status_donasi='berhasil'
                  AND tanggal_dibuat >= :startDate
                GROUP BY DATE_FORMAT(tanggal_dibuat, '%Y-%m')
                ORDER BY ym DESC
                LIMIT 12";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':startDate', $startDate, PDO::PARAM_STR);
        $stmt->execute();
        $monthsData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $monthsData = array_reverse($monthsData); // oldest -> newest

        // Build 6 bi-month buckets
        $pairs = [];
        for ($i = 0; $i < count($monthsData); $i += 2) {
            $a = $monthsData[$i] ?? null;
            $b = $monthsData[$i+1] ?? null;
            if (!$a) continue;
            $amount = (int)($a['amount'] ?? 0) + (int)($b['amount'] ?? 0);
            $count = (int)($a['count'] ?? 0) + (int)($b['count'] ?? 0);
            $label = '';
            if ($a && $b) {
                $label = date('M', strtotime($a['ym'] . '-01')) . '–' . date('M', strtotime($b['ym'] . '-01')) . ' ' . date('Y', strtotime($b['ym'] . '-01'));
            } else {
                $label = date('M Y', strtotime(($a['ym'] ?? $b['ym']) . '-01'));
            }
            $pairs[] = [
                'label' => $label,
                'amount' => $amount,
                'count' => $count
            ];
        }
        foreach ($pairs as $p) {
            $result['donasi_bulanan'][] = [
                'month' => $p['label'],
                'amount' => (int)$p['amount'],
                'count' => (int)$p['count']
            ];
        }
    } else {
        // Fallback: treat as month
        $dateExpr = "DATE_FORMAT(tanggal_dibuat, '%Y-%m')";
        $sql = "SELECT {$dateExpr} AS ym, COALESCE(SUM(nominal_donasi),0) AS amount, COUNT(*) AS count
                FROM donasi WHERE status_donasi='berhasil' AND tanggal_dibuat >= :startDate
                GROUP BY {$dateExpr} ORDER BY ym DESC";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':startDate', $startDate, PDO::PARAM_STR);
        $stmt->execute();
        $rows = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
        foreach ($rows as $r) {
            $result['donasi_bulanan'][] = [
                'month' => date('M Y', strtotime($r['ym'] . '-01')),
                'amount' => (int)$r['amount'],
                'count' => (int)$r['count']
            ];
        }
    }

    // Distribusi program per kategori (total terkumpul) - join ke tabel kategori
    $sql = "SELECT COALESCE(k.nama_kategori, 'Lainnya') AS kategori,
                   COALESCE(SUM(d.nominal_donasi),0) AS amount
            FROM program_donasi pd
            LEFT JOIN kategori k ON k.id = pd.kategori_id
            LEFT JOIN donasi d ON d.program_donasi_id = pd.id AND d.status_donasi='berhasil'
            GROUP BY COALESCE(k.nama_kategori, 'Lainnya')
            ORDER BY amount DESC";
    foreach ($db->query($sql) as $row) {
        $result['program_distribusi'][] = [
            'kategori' => $row['kategori'],
            'amount' => (int)$row['amount']
        ];
    }

    json_response(['success' => true, 'data' => $result]);

} catch (Throwable $e) {
    error_log('dashboard/charts error: ' . $e->getMessage());
    $resp = ['success' => false, 'error' => 'Internal Server Error'];
    if (isset($_GET['debug']) && $_GET['debug'] == '1') {
        $resp['detail'] = $e->getMessage();
    }
    json_response($resp, 500);
}
?>
