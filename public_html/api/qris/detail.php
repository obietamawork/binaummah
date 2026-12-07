<?php
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// Hanya admin yang boleh mengakses detail transaksi lengkap
enforce_admin_authenticated(['admin','super_admin','superadmin']);

function mask_phone($wa){ $wa = preg_replace('/[^0-9]/','',(string)$wa); $len=strlen($wa); if($len<=6) return $len?str_repeat('*',$len):''; return substr($wa,0,4).str_repeat('*',max(0,$len-7)).substr($wa,-3); }

try {
    $id = $_GET['id'] ?? $_POST['id'] ?? null;
    if (!$id) throw new Exception('Transaction ID is required');

    $db = Database::getInstance()->getConnection();
    $sql = "SELECT ql.id_transaksi as order_id, ql.waktu, ql.program_donasi_id, ql.nominal, ql.status,
                   ql.raw_response, ql.notification_payload,
                   d.nama_lengkap, d.nomor_whatsapp, d.pesan_doa, d.anonim,
                   pd.judul as program
            FROM qris_log ql
            LEFT JOIN donasi d ON d.nomor_referensi = ql.id_transaksi
            LEFT JOIN program_donasi pd ON pd.id = ql.program_donasi_id
            WHERE ql.id_transaksi = ?
            LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$r) throw new Exception('Transaction not found');

    $isAdmin = is_admin_authenticated(['admin','super_admin','superadmin']);

    $data = [
        'id' => $r['order_id'],
        'reference' => $r['order_id'],
        'program' => $r['program'] ?? '',
        'customer_name' => ($r['anonim'] ? 'Hamba Allah' : ($r['nama_lengkap'] ?? '')),
        'customer_phone' => $isAdmin ? ($r['nomor_whatsapp'] ?? '') : mask_phone($r['nomor_whatsapp'] ?? ''),
        'amount' => (int)($r['nominal'] ?? 0),
        'status' => $r['status'],
        'notes' => $r['pesan_doa'] ?? null,
        'created_at' => $r['waktu'],
    ];

    // Ekspos payload mentah hanya untuk super admin demi keamanan
    if ($isAdmin) {
        $data['raw_response'] = $r['raw_response'] ?? null;
        $data['notification_payload'] = $r['notification_payload'] ?? null;
    }

    echo json_encode(['success'=>true,'data'=>$data]);
} catch(Exception $e){
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
?>
