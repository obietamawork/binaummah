<?php
/**
 * API Endpoint untuk Get Pengaturan Website dan Metode Pembayaran
 * BMT Bina Ummah - Real Database Integration
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
// Basic security headers (can be centralized later)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: default-src 'self' 'unsafe-inline' data: blob:; img-src 'self' data: blob: https:; media-src 'self' data: blob:; connect-src 'self' https: ws: wss:; frame-ancestors 'self';");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(405); echo json_encode(['success'=>false,'error'=>'Method not allowed']); exit(); }
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/core/Auth.php';
$auth = Auth::getInstance();
if (!$auth->isAuthenticated() || !$auth->hasRole('superadmin')) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Access denied: superadmin only','timestamp'=>date('Y-m-d H:i:s')]); exit(); }
try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT id, logo_utama, logo_partner, hero_1, hero_2, hero_3, url_youtube, url_instagram, url_facebook, url_google_maps, nomor_whatsapp, alamat_lengkap, terakhir_diubah FROM pengaturan_website WHERE id=1");
    $stmt->execute();
    $pengaturan = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pengaturan) {
        $db->exec("INSERT INTO pengaturan_website (id, logo_utama, logo_partner, hero_1, hero_2, hero_3, url_youtube, url_instagram, url_facebook, url_google_maps, nomor_whatsapp, alamat_lengkap, terakhir_diubah) VALUES (1,NULL,NULL,NULL,NULL,NULL,'','','','','','',NOW())");
        $pengaturan = ['id'=>1,'logo_utama'=>null,'logo_partner'=>null,'hero_1'=>null,'hero_2'=>null,'hero_3'=>null,'url_youtube'=>'','url_instagram'=>'','url_facebook'=>'','url_google_maps'=>'','nomor_whatsapp'=>'','alamat_lengkap'=>'','terakhir_diubah'=>date('Y-m-d H:i:s')];
    }
    $stmt2 = $db->prepare("SELECT id,nama_metode,kode,status,type_table,type_id,deskripsi,created_at,updated_at FROM metode_pembayaran ORDER BY id ASC");
    $stmt2->execute();
    $metode_pembayaran = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    $stmt3 = $db->prepare("SELECT id,gambar_qris,status,terakhir_dinyalakan,terakhir_dimatikan FROM qris_statis WHERE id=1");
    $stmt3->execute();
    $qris = $stmt3->fetch(PDO::FETCH_ASSOC);
    if (!$qris) { $db->exec("INSERT INTO qris_statis (id,gambar_qris,status,terakhir_dinyalakan,terakhir_dimatikan) VALUES (1,NULL,'aktif',NOW(),NULL)"); $qris=['id'=>1,'gambar_qris'=>null,'status'=>'aktif','terakhir_dinyalakan'=>date('Y-m-d H:i:s'),'terakhir_dimatikan'=>null]; }
    $stmt4 = $db->prepare("SELECT rb.id, rb.nama_bank, rb.nama_rekening, rb.nomor_rekening, rb.status, rb.terakhir_dinyalakan, rb.terakhir_dimatikan FROM metode_pembayaran mp JOIN rekening_bank rb ON mp.type_table='rekening_bank' AND mp.type_id=rb.id WHERE (mp.kode='bank_muamalat' OR LOWER(mp.nama_metode) LIKE '%muamalat%') AND mp.status='aktif' LIMIT 1");
    $stmt4->execute();
    $rekening_bank = $stmt4->fetch(PDO::FETCH_ASSOC);
    if (!$rekening_bank) { $stmt4b=$db->prepare("SELECT id,nama_bank,nama_rekening,nomor_rekening,status,terakhir_dinyalakan,terakhir_dimatikan FROM rekening_bank WHERE id=1"); $stmt4b->execute(); $rekening_bank=$stmt4b->fetch(PDO::FETCH_ASSOC) ?: null; }
    $qris_dinamis=null; try {
        // Pastikan minimal ada 1 row
        $count = 0; try { $count = (int)$db->query("SELECT COUNT(*) FROM qris_dinamis")->fetchColumn(); } catch(Exception $eCnt) {}
        if($count===0){
            try { $db->exec("INSERT INTO qris_dinamis (id,status,terakhir_dinyalakan,terakhir_dimatikan) VALUES (1,'aktif',NOW(),NULL)"); } catch(Exception $_) {}
        }
        $hadError=false;
        try {
            $stmt5=$db->prepare("SELECT id, merchant_id, terminal_id, status, terakhir_dinyalakan, terakhir_dimatikan FROM qris_dinamis WHERE id=1");
            $stmt5->execute();
            $qris_dinamis=$stmt5->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch(Exception $e1) {
            $hadError=true;
            // Fallback tanpa kolom merchant/terminal (kemungkinan kolom tidak ada di schema)
            try {
                $stmt5=$db->prepare("SELECT id, status, terakhir_dinyalakan, terakhir_dimatikan FROM qris_dinamis WHERE id=1");
                $stmt5->execute();
                $row=$stmt5->fetch(PDO::FETCH_ASSOC) ?: null;
                if($row){ $qris_dinamis=$row; }
            } catch(Exception $e2) {
                try { @file_put_contents(__DIR__.'/../../logs/security.log','['.date('Y-m-d H:i:s')."] pengaturan.get qris_dinamis fallback fail: ".$e2->getMessage()."\n",FILE_APPEND); } catch(Exception $_) {}
            }
        }
        if(!$qris_dinamis){
            // Coba ambil row pertama (dengan atau tanpa kolom merchant/terminal)
            try {
                $stmt5b=$db->prepare("SELECT id, merchant_id, terminal_id, status, terakhir_dinyalakan, terakhir_dimatikan FROM qris_dinamis ORDER BY id ASC LIMIT 1");
                $stmt5b->execute();
                $qris_dinamis=$stmt5b->fetch(PDO::FETCH_ASSOC) ?: null;
            } catch(Exception $e3) {
                try {
                    $stmt5b=$db->prepare("SELECT id, status, terakhir_dinyalakan, terakhir_dimatikan FROM qris_dinamis ORDER BY id ASC LIMIT 1");
                    $stmt5b->execute();
                    $qris_dinamis=$stmt5b->fetch(PDO::FETCH_ASSOC) ?: null;
                } catch(Exception $e4) {
                    try { @file_put_contents(__DIR__.'/../../logs/security.log','['.date('Y-m-d H:i:s')."] pengaturan.get qris_dinamis total fail: ".$e4->getMessage()."\n",FILE_APPEND); } catch(Exception $_) {}
                }
            }
        }
        if($hadError){
            try { @file_put_contents(__DIR__.'/../../logs/security.log','['.date('Y-m-d H:i:s')."] pengaturan.get qris_dinamis initial select error - used fallback\n",FILE_APPEND); } catch(Exception $_) {}
        }
        if($qris_dinamis){
            if(isset($qris_dinamis['status'])) $qris_dinamis['status']=strtolower($qris_dinamis['status']);
            // Pastikan key konsisten walau kolom merchant/terminal tidak ada
            if(!isset($qris_dinamis['merchant_id'])) $qris_dinamis['merchant_id']=null;
            if(!isset($qris_dinamis['terminal_id'])) $qris_dinamis['terminal_id']=null;
        }
    } catch(Exception $e) {
        try { @file_put_contents(__DIR__.'/../../logs/security.log','['.date('Y-m-d H:i:s')."] pengaturan.get qris_dinamis outer exception: ".$e->getMessage()."\n",FILE_APPEND); } catch(Exception $_) {}
    }
    $bank_methods=[]; try { $stmt6=$db->prepare("SELECT mp.id AS metode_id, mp.nama_metode AS metode_nama, mp.kode AS metode_kode, mp.status AS metode_status, mp.type_id AS rekening_id, rb.nama_bank, rb.nama_rekening, rb.nomor_rekening, rb.status AS rekening_status, rb.terakhir_dinyalakan, rb.terakhir_dimatikan FROM metode_pembayaran mp LEFT JOIN rekening_bank rb ON mp.type_table='rekening_bank' AND mp.type_id=rb.id WHERE LOWER(mp.kode) LIKE 'bank_%' OR LOWER(mp.nama_metode) LIKE '%bank%' ORDER BY mp.id ASC"); $stmt6->execute(); foreach($stmt6->fetchAll(PDO::FETCH_ASSOC) as $r){ $bank_methods[]=[ 'metode_id'=>(int)$r['metode_id'], 'metode_nama'=>$r['metode_nama'], 'metode_kode'=>$r['metode_kode'], 'metode_status'=>$r['metode_status'], 'rekening_id'=>$r['rekening_id']!==null?(int)$r['rekening_id']:null, 'nama_bank'=>$r['nama_bank'], 'nama_rekening'=>$r['nama_rekening'], 'nomor_rekening'=>$r['nomor_rekening'], 'rekening_status'=>$r['rekening_status'], 'terakhir_dinyalakan'=>$r['terakhir_dinyalakan'], 'terakhir_dimatikan'=>$r['terakhir_dimatikan'] ]; } } catch(Exception $e) {}
    echo json_encode(['success'=>true,'data'=>['pengaturan'=>$pengaturan,'metode_pembayaran'=>$metode_pembayaran,'qris_statis'=>$qris,'qris_dinamis'=>$qris_dinamis,'rekening_bank'=>$rekening_bank,'bank_methods'=>$bank_methods],'timestamp'=>date('Y-m-d H:i:s')]);
} catch(Exception $e) { http_response_code(500); echo json_encode(['success'=>false,'error'=>'Internal server error','message'=>$e->getMessage(),'timestamp'=>date('Y-m-d H:i:s')]); }
