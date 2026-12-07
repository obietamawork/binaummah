<?php
// Real QRIS list endpoint backed by qris_log + join donasi & program
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// Lindungi endpoint daftar QRIS untuk admin saja (karena memuat data sensitif)
enforce_admin_authenticated(['admin','super_admin','superadmin']);

function mask_phone($wa){ $wa = preg_replace('/[^0-9]/','',(string)$wa); $len=strlen($wa); if($len<=6) return $len?str_repeat('*',$len):''; return substr($wa,0,4).str_repeat('*',max(0,$len-7)).substr($wa,-3); }

try {
    $db = Database::getInstance()->getConnection();

    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(100, max(1, (int)($_GET['limit'] ?? 10)));
    $offset = ($page-1)*$limit;
    $status = trim((string)($_GET['status'] ?? ''));
    $search = trim((string)($_GET['search'] ?? ''));
    $dateFrom = trim((string)($_GET['date_from'] ?? ''));
    $dateTo   = trim((string)($_GET['date_to'] ?? ''));
    $minAmount = isset($_GET['min_amount']) ? (int)$_GET['min_amount'] : null;
    $maxAmount = isset($_GET['max_amount']) ? (int)$_GET['max_amount'] : null;

    $conds = [];
    // Restrict to QRIS transactions by default (prefix-based)
    $includeAll = isset($_GET['include_all']) && $_GET['include_all'] == '1';
    if (!$includeAll) {
        $conds[] = "ql.id_transaksi LIKE 'QRIS-%'";
    }
    $params = [];
    // Normalize status synonyms from UI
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

    $total = 0;
    $cnt = $db->prepare("SELECT COUNT(*) FROM qris_log ql $where");
    $cnt->execute($params);
    $total = (int)$cnt->fetchColumn();

    $sql = "SELECT ql.id_transaksi as order_id, ql.waktu, ql.program_donasi_id, ql.nominal, ql.status,
                   ql.raw_response, ql.notification_payload,
                   d.nama_lengkap, d.nomor_whatsapp, d.pesan_doa, d.anonim,
                   pd.judul as program
            FROM qris_log ql
            LEFT JOIN donasi d ON d.nomor_referensi = ql.id_transaksi
            LEFT JOIN program_donasi pd ON pd.id = ql.program_donasi_id
            $where
            ORDER BY ql.waktu DESC
            LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $isAdmin = is_admin_authenticated(['admin','super_admin','superadmin']);

    $data = array_map(function($r) use($isAdmin){
        $r['customer_name'] = $r['anonim'] ? 'Hamba Allah' : ($r['nama_lengkap'] ?? '');
        $r['customer_phone'] = $isAdmin ? ($r['nomor_whatsapp'] ?? '') : mask_phone($r['nomor_whatsapp'] ?? '');
        $r['program'] = $r['program'] ?? '';
        $r['amount'] = (int)($r['nominal'] ?? 0);
        $r['notes'] = $r['pesan_doa'] ?? null;
        // Keep essentials only
        $row = [
            'id' => $r['order_id'],
            'reference' => $r['order_id'],
            'program' => $r['program'],
            'customer_name' => $r['customer_name'],
            'customer_phone' => $r['customer_phone'],
            'amount' => $r['amount'],
            'status' => $r['status'],
            'created_at' => $r['waktu'],
            'notes' => $r['notes']
        ];
        // Only expose raw payloads to admins
        if ($isAdmin) {
            $row['raw_response'] = $r['raw_response'] ?? null;
            $row['notification_payload'] = $r['notification_payload'] ?? null;
        }
        return $row;
    }, $rows ?: []);

    echo json_encode([
        'success'=>true,
        'data'=>$data,
        'pagination'=>[
            'current_page'=>$page,
            'per_page'=>$limit,
            'total_items'=>$total,
            'total_pages'=>($limit? (int)ceil($total/$limit):1),
        ]
    ]);
} catch(Exception $e){
    http_response_code(500);
    echo json_encode(['success'=>false,'message'=>'Server error']);
}
?>
