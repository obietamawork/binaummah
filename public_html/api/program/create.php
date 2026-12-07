<?php
// Program Create API (standardized via ApiAuth)

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../../../application/config/Database.php';

$api = new ApiAuth();

// Preflight OPTIONS
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method not allowed', 405);
    }

    // Require authenticated admin
    $api->validateRequest(true, ['admin', 'superadmin']);

    // Ambil form data
    $judul = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $target_donasi = (int)($_POST['target_donasi'] ?? 0);
    $tanggal_berakhir = $_POST['tanggal_berakhir'] ?? null;
    $kategori = $_POST['kategori'] ?? '';
    $prioritas = $_POST['prioritas'] ?? 'normal';
    $tampil_beranda = isset($_POST['tampil_beranda']) ? 1 : 0;

    // Validasi input
    if ($judul === '') throw new Exception('Judul program harus diisi');
    if ($deskripsi === '') throw new Exception('Deskripsi program harus diisi');
    // Batas maksimal panjang field untuk mencegah input berlebih
    $len = function($s) { return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s); };
    if ($len($judul) > 150) throw new Exception('Judul program maksimal 150 karakter');
    if ($len($deskripsi) > 3000) throw new Exception('Deskripsi program maksimal 3000 karakter');
    if ($target_donasi < 100000) throw new Exception('Target donasi minimal Rp 100.000');
    if ($kategori === '') throw new Exception('Kategori harus dipilih');

    // Upload gambar (opsional, dukung multiple)
    // Primary & Gallery image limit diseragamkan: 500KB masing-masing (frontend juga enforce)
    // Disimpan di assets/uploads/program-donasi (primary) & assets/uploads/program-donasi/gambar_program (gallery)
    $gambar_path = null; // legacy: simpan path gambar utama
    $uploaded_images = [];
    if (isset($_FILES['gambar'])) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $primary_max = 500 * 1024; // 500KB primary
    $gallery_max = 500 * 1024; // 500KB gallery
        $primary_dir = __DIR__ . '/../../assets/uploads/program-donasi/';
        $gallery_dir = __DIR__ . '/../../assets/uploads/program-donasi/gambar_program/';
        if (!is_dir($primary_dir)) { mkdir($primary_dir, 0755, true); }
        if (!is_dir($gallery_dir)) { mkdir($gallery_dir, 0755, true); }

        // Normalisasi struktur $_FILES untuk multiple/single
        $files = [];
        if (is_array($_FILES['gambar']['name'])) {
            $count = count($_FILES['gambar']['name']);
            for ($i = 0; $i < $count; $i++) {
                // Skip slot tanpa file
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

        // Enforce max: 1 primary + 8 gallery (frontend sends primary first)
        if (count($files) > 9) {
            throw new Exception('Maksimal 1 gambar utama dan 8 gambar galeri yang dapat diunggah');
        }

        $index = 0;
        foreach ($files as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new Exception('Upload gambar gagal, coba lagi');
            }
            if (!in_array($file['type'], $allowed_types)) {
                throw new Exception('Format gambar tidak didukung. Gunakan JPG, PNG, atau GIF');
            }
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'program_' . date('YmdHis') . '_' . uniqid() . '.' . $ext;

            if ($index === 0) {
                // Primary image rules
                if (($file['size'] ?? 0) > $primary_max) {
                    throw new Exception('Ukuran gambar utama maksimal 500KB');
                }
                $upload_path = $primary_dir . $filename;
                if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                    throw new Exception('Gagal mengupload gambar utama');
                }
                $rel = 'assets/uploads/program-donasi/' . $filename;
                $uploaded_images[] = $rel; // juga masuk daftar images (index 0)
                $gambar_path = $rel; // simpan sebagai legacy primary
            } else {
                // Gallery image rules
                if (($file['size'] ?? 0) > $gallery_max) {
                    throw new Exception('Ukuran gambar galeri maksimal 500KB');
                }
                $upload_path = $gallery_dir . $filename;
                if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
                    throw new Exception('Gagal mengupload gambar galeri');
                }
                $rel = 'assets/uploads/program-donasi/gambar_program/' . $filename;
                $uploaded_images[] = $rel;
            }
            $index++;
        }
        // $gambar_path already set when primary exists
    }

    // Koneksi DB
    $db = Database::getInstance()->getConnection();

    // Generate unique slug from title
    $slugify = function(string $text): string {
        $text = trim($text);
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
        // Replace non letter or digits by -
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        // Transliterate to ASCII if possible
        if (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($t !== false) $text = $t;
        }
        // Remove unwanted characters
        $text = preg_replace('~[^-a-z0-9]+~', '', $text);
        // Trim
        $text = trim($text, '-');
        // Remove duplicate -
        $text = preg_replace('~-+~', '-', $text);
        // Fallback
        if (empty($text)) $text = 'program';
        // Limit length
        if (strlen($text) > 120) $text = substr($text, 0, 120);
        return $text;
    };

    $base_slug = $slugify($judul);
    $slug = $base_slug;
    // Ensure uniqueness
    $i = 2;
    $stmtSlug = $db->prepare('SELECT COUNT(*) AS c FROM program_donasi WHERE slug = ?');
    while (true) {
        $stmtSlug->execute([$slug]);
        $exists = (int)$stmtSlug->fetchColumn() > 0;
        if (!$exists) break;
        $slug = $base_slug . '-' . $i;
        $i++;
        if ($i > 1000) { // safety break
            throw new Exception('Gagal menghasilkan slug unik');
        }
    }
    // Map kategori (boleh id atau nama) ke kategori_id
    $kategori_id = null;
    if (is_numeric($kategori)) {
        $kategori_id = (int)$kategori;
    } else {
        $stmtCat = $db->prepare("SELECT id FROM kategori WHERE nama_kategori = ? LIMIT 1");
        $stmtCat->execute([$kategori]);
        $rowCat = $stmtCat->fetch(PDO::FETCH_ASSOC);
        $kategori_id = $rowCat ? (int)$rowCat['id'] : null;
    }

    // Enforce beranda limit (max 3)
    $beranda_forced_off = false;
    if ($tampil_beranda === 1) {
        $stmtCnt = $db->query("SELECT COUNT(*) AS c FROM program_donasi WHERE tampil_beranda = 1");
        $rowCnt = $stmtCnt->fetch(PDO::FETCH_ASSOC);
        $countBeranda = (int)($rowCnt['c'] ?? 0);
        if ($countBeranda >= 3) {
            // Force off beranda when limit reached
            $tampil_beranda = 0;
            $beranda_forced_off = true;
        }
    }

    // Insert data
    date_default_timezone_set('Asia/Jakarta');
    $now = date('Y-m-d H:i:s');
    $sql = "INSERT INTO program_donasi (
                judul, slug, gambar, deskripsi, target_nominal, kategori_id,
                tanggal_berakhir, tampil_beranda, status, tanggal_dibuat
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($sql);
    $ok = $stmt->execute([
        $judul,
        $slug,
        $gambar_path, // boleh null
        $deskripsi,
        $target_donasi,
        $kategori_id,
        $tanggal_berakhir ?: null,
        (int)$tampil_beranda,
        'aktif',
        $now
    ]);

    if (!$ok) {
        throw new Exception('Gagal menyimpan data program');
    }

    $new_id = (int)$db->lastInsertId();

    // Tulis sidecar JSON daftar gambar (images[0] = primary jika ada)
    try {
        $sidecar = __DIR__ . '/../../assets/uploads/program-donasi/program-' . $new_id . '.json';
        $payload = [ 'images' => array_values($uploaded_images) ];
        file_put_contents($sidecar, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    } catch (Exception $e) {
        // tidak fatal
        error_log('WARN: gagal menulis sidecar gambar: ' . $e->getMessage());
    }

    // Persist juga ke tabel gambar_program (HANYA GALLERY, primary TIDAK disimpan di tabel ini)
    try {
        if (!empty($uploaded_images)) {
            // Hapus sisa data inkonsisten jika ada (should be empty on create)
            $db->prepare('DELETE FROM gambar_program WHERE program_id = ?')->execute([$new_id]);
            // Ambil hanya gallery: elemen setelah index 0 (primary)
            $galleryOnly = $uploaded_images;
            if (count($galleryOnly) > 0) { array_shift($galleryOnly); }
            if (!empty($galleryOnly)) {
                $ins = $db->prepare('INSERT INTO gambar_program (program_id, file_path, urutan) VALUES (?, ?, ?)');
                $order = 1; // urutan gallery dimulai dari 1
                foreach ($galleryOnly as $path) {
                    $ins->execute([$new_id, $path, $order]);
                    $order++;
                }
            }
        }
    } catch (Exception $e) {
        // non-fatal: log saja agar proses utama tetap sukses
        error_log('WARN: gagal menyimpan gambar_program: ' . $e->getMessage());
    }

    // Response data untuk frontend
    $new_program = [
        'id' => $new_id,
        'judul' => $judul,
        'slug' => $slug,
        'deskripsi' => $deskripsi,
        'target_donasi' => $target_donasi,
        'terkumpul' => 0,
        'persentase' => 0,
        'jumlah_donatur' => 0,
        'kategori' => $kategori, // tampilkan apa yang dikirim
        'prioritas' => $prioritas,
        'status' => 'aktif',
        'tampil_beranda' => (int)$tampil_beranda,
        'gambar' => $gambar_path,
        'tanggal_berakhir' => $tanggal_berakhir,
        'tanggal_dibuat' => $now,
        'terakhir_update' => $now,
        'beranda_forced_off' => $beranda_forced_off,
        'images' => $uploaded_images
    ];

    $api->successResponse([
        'program' => $new_program,
        'beranda_forced_off' => $beranda_forced_off
    ], 'Program donasi berhasil ditambahkan', 201);

} catch (Exception $e) {
    $api->errorResponse($e->getMessage(), 400);
}
?>
