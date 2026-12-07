<?php
// Program Update API (standardized via ApiAuth)

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';

$api = new ApiAuth();

// Minimal logger to project security log (non-fatal, doesn't break JSON output)
if (!function_exists('log_program_update')) {
    function log_program_update(string $message): void {
        try {
            $ts = date('Y-m-d H:i:s');
            $line = "[ProgramUpdate] [$ts] " . $message . "\n";
            $logFile = __DIR__ . '/../../../logs/security.log';
            @file_put_contents($logFile, $line, FILE_APPEND);
        } catch (Throwable $e) {
            // ignore logging failures
        }
    }
}

// Preflight OPTIONS
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method not allowed', 405);
    }

    // Require authenticated admin
    $api->validateRequest(true, ['admin', 'superadmin']);
    // Get form data
    $program_id = (int)($_POST['program_id'] ?? 0);
    $judul = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $target_donasi = (int)($_POST['target_donasi'] ?? 0);
    $tanggal_berakhir = $_POST['tanggal_berakhir'] ?? null;
    $kategori = $_POST['kategori'] ?? '';
    $prioritas = $_POST['prioritas'] ?? 'normal'; // not stored in DB, but kept for response parity
    $tampil_beranda = isset($_POST['tampil_beranda']) ? 1 : 0;
    $remove_image = isset($_POST['remove_image']) ? (int)$_POST['remove_image'] : 0;

    // Validate required fields
    if ($program_id <= 0) {
        throw new Exception('ID program tidak valid');
    }
    if (empty($judul)) {
        throw new Exception('Judul program harus diisi');
    }
    if (empty($deskripsi)) {
        throw new Exception('Deskripsi program harus diisi');
    }
    // Batas maksimal panjang field untuk mencegah input berlebih
    $len = function($s) { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); };
    if ($len($judul) > 150) {
        throw new Exception('Judul program maksimal 150 karakter');
    }
    if ($len($deskripsi) > 3000) {
        throw new Exception('Deskripsi program maksimal 3000 karakter');
    }
    if ($target_donasi < 100000) {
        throw new Exception('Target donasi minimal Rp 100.000');
    }
    if (empty($kategori)) {
        throw new Exception('Kategori harus dipilih');
    }

    // DB connection
    $db = Database::getInstance()->getConnection();

    // Load existing program data
    $stmt = $db->prepare("SELECT * FROM program_donasi WHERE id = ? LIMIT 1");
    $stmt->execute([$program_id]);
    $current_program = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$current_program) {
        throw new Exception('Program tidak ditemukan');
    }

    // Handle category mapping (kategori -> kategori_id)
    $kategori_id = null;
    if ($kategori !== '') {
        if (is_numeric($kategori)) {
            $kategori_id = (int)$kategori;
        } else {
            $stmtCat = $db->prepare("SELECT id FROM kategori WHERE nama_kategori = ? LIMIT 1");
            $stmtCat->execute([$kategori]);
            $rowCat = $stmtCat->fetch(PDO::FETCH_ASSOC);
            $kategori_id = $rowCat ? (int)$rowCat['id'] : null;
        }
    }

    // Handle image changes (multi-image aware)
    $gambar_path = $current_program['gambar']; // default keep legacy
    $new_image_uploaded = false;
    $sidecar_path = __DIR__ . '/../../assets/uploads/program-donasi/program-' . $program_id . '.json';
    $images = [];
    if (file_exists($sidecar_path)) {
        $json = json_decode(@file_get_contents($sidecar_path), true);
        if (is_array($json) && isset($json['images']) && is_array($json['images'])) {
            $images = array_values(array_filter($json['images'], function($v){ return is_string($v) && $v !== ''; }));
        }
    } else {
        // seed with legacy single if present
        if (!empty($current_program['gambar'])) {
            $images[] = $current_program['gambar'];
        }
    }

    // Integrate new frontend fields: existing_gallery (retained) & deleted_gallery (explicit removes)
    $frontend_existing = [];
    if (!empty($_POST['existing_gallery'])) {
        $tmp = json_decode($_POST['existing_gallery'], true);
        if (is_array($tmp)) {
            $frontend_existing = array_values(array_filter($tmp, 'is_string'));
        }
    }
    $frontend_deleted = [];
    if (!empty($_POST['deleted_gallery'])) {
        $tmp = json_decode($_POST['deleted_gallery'], true);
        if (is_array($tmp)) {
            $frontend_deleted = array_values(array_filter($tmp, 'is_string'));
        }
    }

    if (!empty($frontend_existing)) {
        // Keep primary at index 0 from current list if exists
        if (!empty($images)) {
            $primaryFirst = $images[0];
            $images = array_merge([$primaryFirst], array_values(array_filter($frontend_existing, function($p) use ($primaryFirst){ return $p !== $primaryFirst; })));
        } else {
            $images = $frontend_existing; // primary will sync later
        }
    }

    if (!empty($frontend_deleted)) {
        $images = array_values(array_filter($images, function($p) use ($frontend_deleted){ return !in_array($p, $frontend_deleted, true); }));
        // track for deletion as candidates
        $removed_candidates = array_merge($removed_candidates, $frontend_deleted);
    }

    // Simpan snapshot awal untuk deteksi penghapusan fisik
    $original_images = $images;

    // Optional removal list (comma-separated or JSON array) for specific images
    $remove_images = $_POST['remove_images'] ?? null;
    $to_remove = [];
    $removed_candidates = [];
    if ($remove_images) {
        if (is_string($remove_images) && strlen($remove_images) > 0 && $remove_images[0] === '[') {
            $arr = json_decode($remove_images, true);
            if (is_array($arr)) $to_remove = $arr;
        } elseif (is_string($remove_images)) {
            $to_remove = array_map('trim', explode(',', $remove_images));
        } elseif (is_array($remove_images)) {
            $to_remove = $remove_images;
        }
        // Debug: log parsed remove list and before/after counts
        log_program_update('program_id=' . $program_id . ' to_remove=' . json_encode($to_remove, JSON_UNESCAPED_SLASHES) . ' images_before=' . count($images));
        if (!empty($to_remove)) {
            $images = array_values(array_filter($images, function($img) use ($to_remove) {
                return !in_array($img, $to_remove, true);
            }));
            $removed_candidates = array_merge($removed_candidates, $to_remove);
        }
        log_program_update('program_id=' . $program_id . ' images_after_remove_param=' . count($images));
    }

    // Legacy remove flag (remove current primary)
    if ($remove_image) {
        // remove legacy and also drop from list if matches
        if (!empty($current_program['gambar'])) {
            $images = array_values(array_filter($images, function($img) use ($current_program){ return $img !== $current_program['gambar']; }));
            $removed_candidates[] = $current_program['gambar'];
        }
        $gambar_path = null;
    }

    // Collect new uploads (single or multiple) - limit 500KB per image (primary & gallery)
    if (isset($_FILES['gambar'])) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $primary_max = 500 * 1024; // 500KB primary
    $gallery_max = 500 * 1024; // 500KB gallery
        $primary_dir = __DIR__ . '/../../assets/uploads/program-donasi/';
        $gallery_dir = __DIR__ . '/../../assets/uploads/program-donasi/gambar_program/';
        if (!is_dir($primary_dir)) mkdir($primary_dir, 0755, true);
        if (!is_dir($gallery_dir)) mkdir($gallery_dir, 0755, true);

        $files = [];
        if (is_array($_FILES['gambar']['name'])) {
            $count = count($_FILES['gambar']['name']);
            for ($i=0;$i<$count;$i++) {
                if (($_FILES['gambar']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                $files[] = [
                    'name' => $_FILES['gambar']['name'][$i],
                    'type' => $_FILES['gambar']['type'][$i],
                    'tmp_name' => $_FILES['gambar']['tmp_name'][$i],
                    'error' => $_FILES['gambar']['error'][$i],
                    'size' => $_FILES['gambar']['size'][$i],
                ];
            }
        } else {
            if (($_FILES['gambar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $files[] = $_FILES['gambar'];
            }
        }

        // Enforce max 8 gallery images total: existing gallery + new gallery
        $hasPrimary = !empty($gambar_path) || (!empty($images) && isset($images[0]) && is_string($images[0]) && $images[0] !== '');
        $galleryExisting = max(0, count($images) - ($hasPrimary ? 1 : 0));
        $newGalleryCount = max(0, count($files) - 1); // frontend sends primary first, then gallery
        if (($galleryExisting + $newGalleryCount) > 8) {
            throw new Exception('Maksimal 8 gambar galeri per program');
        }

        $index = 0;
        foreach ($files as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new Exception('Upload gambar gagal, coba lagi');
            if (!in_array($file['type'], $allowed_types)) throw new Exception('Format gambar tidak didukung. Gunakan JPG, PNG, atau GIF');

            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'program_' . date('YmdHis') . '_' . uniqid() . '.' . $ext;

            if ($index === 0) {
                // Treat first as primary
                if (($file['size'] ?? 0) > $primary_max) throw new Exception('Ukuran gambar utama maksimal 500KB');
                $upload_path = $primary_dir . $filename;
                if (!move_uploaded_file($file['tmp_name'], $upload_path)) throw new Exception('Gagal mengupload gambar utama');
                $rel = 'assets/uploads/program-donasi/' . $filename;
                // Place/replace primary at images[0]
                if (!empty($images)) {
                    $images[0] = $rel;
                } else {
                    $images[] = $rel;
                }
                $gambar_path = $rel;
                $new_image_uploaded = true;
            } else {
                // Gallery image
                if (($file['size'] ?? 0) > $gallery_max) throw new Exception('Ukuran gambar galeri maksimal 500KB');
                $upload_path = $gallery_dir . $filename;
                if (!move_uploaded_file($file['tmp_name'], $upload_path)) throw new Exception('Gagal mengupload gambar galeri');
                $rel = 'assets/uploads/program-donasi/gambar_program/' . $filename;
                $images[] = $rel;
                $new_image_uploaded = true;
            }
            $index++;
        }
    }

    // Ensure unique and reindex
    $images = array_values(array_unique($images));

    // Determine primary legacy gambar (first of images array)
    if (!empty($images)) {
        $gambar_path = $images[0];
    } else if ($remove_image) {
        $gambar_path = null;
    }

    // Hitung file yang terhapus otomatis (snapshot awal - sesudah edit)
    $auto_removed = array_values(array_diff($original_images, $images));
    if (!empty($auto_removed)) {
        $removed_candidates = array_merge($removed_candidates, $auto_removed);
    }
    // Unikkan daftar kandidat penghapusan
    $removed_candidates = array_values(array_unique(array_filter($removed_candidates, 'is_string')));

    // Hapus fisik file yang dihapus dan record DB galerinya (non-fatal)
    if (!empty($removed_candidates)) {
        foreach ($removed_candidates as $p) {
            // Kalkulasi path fisik
            if (strpos($p, 'assets/uploads/program-donasi/') === 0) {
                $abs = __DIR__ . '/../../' . $p;
                $exists = (file_exists($abs) && is_file($abs));
                $ok = false;
                if ($exists) { $ok = @unlink($abs); }
                log_program_update('program_id=' . $program_id . ' unlink path=' . $p . ' abs=' . $abs . ' exists=' . ($exists ? '1' : '0') . ' ok=' . ($ok ? '1' : '0'));
            }
        }
        // Hapus baris di tabel gambar_program untuk file gallery yang dihapus
        try {
            $delStmt = $db->prepare('DELETE FROM gambar_program WHERE program_id = ? AND file_path = ?');
            foreach ($removed_candidates as $p) {
                $delStmt->execute([$program_id, $p]);
                $affected = (int)$delStmt->rowCount();
                log_program_update('program_id=' . $program_id . ' db_delete path=' . $p . ' affected=' . $affected);
            }
        } catch (Exception $e) {
            error_log('WARN: gagal menghapus baris gambar_program: ' . $e->getMessage());
            log_program_update('program_id=' . $program_id . ' db_delete_error=' . $e->getMessage());
        }
    }

    // Write sidecar JSON (non-fatal on failure)
    try {
        $payload = [ 'images' => $images ];
        file_put_contents($sidecar_path, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    } catch (Exception $e) {
        error_log('WARN: gagal menulis sidecar gambar update: ' . $e->getMessage());
    }

    // Sinkronkan tabel gambar_program dengan urutan akhir $images (non-fatal)
    try {
        // Hapus semua baris lama untuk program ini lalu re-insert sesuai urutan terbaru
        $db->prepare('DELETE FROM gambar_program WHERE program_id = ?')->execute([$program_id]);
        if (!empty($images)) {
            // simpan hanya gallery (exclude primary index 0)
            $galleryOnly = $images;
            if (count($galleryOnly) > 0) { array_shift($galleryOnly); }
            if (!empty($galleryOnly)) {
                $ins = $db->prepare('INSERT INTO gambar_program (program_id, file_path, urutan) VALUES (?, ?, ?)');
                $order = 1;
                foreach ($galleryOnly as $path) {
                    $ins->execute([$program_id, $path, $order]);
                    $order++;
                }
            }
        }
    } catch (Exception $e) {
        error_log('WARN: gagal sinkronisasi gambar_program: ' . $e->getMessage());
    }

    // Enforce beranda limit (max 3): only if changing from non-beranda to beranda
    $beranda_forced_off = false;
    if ((int)$tampil_beranda === 1 && (int)($current_program['tampil_beranda'] ?? 0) !== 1) {
        $stmtCnt = $db->query("SELECT COUNT(*) AS c FROM program_donasi WHERE tampil_beranda = 1");
        $rowCnt = $stmtCnt->fetch(PDO::FETCH_ASSOC);
        $countBeranda = (int)($rowCnt['c'] ?? 0);
        if ($countBeranda >= 3) {
            $tampil_beranda = 0; // force off when limit reached
            $beranda_forced_off = true;
        }
    }

    // Prepare slug regeneration if title changed
    $titleChanged = trim((string)$current_program['judul']) !== $judul;

    // Slugify helper (consistent with create.php)
    $slugify = function(string $text): string {
        $text = trim($text);
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        if (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($t !== false) $text = $t;
        }
        $text = preg_replace('~[^-a-z0-9]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        if (empty($text)) $text = 'program';
        if (strlen($text) > 120) $text = substr($text, 0, 120);
        return $text;
    };

    $newSlug = null;
    if ($titleChanged) {
        $base = $slugify($judul);
        $slugCandidate = $base;
        $suffix = 1;
        // Ensure uniqueness excluding current program id
        $checkStmt = $db->prepare('SELECT COUNT(*) AS c FROM program_donasi WHERE slug = ? AND id <> ?');
        while (true) {
            $checkStmt->execute([$slugCandidate, $program_id]);
            $row = $checkStmt->fetch(PDO::FETCH_ASSOC);
            $exists = (int)($row['c'] ?? 0) > 0;
            if (!$exists) break;
            $suffix++;
            $slugCandidate = $base . '-' . $suffix;
            if (strlen($slugCandidate) > 150) { // keep safe bound
                $slugCandidate = substr($slugCandidate, 0, 150);
            }
        }
        $newSlug = $slugCandidate;
    }

    // Build update SQL
    $fields = [
        'judul' => $judul,
        'deskripsi' => $deskripsi,
        'target_nominal' => $target_donasi,
        'tanggal_berakhir' => ($tanggal_berakhir ?: null),
        'tampil_beranda' => (int)$tampil_beranda,
    ];
    if ($newSlug !== null) {
        $fields['slug'] = $newSlug;
    }
    if (!is_null($kategori_id)) {
        $fields['kategori_id'] = $kategori_id;
    }
    // Always sync legacy primary gambar to first image or null if images empty or explicit removal
    $fields['gambar'] = $gambar_path; // may be null

    $setParts = [];
    $params = [];
    foreach ($fields as $col => $val) {
        $setParts[] = "$col = ?";
        $params[] = $val;
    }
    if (empty($setParts)) {
        throw new Exception('Tidak ada perubahan yang dikirim');
    }
    $params[] = $program_id;

    $sql = 'UPDATE program_donasi SET ' . implode(', ', $setParts) . ' WHERE id = ?';
    $stmtUp = $db->prepare($sql);
    $ok = $stmtUp->execute($params);
    if (!$ok) {
        throw new Exception('Gagal menyimpan perubahan program');
    }

    // Compose response data (basic; client may refresh list/stat via SSE or reload)
    $updated_program = [
        'id' => (int)$program_id,
        'judul' => $judul,
        'deskripsi' => $deskripsi,
        'target_donasi' => $target_donasi,
        'kategori' => $kategori, // echo back what was sent; frontend maps label
        'prioritas' => $prioritas,
        'status' => $current_program['status'],
        'tampil_beranda' => (int)$tampil_beranda,
        'gambar' => $gambar_path,
        'tanggal_berakhir' => $tanggal_berakhir,
        'tanggal_dibuat' => $current_program['tanggal_dibuat'] ?? null,
        'beranda_forced_off' => $beranda_forced_off,
    ];
    // Include images array in response
    $updated_program['images'] = $images;
    if ($newSlug !== null) {
        $updated_program['slug'] = $newSlug;
    } else if (!empty($current_program['slug'])) {
        $updated_program['slug'] = $current_program['slug'];
    }

    $api->successResponse([
        'program' => $updated_program,
        'beranda_forced_off' => $beranda_forced_off
    ], 'Program donasi berhasil diupdate', 200);

} catch (Exception $e) {
    $api->errorResponse($e->getMessage(), 400);
}
?>
