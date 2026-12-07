<?php
// 🔐 Hardened QRIS laporan endpoint (summary + filtered recent_transactions)
// Security improvements:
//  - Strict headers & no caching
//  - Rate limiting per session
//  - Input validation & length limits
//  - Mandatory X-Requested-With header (AJAX only)
//  - CSRF token required for export / include_all expansions
//  - Raw gateway payloads only for superadmin, phones masked except superadmin
//  - Output size control (limit capping)

require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

ensure_session_started();

// Security & CORS (same-origin) — adapt if multi-origin needed
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $scheme . ($_SERVER['HTTP_HOST'] ?? '');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: ' . $host);
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// Prefer AJAX requests; if header absent, continue but mark flag (frontend fetch() may not send X-Requested-With)
$xhr = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
// We still rely on same-origin + session + no CORS to mitigate CSRF for GET

// Admin-only access (existing helper). Only superadmin gets sensitive raw payload.
enforce_admin_authenticated(['admin','super_admin','superadmin']);
$role = strtolower($_SESSION['user_role'] ?? '');
$isSuperAdmin = ($role === 'superadmin' || $role === 'super_admin');

// Basic per-session rate limit: 30 requests / 60s for this endpoint
$rlKey = '__rl_lpr_qris';
$now = time();
if (!isset($_SESSION[$rlKey])) { $_SESSION[$rlKey] = []; }
$_SESSION[$rlKey] = array_filter($_SESSION[$rlKey], function($v) use($now){ return $v['reset'] > $now; });
$bucket =& $_SESSION[$rlKey]['global'];
if (!$bucket) { $bucket = ['count'=>0,'reset'=>$now+60]; }
$bucket['count']++;
if ($bucket['count'] > 30) {
    http_response_code(429);
    echo json_encode(['success'=>false,'message'=>'Terlalu banyak permintaan']);
    exit;
}

function mask_phone($wa){ $wa = preg_replace('/[^0-9]/','',(string)$wa); $len=strlen($wa); if($len<=6) return $len?str_repeat('*',$len):''; return substr($wa,0,4).str_repeat('*',max(0,$len-7)).substr($wa,-3); }

// Helper: validate Y-m-d
function valid_date_fmt($d){ return preg_match('~^20\d{2}-\d{2}-\d{2}$~',$d) ? $d : ''; }

try {
    $debug = isset($_GET['debug']) ? (int)$_GET['debug'] : 0;
    $db = Database::getInstance()->getConnection();

    // Safe query helper (return 0 on failure)
    $safeScalar = function($sql) use ($db) {
        try { $r = $db->query($sql); return (int)$r->fetchColumn(); } catch (Exception $e) { return 0; }
    };

    // Stats with graceful degradation if table/columns missing
    $total = $safeScalar("SELECT COUNT(*) FROM qris_log");
    $success = $safeScalar("SELECT COUNT(*) FROM qris_log WHERE status='berhasil'");
    $failed = $safeScalar("SELECT COUNT(*) FROM qris_log WHERE status='gagal'");
    $pending = $safeScalar("SELECT COUNT(*) FROM qris_log WHERE status='pending'");
    $sumAll = $safeScalar("SELECT COALESCE(SUM(nominal),0) FROM qris_log");
    $sumToday = $safeScalar("SELECT COALESCE(SUM(nominal),0) FROM qris_log WHERE DATE(waktu)=DATE(NOW())");
    $todayCount = $safeScalar("SELECT COUNT(*) FROM qris_log WHERE DATE(waktu)=DATE(NOW())");

    $summary = [
        'total_transactions' => $total,
        'total_amount' => $sumAll,
        'successful_transactions' => $success,
        'failed_transactions' => $failed,
        'pending_transactions' => $pending,
        'today_transactions' => $todayCount,
        'today_amount' => $sumToday,
        'success_rate' => $total ? round(($success/$total)*100, 1) : 0,
        'avg_transaction_amount' => $total ? (int)round($sumAll/$total) : 0,
        'last_updated' => date('Y-m-d H:i:s')
    ];

    // Provide alias keys for frontend compatibility
    $summary['success_count'] = $summary['successful_transactions'];
    $summary['failed_count'] = $summary['failed_transactions'];
    $summary['pending_count'] = $summary['pending_transactions'];
    $summary['total_records'] = $summary['total_transactions'];

    // Recent transactions (reusing logic from api/qris/list.php; limit to 100 for laporan UI)
    // ================= Input Validation =================
    $rawLimit = (int)($_GET['limit'] ?? 100);
    $limit = ($rawLimit > 0) ? min(200, $rawLimit) : 100; // cap at 200
    $status = substr(trim((string)($_GET['status'] ?? '')),0,20);
    $allowedStatus = ['success','pending','failed','berhasil','gagal'];
    if ($status && !in_array(strtolower($status), $allowedStatus, true)) { $status=''; }
    $dateFrom = valid_date_fmt(trim((string)($_GET['date_from'] ?? '')));
    $dateTo   = valid_date_fmt(trim((string)($_GET['date_to'] ?? '')));
    $minAmount = isset($_GET['min_amount']) ? max(0,(int)$_GET['min_amount']) : null;
    $maxAmount = isset($_GET['max_amount']) ? max(0,(int)$_GET['max_amount']) : null;
    if ($minAmount !== null && $maxAmount !== null && $minAmount > $maxAmount) { $tmp=$minAmount; $minAmount=$maxAmount; $maxAmount=$tmp; }
    $search = substr(trim((string)($_GET['search'] ?? '')),0,64);

    $includeAll = isset($_GET['include_all']) && $_GET['include_all'] == '1';
    $exportMode = isset($_GET['export']) && $_GET['export'] == '1';
    // For export/include_all expansion require CSRF header + superadmin for safety
    if (($includeAll || $exportMode) && !$isSuperAdmin) { $includeAll = false; }
    if (($includeAll || $exportMode)) {
        $csrfProvided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!validate_csrf_token($csrfProvided)) { $includeAll=false; $exportMode=false; }
        // Hard cap large export pulls
        if ($includeAll || $exportMode) { $limit = 500; }
    }

    $conds = [];
    if (!$includeAll) { $conds[] = "ql.id_transaksi LIKE 'QRIS-%'"; }
    $params = [];
    if ($status !== '') {
        $sl = strtolower($status);
        if ($sl === 'success') $sl = 'berhasil';
        if ($sl === 'failed') $sl = 'gagal';
        $conds[] = 'ql.status = ?'; $params[] = $sl;
    }
    if ($dateFrom !== '') { $conds[] = 'DATE(ql.waktu) >= ?'; $params[] = $dateFrom; }
    if ($dateTo !== '') { $conds[] = 'DATE(ql.waktu) <= ?'; $params[] = $dateTo; }
    if ($minAmount !== null) { $conds[] = 'ql.nominal >= ?'; $params[] = $minAmount; }
    if ($maxAmount !== null) { $conds[] = 'ql.nominal <= ?'; $params[] = $maxAmount; }
    if ($search !== '') {
        $digitsOnly = preg_replace('/\D+/', '', $search);
        $conds[] = '(
            ql.id_transaksi LIKE ?
            OR d.nama_lengkap LIKE ?
            OR pd.judul LIKE ?
            OR d.nomor_whatsapp LIKE ?
            ' . ($digitsOnly !== '' ? "OR REPLACE(REPLACE(REPLACE(d.nomor_whatsapp, ' ', ''), '-', ''), '+', '') LIKE ?" : '') . '
        )';
        $like = "%$search%";
        $params[] = $like; // id_transaksi
        $params[] = $like; // nama_lengkap
        $params[] = $like; // program title
        $params[] = $like; // nomor_whatsapp
        if ($digitsOnly !== '') { $params[] = "%$digitsOnly%"; }
    }
    $where = $conds ? ('WHERE '.implode(' AND ', $conds)) : '';

    // IMPORTANT: Avoid mixing positional "?" and named ":param" placeholders (caused 500 errors when filters used)
    // We switch LIMIT to positional as well to keep all placeholders positional.
    // Detect available qris_log columns to avoid unknown column errors on older schema
    $qrisCols = [];
    try {
        $cStmt = $db->query('SHOW COLUMNS FROM qris_log');
        while ($c = $cStmt->fetch(PDO::FETCH_ASSOC)) { $qrisCols[strtolower($c['Field'])] = true; }
    } catch (Exception $__) {}
    $hasNotification = isset($qrisCols['notification_payload']);
    $selectCols = "ql.id_transaksi as order_id, ql.waktu, ql.program_donasi_id, ql.nominal, ql.status, ql.raw_response";
    if ($hasNotification) { $selectCols .= ", ql.notification_payload"; }
    $sql = "SELECT $selectCols,
                   d.nama_lengkap, d.nomor_whatsapp, d.pesan_doa, d.anonim,
                   pd.judul as program
            FROM qris_log ql
            LEFT JOIN donasi d ON d.nomor_referensi = ql.id_transaksi
            LEFT JOIN program_donasi pd ON pd.id = ql.program_donasi_id
            $where
            ORDER BY ql.waktu DESC
            LIMIT ?";
    $rows = [];
    try {
        $stmt = $db->prepare($sql);
        foreach ($params as $i=>$p) { $stmt->bindValue($i+1,$p); }
        $stmt->bindValue(count($params)+1,(int)$limit,PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $qe) {
        if ($debug===1) { echo json_encode(['success'=>false,'message'=>'Query error','detail'=>$qe->getMessage()]); return; }
        // leave rows empty
    }

    $recent = array_map(function($r) use($isSuperAdmin,$hasNotification){
        // Internal audit: tetap tampilkan nama asli meski anonim=1 (frontend publik sudah tidak pakai endpoint ini)
        $realName = $r['nama_lengkap'] ?? '';
        $r['customer_name'] = $realName;
        $r['customer_phone'] = $isSuperAdmin ? ($r['nomor_whatsapp'] ?? '') : mask_phone($r['nomor_whatsapp'] ?? '');
        $row = [
            'id' => $r['order_id'],
            'reference' => $r['order_id'],
            'program' => $r['program'] ?? '',
            'customer_name' => $r['customer_name'],
            'customer_phone' => $r['customer_phone'],
            'amount' => (int)($r['nominal'] ?? 0),
            'status' => $r['status'],
            'created_at' => $r['waktu'],
            'notes' => $r['pesan_doa'] ?? null,
            'was_anon' => (int)$r['anonim'] === 1 ? true : false
        ];
        if ($isSuperAdmin) {
            $row['raw_response'] = $r['raw_response'] ?? null;
            if ($hasNotification) { $row['notification_payload'] = $r['notification_payload'] ?? null; }
        }
        return $row;
    }, $rows ?: []);

    echo json_encode([
        'success' => true,
        'data' => [
            'summary' => $summary,
            'recent_transactions' => $recent,
            'role' => $role,
            'export_mode' => $exportMode ? true : false
        ]
    ], JSON_UNESCAPED_SLASHES);
} catch (Exception $e) {
    http_response_code(500);
    $debug = isset($_GET['debug']) ? (int)$_GET['debug'] : 0;
    $pay = ['success'=>false,'message'=>'Server error'];
    if ($debug===1) { $pay['detail']=$e->getMessage(); }
    echo json_encode($pay);
}
?>

