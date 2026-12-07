<?php
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: default-src 'self' 'unsafe-inline' data: blob:; img-src 'self' data: blob: https:; media-src 'self' data: blob:; connect-src 'self' https: ws: wss:; frame-ancestors 'self';");
/**
 * API Endpoint untuk Update Pengaturan Website
 * BMT Bina Ummah - Real Database Integration
 */

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';
require_once __DIR__ . '/../../../application/core/Auth.php';

// Inisialisasi middleware & security headers (CORS whitelist handled inside)
$api = new ApiAuth();

// Preflight OPTIONS
$api->handlePreflight();

// Hanya izinkan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $api->errorResponse('Method not allowed', 405);
}

// Validasi autentikasi & role via Auth core (JWT/session)
$auth = Auth::getInstance();
// Wajibkan CSRF untuk aksi mutasi
$auth->requireCSRF();

if (!$auth->isAuthenticated() || !$auth->hasRole('superadmin')) {
    $api->errorResponse('Access denied: superadmin only', 403);
}

try {
    // Ambil payload JSON atau form-data
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $input = $_POST; // fallback ke form-data
    }

    // Koneksi DB
    $db = Database::getInstance()->getConnection();

        // Partial update logic: only update pengaturan_website if at least one related key provided
    $generalKeys = ['logo_utama','logo_partner','hero_1','hero_2','hero_3','url_youtube','url_instagram','url_facebook','url_google_maps','nomor_whatsapp','alamat_lengkap'];
        $hasGeneralPayload = false;
        foreach ($generalKeys as $k) { if (array_key_exists($k, $input)) { $hasGeneralPayload = true; break; } }

        if ($hasGeneralPayload) {
            // Fetch existing row to preserve unspecified fields
            $curStmt = $db->prepare("SELECT logo_utama, logo_partner, hero_1, hero_2, hero_3, url_youtube, url_instagram, url_facebook, url_google_maps, nomor_whatsapp, alamat_lengkap FROM pengaturan_website WHERE id = 1");
            $curStmt->execute();
            $current = $curStmt->fetch(PDO::FETCH_ASSOC) ?: [
                'logo_utama'=>null,'logo_partner'=>null,'hero_1'=>null,'hero_2'=>null,'hero_3'=>null,'url_youtube'=>'','url_instagram'=>'','url_facebook'=>'','url_google_maps'=>'','nomor_whatsapp'=>'','alamat_lengkap'=>''
            ];
            $sanitize = function($v){ if($v===null) return null; return trim(strip_tags((string)$v)); };
            $newValues = [
                'logo_utama' => array_key_exists('logo_utama',$input) ? $sanitize($input['logo_utama']) : $current['logo_utama'],
                'logo_partner' => array_key_exists('logo_partner',$input) ? $sanitize($input['logo_partner']) : $current['logo_partner'],
                'hero_1' => array_key_exists('hero_1',$input) ? $sanitize($input['hero_1']) : $current['hero_1'],
                'hero_2' => array_key_exists('hero_2',$input) ? $sanitize($input['hero_2']) : $current['hero_2'],
                'hero_3' => array_key_exists('hero_3',$input) ? $sanitize($input['hero_3']) : $current['hero_3'],
                'url_youtube' => array_key_exists('url_youtube',$input) ? $sanitize($input['url_youtube']) : $current['url_youtube'],
                'url_instagram' => array_key_exists('url_instagram',$input) ? $sanitize($input['url_instagram']) : $current['url_instagram'],
                'url_facebook' => array_key_exists('url_facebook',$input) ? $sanitize($input['url_facebook']) : $current['url_facebook'],
                'url_google_maps' => array_key_exists('url_google_maps',$input) ? $sanitize($input['url_google_maps']) : $current['url_google_maps'],
                'nomor_whatsapp' => array_key_exists('nomor_whatsapp',$input) ? $sanitize($input['nomor_whatsapp']) : $current['nomor_whatsapp'],
                'alamat_lengkap' => array_key_exists('alamat_lengkap',$input) ? $sanitize($input['alamat_lengkap']) : $current['alamat_lengkap'],
            ];
            $upd = $db->prepare("UPDATE pengaturan_website SET logo_utama = ?, logo_partner = ?, hero_1 = ?, hero_2 = ?, hero_3 = ?, url_youtube = ?, url_instagram = ?, url_facebook = ?, url_google_maps = ?, nomor_whatsapp = ?, alamat_lengkap = ?, terakhir_diubah = NOW() WHERE id = 1");
            $upd->execute([
                $newValues['logo_utama'],
                $newValues['logo_partner'],
                $newValues['hero_1'],
                $newValues['hero_2'],
                $newValues['hero_3'],
                $newValues['url_youtube'],
                $newValues['url_instagram'],
                $newValues['url_facebook'],
                $newValues['url_google_maps'],
                $newValues['nomor_whatsapp'],
                $newValues['alamat_lengkap'],
            ]);
        }

        // Always proceed with the rest (rekening, qris toggles) even if no general payload
        {
        // Upsert daftar rekening bank dinamis bila dikirim
        if (isset($input['rekening_bank_list']) && is_array($input['rekening_bank_list'])) {
            $db->beginTransaction();
            try {
                // Simple logger
                $logFile = __DIR__ . '/../../logs/database.log';
                $log = function($msg) use ($logFile) {
                    try {
                        @file_put_contents($logFile, '['.date('Y-m-d H:i:s')."] pengaturan.update: " . $msg . "\n", FILE_APPEND);
                    } catch (Exception $e) {}
                };
                foreach ($input['rekening_bank_list'] as $idx => $item) {
                    if (!is_array($item)) continue;
                    $metode_id = isset($item['metode_id']) && $item['metode_id'] !== '' ? (int)$item['metode_id'] : null;
                    $nama_rekening = isset($item['nama_rekening']) ? trim($item['nama_rekening']) : null;
                    $nomor_rekening = isset($item['nomor_rekening']) ? trim($item['nomor_rekening']) : null;
                    $enabledFlag = $item['enabled'] ?? ($item['rekening_enabled'] ?? null);

                    if (!$metode_id) { $log("item#$idx SKIP karena metode_id kosong"); continue; }

                    // Ambil metode (status, nama_metode, type_id sekarang)
                    $stmtMp = $db->prepare("SELECT status, nama_metode, type_id FROM metode_pembayaran WHERE id = ? LIMIT 1");
                    $stmtMp->execute([$metode_id]);
                    $rowMp = $stmtMp->fetch(PDO::FETCH_ASSOC);
                    if (!$rowMp) { $log("item#$idx SKIP karena metode_id={$metode_id} tidak ditemukan"); continue; }
                    $metode_status = strtolower((string)$rowMp['status']);
                    $metode_nama_for_bank = $rowMp['nama_metode'];
                    $current_type_id = $rowMp['type_id'] !== null ? (int)$rowMp['type_id'] : null;
                    $log("item#$idx metode_id={$metode_id} status={$metode_status} nama_metode={$metode_nama_for_bank} current_type_id=" . ($current_type_id ?? 'null'));

                    // Dua level status: jika metode nonaktif, abaikan perubahan
                    if ($metode_status !== 'aktif') { $log("item#$idx SKIP karena metode nonaktif"); continue; }

                    // Tentukan target rekening: prioritaskan relasi type_id, jika tidak ada cari by nama_bank, jika tetap tidak ada maka insert
                    $target_rekening_id = null;
                    if ($current_type_id) {
                        $cek = $db->prepare("SELECT id, nama_rekening, nomor_rekening, status FROM rekening_bank WHERE id = ? LIMIT 1");
                        $cek->execute([$current_type_id]);
                        if ($cek->fetch(PDO::FETCH_ASSOC)) {
                            $target_rekening_id = $current_type_id;
                            $log("item#$idx found-by-type_id rekening_id={$target_rekening_id}");
                        }
                    }
                    if (!$target_rekening_id) {
                        $cek2 = $db->prepare("SELECT id FROM rekening_bank WHERE nama_bank = ? LIMIT 1");
                        $cek2->execute([$metode_nama_for_bank]);
                        if ($row2 = $cek2->fetch(PDO::FETCH_ASSOC)) {
                            $target_rekening_id = (int)$row2['id'];
                            $log("item#$idx found-by-nama_bank rekening_id={$target_rekening_id}");
                        }
                    }
                    if (!$target_rekening_id) {
                        // Insert baru
                        $ins = $db->prepare("INSERT INTO rekening_bank (nama_bank, nama_rekening, nomor_rekening, status, terakhir_dinyalakan, terakhir_dimatikan) VALUES (?, ?, ?, 'aktif', NOW(), NULL)");
                        $ins->execute([$metode_nama_for_bank ?: 'Rekening Bank', $nama_rekening, $nomor_rekening]);
                        $target_rekening_id = (int)$db->lastInsertId();
                        $log("item#$idx INSERT rekening baru id={$target_rekening_id}");
                    }

                    // Update nilai rekening pada target (satu baris per bank)
                    $existingRB = $db->prepare("SELECT nama_rekening, nomor_rekening, status FROM rekening_bank WHERE id = ?");
                    $existingRB->execute([$target_rekening_id]);
                    $cur = $existingRB->fetch(PDO::FETCH_ASSOC) ?: [];
                    $final_nama_rekening = $nama_rekening !== null ? $nama_rekening : ($cur['nama_rekening'] ?? null);
                    $final_nomor_rekening = $nomor_rekening !== null ? $nomor_rekening : ($cur['nomor_rekening'] ?? null);
                    $upd = $db->prepare("UPDATE rekening_bank SET nama_bank = ?, nama_rekening = ?, nomor_rekening = ? WHERE id = ?");
                    $upd->execute([$metode_nama_for_bank ?: 'Rekening Bank', $final_nama_rekening, $final_nomor_rekening, $target_rekening_id]);
                    $log("item#$idx UPDATE rekening id={$target_rekening_id} -> nama_rekening='{$final_nama_rekening}', nomor_rekening='{$final_nomor_rekening}'");

                    // Update status jika disediakan
                    if (isset($enabledFlag)) {
                        $isEnabled = is_bool($enabledFlag)
                            ? $enabledFlag
                            : in_array(strtolower((string)$enabledFlag), ['1','true','aktif','on','ya'], true);
                        $status = $isEnabled ? 'aktif' : 'nonaktif';
                        $updStatus = $db->prepare("UPDATE rekening_bank SET status = ?, terakhir_dinyalakan = CASE WHEN ?='aktif' THEN NOW() ELSE terakhir_dinyalakan END, terakhir_dimatikan = CASE WHEN ?='nonaktif' THEN NOW() ELSE terakhir_dimatikan END WHERE id = ?");
                        $updStatus->execute([$status, $status, $status, $target_rekening_id]);
                        $log("item#$idx UPDATE status rekening id={$target_rekening_id} -> status={$status}");
                    }

                    // Pastikan relasi metode -> rekening menunjuk ke target
                    $updRel = $db->prepare("UPDATE metode_pembayaran SET type_table = 'rekening_bank', type_id = ? WHERE id = ?");
                    $updRel->execute([$target_rekening_id, $metode_id]);
                    $log("item#$idx UPDATE relasi metode_id={$metode_id} -> rekening_id={$target_rekening_id}");
                }
                $db->commit();
                $log('commit transaksi rekening_bank_list OK');
            } catch (Exception $e) {
                $db->rollBack();
                try { @file_put_contents(__DIR__ . '/../../logs/database.log', '['.date('Y-m-d H:i:s').'] pengaturan.update: ROLLBACK error=' . $e->getMessage() . "\n", FILE_APPEND); } catch (Exception $_) {}
                throw $e;
            }
        }

        // Dua level status untuk QRIS: hormati status metode_pembayaran sebagai master
        $getMetodeStatusByKode = function($db, $kodeCandidates) {
            if (!is_array($kodeCandidates)) $kodeCandidates = [$kodeCandidates];
            foreach ($kodeCandidates as $k) {
                $stmt = $db->prepare("SELECT status FROM metode_pembayaran WHERE kode = ? LIMIT 1");
                $stmt->execute([$k]);
                if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    return strtolower((string)$row['status']);
                }
            }
            return null;
        };

        // PROSES MUTUAL EXCLUSIVITY SEDERHANA
        $flagDinamis = $input['qris_dinamis_enabled'] ?? ($input['qrisDinamisEnabled'] ?? null);
        $flagStatis  = $input['qris_statis_enabled'] ?? ($input['qrisStatisEnabled'] ?? null);
        // DEBUG LOG (can be removed later): catat nilai mentah flag yang diterima agar bisa telusuri revert
        try {
            @file_put_contents(__DIR__ . '/../../logs/security.log', '['.date('Y-m-d H:i:s')."] pengaturan.update incoming qris flags dinamis=".var_export($flagDinamis,true)." statis=".var_export($flagStatis,true)."\n", FILE_APPEND);
        } catch(Exception $_) {}
        if ($flagDinamis !== null || $flagStatis !== null) {
            $norm = function($v){
                if ($v === null) return null; if (is_bool($v)) return $v; $s=strtolower((string)$v); return in_array($s,['1','true','on','ya','aktif'],true);
            };
            $dinReq = $norm($flagDinamis); $staReq = $norm($flagStatis);
            $finalDinamis = null; $finalStatis = null;
            if ($dinReq !== null && $staReq !== null) {
                if ($dinReq && $staReq) { $finalDinamis=true; $finalStatis=false; } // prioritas dinamis
                elseif ($dinReq) { $finalDinamis=true; $finalStatis=false; }
                elseif ($staReq) { $finalDinamis=false; $finalStatis=true; }
                else { $finalDinamis=false; $finalStatis=true; } // fallback statis aktif
            } elseif ($dinReq !== null) {
                if ($dinReq) { $finalDinamis=true; $finalStatis=false; } else { $finalDinamis=false; $finalStatis=true; }
            } elseif ($staReq !== null) {
                if ($staReq) { $finalDinamis=false; $finalStatis=true; } else { $finalDinamis=false; $finalStatis=true; }
            }
            // Terapkan
            if ($finalDinamis !== null) {
                $status = $finalDinamis ? 'aktif' : 'nonaktif';
                $checkQ = $db->prepare("SELECT id FROM qris_dinamis WHERE id=1");
                $checkQ->execute();
                if ($checkQ->fetch()) {
                    $upd = $db->prepare("UPDATE qris_dinamis SET status=?, terakhir_dinyalakan=CASE WHEN ?='aktif' THEN NOW() ELSE terakhir_dinyalakan END, terakhir_dimatikan=CASE WHEN ?='nonaktif' THEN NOW() ELSE terakhir_dimatikan END WHERE id=1");
                    $upd->execute([$status,$status,$status]);
                } else {
                    $ins = $db->prepare("INSERT INTO qris_dinamis (id,status,terakhir_dinyalakan,terakhir_dimatikan) VALUES (1,?, CASE WHEN ?='aktif' THEN NOW() ELSE NULL END, CASE WHEN ?='nonaktif' THEN NOW() ELSE NULL END)");
                    $ins->execute([$status,$status,$status]);
                }
            }
            if ($finalStatis !== null) {
                $status = $finalStatis ? 'aktif' : 'nonaktif';
                $checkS = $db->prepare("SELECT id FROM qris_statis WHERE id=1");
                $checkS->execute();
                if ($checkS->fetch()) {
                    $upd = $db->prepare("UPDATE qris_statis SET status=?, terakhir_dinyalakan=CASE WHEN ?='aktif' THEN NOW() ELSE terakhir_dinyalakan END, terakhir_dimatikan=CASE WHEN ?='nonaktif' THEN NOW() ELSE terakhir_dimatikan END WHERE id=1");
                    $upd->execute([$status,$status,$status]);
                } else {
                    $ins = $db->prepare("INSERT INTO qris_statis (id,gambar_qris,status,terakhir_dinyalakan,terakhir_dimatikan) VALUES (1,NULL,?, CASE WHEN ?='aktif' THEN NOW() ELSE NULL END, CASE WHEN ?='nonaktif' THEN NOW() ELSE NULL END)");
                    $ins->execute([$status,$status,$status]);
                }
            }
        }

    }

    // Ambil status akhir qris untuk dikembalikan ke klien
    $finalQd = null; $finalQs = null;
    try { $q = $db->query("SELECT status, terakhir_dinyalakan, terakhir_dimatikan FROM qris_dinamis WHERE id=1"); $finalQd = $q->fetch(PDO::FETCH_ASSOC); } catch(Exception $e) {}
    try { $s = $db->query("SELECT status, terakhir_dinyalakan, terakhir_dimatikan FROM qris_statis WHERE id=1"); $finalQs = $s->fetch(PDO::FETCH_ASSOC); } catch(Exception $e) {}
    $api->successResponse([
        'updated_general' => $hasGeneralPayload,
        'qris_dinamis' => $finalQd,
        'qris_statis' => $finalQs,
        'message' => 'Pengaturan berhasil diperbarui'
    ], 'Pengaturan berhasil diperbarui', 200);

} catch (Exception $e) {
    $api->errorResponse('Internal server error', 500, ['detail' => $e->getMessage()]);
}
?>
