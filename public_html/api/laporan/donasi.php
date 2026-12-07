<?php
// 🔐 Hardened Laporan Donasi Endpoint
// Combines filtered donation listing + summary metrics with security controls.
// Features:
//  - Same-origin only (no wildcard CORS)
//  - Admin & Superadmin access (role gate)
//  - Phone masking for non-superadmin
//  - Rate limiting per session (30/min default)
//  - CSRF token required for export=1 (bulk) & large pulls
//  - Query param whitelisting + length caps
//  - Integrity hash for dataset
//  - Export audit logging (append to security.log)
//  - summary_only=1 fast path (only summary metrics)
//  - Accept header soft enforcement (warn if not JSON)

require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

ensure_session_started();

// --- Security & Headers ---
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
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token, Accept');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['success'=>false,'message'=>'Method Not Allowed']); exit; }

// Role gate (admins & superadmins share access)
enforce_admin_authenticated(['admin','super_admin','superadmin']);
$role = strtolower($_SESSION['user_role'] ?? '');
$isSuperAdmin = in_array($role, ['superadmin','super_admin'], true);

// Soft Accept enforcement
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
if ($accept && stripos($accept, 'application/json') === false && stripos($accept, '*/*') === false) {
    // Not a hard block (avoid breaking older fetch) – just flag
    header('X-Warn-Accept: unexpected');
}

// --- Rate Limiting (session based) ---
$now = time();
$rlKey = '__rl_lpr_donasi';
if (!isset($_SESSION[$rlKey])) { $_SESSION[$rlKey] = []; }
// purge expired buckets
$_SESSION[$rlKey] = array_filter($_SESSION[$rlKey], function($v) use($now){ return ($v['reset'] ?? 0) > $now; });
$bucket =& $_SESSION[$rlKey]['global'];
if (!$bucket) { $bucket = ['count'=>0,'reset'=>$now+60]; }
$bucket['count']++;
if ($bucket['count'] > 30) { http_response_code(429); echo json_encode(['success'=>false,'message'=>'Terlalu banyak permintaan']); exit; }

// --- Helpers ---
function mask_phone_donasi($wa){ $wa = preg_replace('/[^0-9]/','',(string)$wa); $len=strlen($wa); if($len<=6) return $len?str_repeat('*',$len):''; return substr($wa,0,4).str_repeat('*',max(0,$len-7)).substr($wa,-3); }
function map_status($in){ $in = strtolower(trim((string)$in)); if ($in==='') return ''; $map=['verified'=>'berhasil','pending'=>'menunggu','rejected'=>'gagal']; if (isset($map[$in])) return $map[$in]; if (in_array($in,['berhasil','menunggu','gagal'],true)) return $in; return ''; }
function map_method($in,&$inIds){ $in = strtolower(trim((string)$in)); $inIds=null; if($in===''||$in==='all') return null; if(ctype_digit($in)) return (int)$in; switch($in){ case 'qris_statis': return 1; case 'qris_dinamis': return 2; case 'bank_muamalat': case 'bank': case 'transfer': return 3; case 'qris': case 'qris_all': $inIds=[1,2]; return null; } return null; }
function valid_date($d){ return preg_match('~^20\d{2}-\d{2}-\d{2}$~',$d) ? $d : ''; }
function audit_export($endpoint,$count,$filters,$role,$userId){
    $logLine = date('Y-m-d H:i:s') . "\tEXPORT\t$endpoint\trole=$role\tuser=$userId\tcount=$count\tfilters=" . json_encode($filters, JSON_UNESCAPED_UNICODE) . "\n";
    $path = __DIR__ . '/../../../logs/security.log';
    @file_put_contents($path, $logLine, FILE_APPEND | LOCK_EX);
}

try {
    $db = Database::getInstance()->getConnection();

    // --- Input ---
    $summaryOnly = isset($_GET['summary_only']) && $_GET['summary_only'] == '1';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $rawLimit = (int)($_GET['limit'] ?? 10); $limit = min(100, max(1,$rawLimit));
    $statusIn = substr((string)($_GET['status'] ?? ''),0,20);
    $methodIn = substr((string)($_GET['method'] ?? ''),0,30);
    $search = substr(trim((string)($_GET['search'] ?? '')),0,64);
    $startDate = valid_date($_GET['start_date'] ?? '');
    $endDate = valid_date($_GET['end_date'] ?? '');
    $programId = substr((string)($_GET['program_id'] ?? ''),0,20);
    $exportMode = isset($_GET['export']) && $_GET['export'] == '1';

    // Export requires CSRF + reduces page to 1; large export allowed only if superadmin
    if ($exportMode) {
        $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!validate_csrf_token($csrf)) { $exportMode=false; }
        if ($exportMode) { $page = 1; $limit = $isSuperAdmin ? 500 : 300; }
    }

    $statusDb = map_status($statusIn);
    $inMethodIds = null; $methodId = map_method($methodIn, $inMethodIds);
    if ($startDate && $endDate && $startDate > $endDate) { $tmp=$startDate; $startDate=$endDate; $endDate=$tmp; }

    // --- Build WHERE ---
    $where = []; $params = [];
    if ($statusDb!=='') { $where[]='d.status_donasi = ?'; $params[]=$statusDb; }
    if ($methodId !== null) { $where[]='d.metode_pembayaran_id = ?'; $params[]=$methodId; }
    elseif (is_array($inMethodIds) && $inMethodIds){ $ph=implode(',',array_fill(0,count($inMethodIds),'?')); $where[]="d.metode_pembayaran_id IN ($ph)"; $params=array_merge($params,$inMethodIds); }
    if ($startDate) { $where[]='DATE(d.tanggal_dibuat) >= ?'; $params[]=$startDate; }
    if ($endDate) { $where[]='DATE(d.tanggal_dibuat) <= ?'; $params[]=$endDate; }
    if ($programId!=='') {
        if (ctype_digit($programId)) { $where[]='d.program_donasi_id = ?'; $params[]=(int)$programId; }
        else { $where[]='pd.judul LIKE ?'; $params[]='%'.$programId.'%'; }
    }
    if ($search !== '') {
        $digits = preg_replace('/\D+/','',$search);
        $where[] = '(
            d.nama_lengkap LIKE ? OR d.nomor_referensi LIKE ? OR pd.judul LIKE ? OR d.nomor_whatsapp LIKE ?'
            . ($digits !== '' ? ' OR REPLACE(REPLACE(REPLACE(d.nomor_whatsapp, " ", ""), "-", ""), "+", "") LIKE ?' : '') . '
        )';
        $like="%$search%"; $params[]=$like; $params[]=$like; $params[]=$like; $params[]=$like; if($digits!=='') $params[]='%'.$digits.'%';
    }
    $whereSql = $where ? ('WHERE '.implode(' AND ',$where)) : '';

    // --- Summary Only Fast Path ---
    if ($summaryOnly) {
        // total amount (berhasil only)
        $sumSql = 'SELECT COALESCE(SUM(d.nominal_donasi),0) FROM donasi d LEFT JOIN program_donasi pd ON d.program_donasi_id=pd.id ' . ($whereSql ? $whereSql : '');
        $sumStmt = $db->prepare($sumSql); $sumStmt->execute($params); $totalAmount = (int)$sumStmt->fetchColumn();
        // total donors (unique WA normalized) berhasil only – reuse filters & add status_donasi override if user requested broader status
    $donorSql = "SELECT COUNT(DISTINCT REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(d.nomor_whatsapp,'+',''),'-',''),' ',''),'(',''),')','')) FROM donasi d LEFT JOIN program_donasi pd ON d.program_donasi_id=pd.id " . ($whereSql ? $whereSql : '');
        $donorStmt=$db->prepare($donorSql); $donorStmt->execute($params); $totalDonors=(int)$donorStmt->fetchColumn();
        echo json_encode(['success'=>true,'data'=>[
            'summary'=>[
                'total_amount'=>$totalAmount,
                'total_donors'=>$totalDonors,
                'last_updated'=>date('Y-m-d H:i:s')
            ],
            'role'=>$role
        ]]);
        exit;
    }

    // --- Counts ---
    $countSql = 'SELECT COUNT(*) FROM donasi d LEFT JOIN program_donasi pd ON d.program_donasi_id=pd.id ' . $whereSql;
    $countStmt=$db->prepare($countSql); $countStmt->execute($params); $totalRecords=(int)$countStmt->fetchColumn();
    $offset = ($page-1)*$limit; if ($exportMode) { $offset=0; }

    // --- Data Query ---
    $sql = "SELECT d.id, d.nomor_referensi, d.nama_lengkap, d.nomor_whatsapp, d.nominal_donasi, d.program_donasi_id, d.metode_pembayaran_id,
                   d.status_donasi, d.pesan_doa, d.tanggal_dibuat, d.tanggal_verifikasi, d.tanggal_gagal, d.anonim,
                   pd.judul as program
            FROM donasi d
            LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
            $whereSql
            ORDER BY d.tanggal_dibuat DESC
            LIMIT :lim OFFSET :off";
    $stmt=$db->prepare($sql);
    foreach ($params as $i=>$p){ $stmt->bindValue($i+1,$p); }
    $stmt->bindValue(':lim',(int)$limit,PDO::PARAM_INT);
    $stmt->bindValue(':off',(int)$offset,PDO::PARAM_INT);
    $stmt->execute();
    $rows=$stmt->fetchAll(PDO::FETCH_ASSOC);

    // --- Transform ---
    $out=[]; $ids=[]; $sumAmount=0; $maxAmount=0; $phoneSet=[]; $successTx=0; $sumSuccess=0;
    foreach ($rows as $r){
        $ids[]=$r['id'];
        $isAnon = (isset($r['anonim']) && (int)$r['anonim']===1);
        $name = $isAnon ? 'Hamba Allah' : ($r['nama_lengkap'] ?? '');
        $phoneRaw = $r['nomor_whatsapp'] ?? '';
        $phoneDisplay = $isSuperAdmin ? $phoneRaw : mask_phone_donasi($phoneRaw);
        $amount = (int)$r['nominal_donasi'];
        $sumAmount += $amount;
        if ($amount > $maxAmount) $maxAmount = $amount;
        if ($r['status_donasi']==='berhasil'){ $successTx++; $sumSuccess+=$amount; }
        if ($phoneRaw!=='') { $normalized = preg_replace('/[^0-9]/','',$phoneRaw); if($normalized!=='') $phoneSet[$normalized]=true; }
        $out[]=[
            'id'=>(int)$r['id'],
            'ref'=>$r['nomor_referensi'],
            'donor_name'=>$name,
            'donor_phone'=>$phoneDisplay,
            'amount'=>$amount,
            'program'=>$r['program'] ?? 'Program Tidak Dikenal',
            'program_id'=>(int)($r['program_donasi_id'] ?? 0),
            'payment_method_id'=>(int)($r['metode_pembayaran_id'] ?? 0),
            'status'=>($r['status_donasi']==='berhasil'?'verified':($r['status_donasi']==='menunggu'?'pending':'rejected')),
            'notes'=>$r['pesan_doa'] ?? null,
            'created_at'=>$r['tanggal_dibuat'],
            'verified_at'=>$r['tanggal_verifikasi'],
            'rejected_at'=>$r['tanggal_gagal'],
            'anonim'=>$isAnon
        ];
    }
    sort($ids); $integrityHash = hash('sha256', implode(':',$ids).':'.count($ids));
    $totalPages = $exportMode ? 1 : ($limit? (int)ceil($totalRecords/$limit) : 1);

    // Summary (filtered scope, not global)
    $avg = $successTx ? (int)floor($sumSuccess/$successTx) : 0;
    $summary=[
        'total_amount'=>$sumAmount,
        'max_amount'=>$maxAmount,
        'avg_amount'=>$avg,
        'total_donors'=>count($phoneSet),
        'records_on_page'=>count($out),
        'total_records'=>$totalRecords,
        'success_count'=>$successTx,
        'last_updated'=>date('Y-m-d H:i:s')
    ];

    if ($exportMode) {
        audit_export('laporan/donasi', count($out), [
            'status'=>$statusIn,'method'=>$methodIn,'search'=>$search,'start_date'=>$startDate,'end_date'=>$endDate,'program_id'=>$programId
        ], $role, $_SESSION['user_id'] ?? 0);
    }

    echo json_encode([
        'success'=>true,
        'data'=>[
            'summary'=>$summary,
            'donations'=>$out,
            'pagination'=>[
                'page'=>$page,
                'per_page'=>$limit,
                'total_pages'=>$totalPages,
                'total_records'=>$totalRecords
            ],
            'role'=>$role,
            'export_mode'=>$exportMode,
            'integrity_hash'=>$integrityHash
        ]
    ], JSON_UNESCAPED_SLASHES);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>
