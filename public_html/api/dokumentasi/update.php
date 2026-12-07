<?php
// Dokumentasi Create/Update API (standardized via ApiAuth)

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../middleware/SecurityMiddleware.php';
require_once __DIR__ . '/../../../application/modules/BMT-bu-4dM1N_x2025/models/DokumentasiModel.php';

// CSRF & rate limit handled after body parse; mark placeholders
$__csrfChecked = false;

$api = new ApiAuth();

// Security headers now applied via SecurityMiddleware

// Preflight OPTIONS
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method not allowed', 405);
    }

    // Require authenticated admin or superadmin
    $api->validateRequest(true, ['admin','superadmin']);

    $raw = file_get_contents('php://input');
    $body = json_decode($raw, true);
    error_log('[dokumentasi/update] RAW: ' . substr($raw ?? '', 0, 2000));
    if (!is_array($body)) $body = $_POST;

    // CSRF validation (after body parsed if header absent)
    if (!$__csrfChecked) { csrf_validate_or_fail($body); rate_limit_check('dokumentasi_update'); $__csrfChecked = true; }

    $id = isset($body['id']) ? (int)$body['id'] : 0;

    // Normalize only if key exists in original body
    if (array_key_exists('status_publikasi', $body)) {
        $status = $body['status_publikasi'];
        $map = [ 'published' => 'aktif', 'active' => 'aktif', 'archived' => 'nonaktif', 'inactive' => 'nonaktif', 'draft' => 'draft', 'aktif' => 'aktif', 'nonaktif' => 'nonaktif' ];
        $body['status_publikasi'] = $map[$status] ?? $status;
        $allowedStatus = ['draft','aktif','nonaktif'];
        if (!in_array($body['status_publikasi'], $allowedStatus, true)) {
            unset($body['status_publikasi']); // invalid -> ignore on update
        }
    }

    if (array_key_exists('penerima_donasi', $body)) {
        $body['penerima_donasi'] = ($body['penerima_donasi'] === '' || $body['penerima_donasi'] === null) ? null : (int)$body['penerima_donasi'];
    }
    if (array_key_exists('donasi_disalurkan', $body)) {
        $body['donasi_disalurkan'] = ($body['donasi_disalurkan'] === '' || $body['donasi_disalurkan'] === null) ? null : (int)$body['donasi_disalurkan'];
    }
    if (array_key_exists('kategori_id', $body)) {
        $body['kategori_id'] = ($body['kategori_id'] === '' || $body['kategori_id'] === null) ? null : (int)$body['kategori_id'];
    }
    // normalize optional program_donasi_id
    if (array_key_exists('program_donasi_id', $body)) {
        $body['program_donasi_id'] = ($body['program_donasi_id'] === '' || $body['program_donasi_id'] === null) ? null : (int)$body['program_donasi_id'];
    }
    // normalize featured flag (accept legacy key)
    if (array_key_exists('tampil_di_beranda', $body) && !array_key_exists('tampil_beranda', $body)) {
        $body['tampil_beranda'] = $body['tampil_di_beranda'];
    }
    if (array_key_exists('tampil_beranda', $body)) {
        $body['tampil_beranda'] = (int)!!$body['tampil_beranda'];
    }

    // Additional validation for create
    $model = new DokumentasiModel();
    if ($id > 0) {
        // True PARTIAL update: only update columns provided explicitly in the request body
    $allowed = ['judul','deskripsi','lokasi_kegiatan','tanggal_kegiatan','status_publikasi','penerima_donasi','donasi_disalurkan','kategori_id','tampil_beranda','program_donasi_id','youtube_urls'];
        $partial = [];
        foreach ($allowed as $k) {
            if (array_key_exists($k, $body)) $partial[$k] = $body[$k];
        }
        // server-side maxlength validation
        if (array_key_exists('judul', $partial)) {
            $judul = trim((string)$partial['judul']);
            if (mb_strlen($judul) > 150) {
                $api->errorResponse('Judul maksimal 150 karakter', 400);
            }
        }
        if (array_key_exists('deskripsi', $partial) && $partial['deskripsi'] !== null && $partial['deskripsi'] !== '') {
            $desk = (string)$partial['deskripsi'];
            if (mb_strlen($desk) > 5000) {
                $api->errorResponse('Deskripsi maksimal 5000 karakter', 400);
            }
        }
        // youtube_urls array validation (partial)
    if (array_key_exists('youtube_urls', $partial)) {
            $urls = $partial['youtube_urls'];
            if ($urls === null || $urls === '' || (is_array($urls) && count($urls)===0)) {
                $partial['youtube_urls'] = null;
            } else {
                if (!is_array($urls)) { $api->errorResponse('youtube_urls harus array', 400); }
                if (count($urls) > 4) { $api->errorResponse('Maksimal 4 YouTube URL', 400); }
                $clean = [];
                foreach ($urls as $u) {
                    $u = trim((string)$u);
                    if ($u==='') continue;
                    if (mb_strlen($u) > 200) { $api->errorResponse('URL YouTube terlalu panjang', 400); }
                    if (!preg_match('~^(https?:\/\/)?(www\.|m\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be)\/(watch\?v=|embed\/|v\/|shorts\/)?[A-Za-z0-9_-]{11}(?:[&?][^#]*)?(#.*)?$~i', $u)) {
                        $api->errorResponse('YouTube URL tidak valid: '.$u, 400);
                    }
                    $clean[] = $u;
                }
                $json = $clean ? json_encode($clean, JSON_UNESCAPED_SLASHES) : null;
                // reuse legacy single column youtube_url to store JSON array
                $partial['youtube_url'] = $json; // model only knows youtube_url
                unset($partial['youtube_urls']);
                // Provide count meta for FE (not stored):
                $partial['__youtube_count'] = count($clean);
            }
        }
        if (count($partial) > 0) {
            $res = $model->update($id, $partial);
        } else {
            // Fallback to merge (should rarely happen)
            $existing = $model->detail($id);
            if (!$existing['success']) {
                $api->errorResponse('Dokumentasi tidak ditemukan', 404);
            }
            $cur = $existing['data'];
            $merged = [
                'judul' => $cur['judul'] ?? null,
                'deskripsi' => $cur['deskripsi'] ?? null,
                'lokasi_kegiatan' => $cur['lokasi_kegiatan'] ?? null,
                'tanggal_kegiatan' => $cur['tanggal_kegiatan'] ?? null,
                'status_publikasi' => $cur['status_publikasi'] ?? null,
                'penerima_donasi' => $cur['penerima_donasi'] ?? null,
                'donasi_disalurkan' => $cur['donasi_disalurkan'] ?? null,
                'kategori_id' => $cur['kategori_id'] ?? null,
                'tampil_beranda' => $cur['tampil_beranda'] ?? 0,
                'program_donasi_id' => $cur['program_donasi_id'] ?? null,
                'youtube_url' => $cur['youtube_url'] ?? null,
            ];
            $res = $model->update($id, $merged);
        }
    } else {
        $missing = [];
        if (empty($body['judul'])) $missing[] = 'judul';
        if (empty($body['lokasi_kegiatan'])) $missing[] = 'lokasi_kegiatan';
        if (empty($body['tanggal_kegiatan'])) $missing[] = 'tanggal_kegiatan';
        if ($missing) {
            $api->errorResponse('Field wajib belum diisi: ' . implode(', ', $missing), 400, [ 'received' => $body ]);
        }
        // Validate simple date format YYYY-MM-DD
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$body['tanggal_kegiatan'])) {
            $api->errorResponse('Format tanggal_kegiatan tidak valid (harap gunakan YYYY-MM-DD)', 400, [ 'received' => $body ]);
        }
        // server-side maxlength validation on create
        $judul = trim((string)($body['judul'] ?? ''));
        if (mb_strlen($judul) > 150) {
            $api->errorResponse('Judul maksimal 150 karakter', 400);
        }
        if (!empty($body['deskripsi'])) {
            $desk = (string)$body['deskripsi'];
            if (mb_strlen($desk) > 5000) {
                $api->errorResponse('Deskripsi maksimal 5000 karakter', 400);
            }
        }
        // youtube_urls validation (create)
    if (array_key_exists('youtube_urls', $body)) {
            $urls = $body['youtube_urls'];
            if ($urls === null || $urls === '' || (is_array($urls) && count($urls)===0)) {
                $body['youtube_urls'] = null;
            } else {
                if (!is_array($urls)) { $api->errorResponse('youtube_urls harus array', 400); }
                if (count($urls) > 4) { $api->errorResponse('Maksimal 4 YouTube URL', 400); }
                $clean = [];
                foreach ($urls as $u) {
                    $u = trim((string)$u);
                    if ($u==='') continue;
                    if (mb_strlen($u) > 200) { $api->errorResponse('URL YouTube terlalu panjang', 400); }
                    if (!preg_match('~^(https?:\/\/)?(www\.|m\.)?(youtube\.com|youtube-nocookie\.com|youtu\.be)\/(watch\?v=|embed\/|v\/|shorts\/)?[A-Za-z0-9_-]{11}(?:[&?][^#]*)?(#.*)?$~i', $u)) {
                        $api->errorResponse('YouTube URL tidak valid: '.$u, 400);
                    }
                    $clean[] = $u;
                }
        $json = $clean ? json_encode($clean, JSON_UNESCAPED_SLASHES) : null;
        $body['youtube_url'] = $json; // store JSON array in single column
        $body['__youtube_count'] = count($clean);
        unset($body['youtube_urls']);
            }
        }
        $res = $model->create($body);
    }
    if (!empty($res['success'])) {
    // Append remaining media capacity info: need current youtube count
    $ytCount = 0;
    if (isset($body['__youtube_count'])) { $ytCount = (int)$body['__youtube_count']; }
    // For update partial flow
    if (isset($partial['__youtube_count'])) { $ytCount = (int)$partial['__youtube_count']; }
    $remainingImages = max(0, 8 - min(8,$ytCount)); // if 2 youtube -> 6 images allowed
    $res['media_limits'] = [ 'max_total' => 8, 'youtube_used' => $ytCount, 'images_allowed_now' => $remainingImages ];
    $api->successResponse($res, 'OK', 200);
    }
    // Map featured quota error to 409 Conflict for FE handling
    $msg = $res['message'] ?? 'Gagal memperbarui/membuat dokumentasi';
    $isQuota = stripos($msg, 'Maksimal 4 dokumentasi') !== false;
    if ($isQuota) {
        $api->errorResponse($msg, 409, [ 'limit_reached' => true, 'featured_forced_off' => true ]);
    }
    // Attach safe debug info to help diagnose other errors
    $debug = [
        'received' => [
            'judul' => $body['judul'] ?? null,
            'lokasi_kegiatan' => $body['lokasi_kegiatan'] ?? null,
            'tanggal_kegiatan' => $body['tanggal_kegiatan'] ?? null,
            'status_publikasi' => $body['status_publikasi'] ?? null,
            'penerima_donasi' => $body['penerima_donasi'] ?? null,
            'donasi_disalurkan' => $body['donasi_disalurkan'] ?? null,
            'kategori_id' => $body['kategori_id'] ?? null,
            'tampil_beranda' => $body['tampil_beranda'] ?? null,
            'program_donasi_id' => $body['program_donasi_id'] ?? null,
            'youtube_urls' => $body['youtube_urls'] ?? null,
        ]
    ];
    $api->errorResponse($msg, 400, $debug);
} catch (Exception $e) {
    error_log('dokumentasi/update error: '.$e->getMessage());
    $api->errorResponse('Internal error', 500, [ 'error' => $e->getMessage() ]);
}

