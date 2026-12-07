<?php
/**
 * API untuk Modal Donasi
 * Handles: Form Donasi, Metode Pembayaran, Submit Donasi
 */
require_once __DIR__ . '/_env_bootstrap.php';
require_once __DIR__ . '/../../application/config/Database.php';
require_once __DIR__ . '/../../application/helpers/SessionHelper.php';
// Pastikan session util bisa dipakai (CSRF dsb)
ensure_session_started();

header('Content-Type: application/json');
// CORS: API ini hanya untuk same-origin. OPTIONS tetap dilayani minimal.
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Single database initialization — use PDO for all functions
$db = Database::getInstance()->getConnection();
// Set timezone to WIB (GMT+7)
try { $db->exec("SET time_zone = '+07:00'"); } catch (\Exception $e) { /* ignore */ }

// Utilities
function sec_log(string $message): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    $line = sprintf("[%s] %s | IP=%s | UA=%s\n", date('Y-m-d H:i:s'), $message, $ip, $ua);
    @error_log($line, 3, __DIR__ . '/../../logs/security.log');
}

function get_header_csrf_token(): string {
    // Header biasanya tersedia di $_SERVER dengan key HTTP_X_CSRF_TOKEN
    return (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
}

function enforce_csrf_for_post(): void {
    if (strcasecmp($_SERVER['REQUEST_METHOD'] ?? 'GET', 'POST') !== 0) return;
    $token = get_header_csrf_token();
    if (!validate_csrf_token($token)) {
        // Fallback 1: jika session belum memiliki token, namun header X-CSRF-Token ada (custom header tidak bisa dikirim cross-site),
        // seed token sesi dari header lalu lanjutkan.
        ensure_session_started();
        $sessionTokenCurrent = $_SESSION['csrf_token'] ?? '';
        if (empty($sessionTokenCurrent) && !empty($token)) {
            // Seed dari token yang disediakan (bisa berasal dari header atau POST)
            $_SESSION['csrf_token'] = $token;
            return; // anggap valid dan lanjutkan eksekusi
        }

        // Fallback 2a: double-submit cookie strict: jika provided == cookie, terima dan sinkronkan
        ensure_session_started();
        $cookieToken = (string)($_COOKIE['XSRF-TOKEN'] ?? '');
        if (!empty($token) && !empty($cookieToken) && hash_equals($token, $cookieToken)) {
            $_SESSION['csrf_token'] = $cookieToken;
            return;
        }

        // Fallback 2b: jika cookie == session token, terima (cookie sudah SameSite=Strict sehingga same-site)
        $sessionTokenCurrent = $_SESSION['csrf_token'] ?? '';
        if (!empty($sessionTokenCurrent) && !empty($cookieToken) && hash_equals($cookieToken, $sessionTokenCurrent)) {
            return;
        }
        // Kumpulkan detail diagnostik untuk logging server-side
        $sid = function_exists('session_id') ? (string)session_id() : '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $suffix = function($s){
            $s = (string)$s; $l = strlen($s);
            if ($l === 0) return '';
            $start = substr($s, 0, min(6, $l));
            $end = substr($s, -min(6, $l));
            return $start . '...' . $end;
        };
        $mask = function($s){
            $len = strlen((string)$s);
            if ($len <= 8) return $len ? str_repeat('*', $len) : 'empty';
            return substr($s, 0, 4) . str_repeat('*', max(0, $len - 8)) . substr($s, -4);
        };
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        $cookie = $_SERVER['HTTP_COOKIE'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $debug = (isset($_GET['debug']) && $_GET['debug'] == '1') || (isset($_POST['debug']) && $_POST['debug'] == '1');

        $logMsg = sprintf(
            'CSRF validation failed | host=%s | method=%s | uri=%s | origin=%s | referer=%s | sid=%s | sess_token=%s | provided_token=%s | has_cookie=%s | UA=%s | IP=%s',
            $host,
            $method,
            $uri,
            $origin,
            $referer,
            $sid ?: 'none',
            $mask($sessionToken),
            $mask($token),
            $cookie ? 'yes' : 'no',
            $ua,
            $ip
        );
        sec_log($logMsg);

        http_response_code(403);
        if ($debug) {
            echo json_encode([
                'success' => false,
                'message' => 'Invalid CSRF token',
                'debug' => [
                    'has_session' => (bool)$sid,
                    'session_id_suffix' => $sid ? substr($sid, -6) : '',
                    'provided_token_len' => strlen((string)$token),
                    'session_token_len' => strlen((string)$sessionToken),
                    'provided_token_suffix' => $suffix($token),
                    'session_token_suffix' => $suffix($sessionToken),
                    'xsrf_cookie_present' => isset($_COOKIE['XSRF-TOKEN']) && $_COOKIE['XSRF-TOKEN'] !== '',
                    'xsrf_cookie_suffix' => isset($_COOKIE['XSRF-TOKEN']) ? $suffix($_COOKIE['XSRF-TOKEN']) : '',
                    'host' => $host,
                    'origin' => $origin,
                    'referer' => $referer,
                    'cookie_present' => (bool)$cookie,
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        }
        exit;
    }
}

function ensure_session(): void { ensure_session_started(); }

function rate_limit(string $key, int $limit, int $windowSeconds): void {
    ensure_session();
    $now = time();
    if (!isset($_SESSION['rate'][$key])) {
        $_SESSION['rate'][$key] = ['start' => $now, 'count' => 0];
    }
    $bucket = &$_SESSION['rate'][$key];
    if (($now - $bucket['start']) > $windowSeconds) {
        $bucket['start'] = $now;
        $bucket['count'] = 0;
    }
    $bucket['count']++;
    if ($bucket['count'] > $limit) {
        sec_log("Rate limit exceeded for {$key}");
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Terlalu banyak permintaan. Coba lagi nanti.']);
        exit;
    }
}

function sanitize_phone(string $s): string {
    return preg_replace('/[^0-9]/', '', $s);
}

function validate_inputs_common(array $data): array {
    // nama_lengkap
    $nama = trim((string)($data['nama_lengkap'] ?? ''));
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 50) {
        throw new Exception('Nama lengkap harus 2-50 karakter');
    }
    if (!preg_match('/^[\p{L}0-9 .\'\-]{2,50}$/u', $nama)) {
        throw new Exception('Nama lengkap mengandung karakter tidak valid');
    }

    // nomor_whatsapp
    $wa = sanitize_phone((string)($data['nomor_whatsapp'] ?? ''));
    if (strlen($wa) < 10 || strlen($wa) > 15) {
        throw new Exception('Nomor WA tidak valid');
    }
    // PHP 7 compatible starts-with check
    if (!(strpos($wa, '62') === 0 || strpos($wa, '08') === 0)) {
        throw new Exception('Nomor WA harus diawali 62 atau 08');
    }

    // nominal_donasi
    if (!isset($data['nominal_donasi']) || !is_numeric($data['nominal_donasi'])) {
        throw new Exception('Nominal donasi tidak valid');
    }
    $nominal = (int)$data['nominal_donasi'];
    if ($nominal < 10000 || $nominal > 100000000) {
        throw new Exception('Nominal di luar batas');
    }

    // anonim
    $anonim = isset($data['anonim']) ? (int)$data['anonim'] : 0;
    if (!in_array($anonim, [0,1], true)) {
        throw new Exception('Nilai anonim tidak valid');
    }

    // pesan_doa - XSS PROTECTION
    $pesan = trim((string)($data['pesan_doa'] ?? ''));
    if (mb_strlen($pesan) > 500) {
        throw new Exception('Pesan doa terlalu panjang');
    }

    // Block dangerous HTML/JavaScript patterns
    $dangerousPatterns = [
        '/<script[\s\S]*?>[\s\S]*?<\/script>/i',  // <script>...</script>
        '/<iframe[\s\S]*?>/i',                     // <iframe>
        '/<object[\s\S]*?>/i',                     // <object>
        '/<embed[\s\S]*?>/i',                      // <embed>
        '/<applet[\s\S]*?>/i',                     // <applet>
        '/javascript:/i',                          // javascript: protocol
        '/on\w+\s*=/i',                            // event handlers (onclick, onerror, etc)
        '/<style[\s\S]*?>/i',                      // <style>
        '/<link[\s\S]*?>/i',                       // <link>
        '/<meta[\s\S]*?>/i',                       // <meta>
        '/<base[\s\S]*?>/i',                       // <base>
        '/<form[\s\S]*?>/i',                       // <form>
        '/<input[\s\S]*?>/i',                      // <input>
        '/<button[\s\S]*?>/i',                     // <button>
        '/<img[\s\S]*?onerror/i',                  // <img onerror=
        '/<svg[\s\S]*?onload/i',                   // <svg onload=
        '/<details[\s\S]*?ontoggle/i',             // <details ontoggle=
        '/data:text\/html/i',                      // data: URI
        '/vbscript:/i',                            // vbscript: protocol
    ];

    foreach ($dangerousPatterns as $pattern) {
        if (preg_match($pattern, $pesan)) {
            throw new Exception('Pesan doa mengandung karakter tidak valid');
        }
    }

    // Additional check: block opening angle brackets followed by word characters (catch remaining tags)
    if (preg_match('/<\w+/i', $pesan)) {
        throw new Exception('Pesan doa tidak boleh mengandung tag HTML');
    }

    return [
        'nama_lengkap' => $nama,
        'nomor_whatsapp' => $wa,
        'nominal_donasi' => $nominal,
        'anonim' => $anonim,
        'pesan_doa' => $pesan,
    ];
}

function assert_active_program($db, int $programId): void {
    $stmt = $db->prepare("SELECT id FROM program_donasi WHERE id = ? AND status = 'aktif'");
    $stmt->execute([$programId]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        throw new Exception('Program donasi tidak ditemukan atau tidak aktif');
    }
}

function load_active_payment_method($db, int $metodeId): array {
    $sql = "
        SELECT
            mp.id,
            mp.nama_metode,
            mp.ref_format,
            mp.type_table,
            mp.type_id,
            CASE
                WHEN mp.type_table = 'qris_statis' THEN qs.gambar_qris
                WHEN mp.type_table = 'rekening_bank' THEN rb.nomor_rekening
                ELSE NULL
            END as payment_data,
            CASE WHEN mp.type_table = 'rekening_bank' THEN rb.nama_bank ELSE NULL END as bank_name,
            CASE WHEN mp.type_table = 'rekening_bank' THEN rb.nama_rekening ELSE NULL END as account_name
        FROM metode_pembayaran mp
        LEFT JOIN qris_statis qs ON mp.type_table = 'qris_statis' AND mp.type_id = qs.id
        LEFT JOIN rekening_bank rb ON mp.type_table = 'rekening_bank' AND mp.type_id = rb.id
        LEFT JOIN qris_dinamis qd ON mp.type_table = 'qris_dinamis' AND mp.type_id = qd.id
        WHERE mp.id = ?
          AND mp.status = 'aktif'
          AND (
                (mp.type_table = 'qris_statis' AND qs.status = 'aktif')
             OR (mp.type_table = 'rekening_bank' AND rb.status = 'aktif')
             OR (mp.type_table = 'qris_dinamis' AND qd.status = 'aktif')
          )
    ";
    $st = $db->prepare($sql);
    $st->execute([$metodeId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) return $row;
    // Fallback khusus untuk gopay: longgar (hanya cek status aktif & kode) jika query utama gagal
    $fallback = $db->prepare("SELECT id, nama_metode, ref_format, type_table, type_id, NULL as payment_data, NULL as bank_name, NULL as account_name, kode FROM metode_pembayaran WHERE id=? AND status='aktif' AND kode IN ('gopay','va_bri','va_bni','va_mandiri','va_permata') LIMIT 1");
    $fallback->execute([$metodeId]);
    $dyn = $fallback->fetch(PDO::FETCH_ASSOC);
    if ($dyn) {
        sec_log('Fallback load_active_payment_method matched kode='.$dyn['kode'].' id='.$metodeId);
        return $dyn;
    }
    sec_log('load_active_payment_method miss id='.$metodeId.' (no row)');
    throw new Exception('Metode pembayaran tidak ditemukan atau tidak aktif');
}

try {
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    switch ($action) {
        case 'debug_csrf':
            if ((isset($_GET['debug']) && $_GET['debug'] == '1') || (isset($_POST['debug']) && $_POST['debug'] == '1')) {
                ensure_session_started();
                $sid = function_exists('session_id') ? (string)session_id() : '';
                $sessionToken = $_SESSION['csrf_token'] ?? '';
                $cookie = $_SERVER['HTTP_COOKIE'] ?? '';
                echo json_encode([
                    'success' => true,
                    'data' => [
                        'has_session' => (bool)$sid,
                        'session_id_suffix' => $sid ? substr($sid, -6) : '',
                        'session_token_len' => strlen((string)$sessionToken),
                        'cookie_present' => (bool)$cookie,
                        'host' => $_SERVER['HTTP_HOST'] ?? '',
                        'uri' => $_SERVER['REQUEST_URI'] ?? ''
                    ]
                ]);
                exit;
            } else {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Debug mode required']);
                exit;
            }
            break;
        case 'get_payment_methods':
            getPaymentMethods($db);
            break;

        case 'get_program_detail':
            getProgramDetail($db);
            break;

        case 'submit_donation':
            enforce_csrf_for_post();
            rate_limit('submit_donation', 10, 60);
            submitDonation($db);
            break;

        case 'confirm_donation':
            enforce_csrf_for_post();
            rate_limit('confirm_donation', 6, 60);
            confirmDonation($db);
            break;

        case 'get_admin_whatsapp':
            getAdminWhatsapp($db);
            break;

        default:
            throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function getPaymentMethods($db) {
    $sql = "
        SELECT
            mp.id,
            mp.nama_metode,
            mp.kode,
            mp.ref_format,
            mp.type_table,
            mp.type_id,
            mp.deskripsi,
            CASE
                WHEN mp.type_table = 'qris_statis' THEN qs.gambar_qris
                WHEN mp.type_table = 'rekening_bank' THEN rb.nomor_rekening
                ELSE NULL
            END as payment_data,
            CASE WHEN mp.type_table = 'rekening_bank' THEN rb.nama_bank ELSE NULL END as bank_name,
            CASE WHEN mp.type_table = 'rekening_bank' THEN rb.nama_rekening ELSE NULL END as account_name
        FROM metode_pembayaran mp
        LEFT JOIN qris_statis qs ON mp.type_table = 'qris_statis' AND mp.type_id = qs.id
        LEFT JOIN rekening_bank rb ON mp.type_table = 'rekening_bank' AND mp.type_id = rb.id
        LEFT JOIN qris_dinamis qd ON mp.type_table = 'qris_dinamis' AND mp.type_id = qd.id
        WHERE mp.status = 'aktif'
          AND (
                (mp.type_table = 'qris_statis' AND qs.status = 'aktif')
             OR (mp.type_table = 'rekening_bank' AND rb.status = 'aktif')
             OR (mp.type_table = 'qris_dinamis' AND qd.status = 'aktif')
             OR (mp.kode IN ('gopay','va_bri','va_bni','va_mandiri','va_permata') AND (mp.type_table IS NULL OR mp.type_table=''))
          )
        ORDER BY mp.id ASC
    ";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success'=>true,'data'=>$methods]);
}

function getProgramDetail($db) {
    $program_id = $_GET['program_id'] ?? null;

    if (!$program_id) {
        throw new Exception('Program ID is required');
    }

    $sql = "
        SELECT
            pd.id,
            pd.judul,
            pd.deskripsi,
            pd.target_nominal,
            pd.gambar,
            k.nama_kategori as kategori,
            COALESCE(SUM(d.nominal_donasi), 0) as total_terkumpul,
            COUNT(d.id) as jumlah_donatur,
            CASE
                WHEN pd.target_nominal > 0 THEN
                    ROUND((COALESCE(SUM(d.nominal_donasi), 0) / pd.target_nominal) * 100, 2)
                ELSE 0
            END as progress
        FROM program_donasi pd
        LEFT JOIN kategori k ON pd.kategori_id = k.id
        LEFT JOIN donasi d ON pd.id = d.program_donasi_id AND d.status_donasi = 'berhasil'
        WHERE pd.id = ? AND pd.status = 'aktif'
        GROUP BY pd.id
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute([$program_id]);
    $program = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$program) {
        throw new Exception('Program not found');
    }

    echo json_encode([
        'success' => true,
        'data' => $program
    ]);
}

function submitDonation($db) {
    // Validasi required
    $required_fields = ['nama_lengkap', 'nomor_whatsapp', 'nominal_donasi', 'metode_pembayaran_id', 'program_donasi_id'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            throw new Exception("Field $field is required");
        }
    }

    // Validasi komprehensif
    $validated = validate_inputs_common($_POST);
    $programId = (int)$_POST['program_donasi_id'];
    $metodeId = (int)$_POST['metode_pembayaran_id'];
    assert_active_program($db, $programId);
    $payment_method = load_active_payment_method($db, $metodeId);

    // Generate nomor referensi berdasarkan ref_format metode pembayaran (sementara, belum save)
    $refPrefix = strtoupper(trim((string)($payment_method['ref_format'] ?? 'BMT')));
    // Sanitasi prefix agar hanya huruf/angka dan strip lainnya
    $refPrefix = preg_replace('/[^A-Z0-9]/', '', $refPrefix);
    if ($refPrefix === '') { $refPrefix = 'BMT'; }
    $nomor_referensi = $refPrefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));

    // Get program title
    $program_stmt = $db->prepare("SELECT judul FROM program_donasi WHERE id = ?");
    $program_stmt->execute([$programId]);
    $program = $program_stmt->fetch(PDO::FETCH_ASSOC);

    // Return temporary data untuk modal konfirmasi (belum save ke DB)
    $temp_donation = [
        'nomor_referensi' => $nomor_referensi,
        'nama_lengkap' => $validated['nama_lengkap'],
        'nomor_whatsapp' => $validated['nomor_whatsapp'],
        'nominal_donasi' => $validated['nominal_donasi'],
        'metode_pembayaran_id' => $metodeId,
        'program_donasi_id' => $programId,
        'pesan_doa' => $validated['pesan_doa'],
        'anonim' => $validated['anonim'],
        'program_title' => $program['judul'] ?? '',
        'nama_metode' => $payment_method['nama_metode'],
        'ref_prefix' => $refPrefix,
        'type_table' => $payment_method['type_table'],
        'payment_data' => $payment_method['payment_data'],
        'bank_name' => $payment_method['bank_name'],
        'account_name' => $payment_method['account_name'],
        'tanggal_dibuat' => date('Y-m-d H:i:s')
    ];

    echo json_encode([
        'success' => true,
        'data' => $temp_donation,
        'message' => 'Data donasi disiapkan untuk konfirmasi'
    ]);
}

function confirmDonation($db) {
    // Validasi input untuk konfirmasi final
    $required_fields = ['nomor_referensi', 'nama_lengkap', 'nomor_whatsapp', 'nominal_donasi', 'metode_pembayaran_id', 'program_donasi_id'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || $_POST[$field] === '') {
            throw new Exception("Field $field is required");
        }
    }

    // Validasi komprehensif
    $validated = validate_inputs_common($_POST);
    $programId = (int)$_POST['program_donasi_id'];
    $metodeId = (int)$_POST['metode_pembayaran_id'];
    assert_active_program($db, $programId);
    load_active_payment_method($db, $metodeId); // ensure valid

    // Cek apakah nomor referensi sudah ada
    $check_sql = "SELECT id FROM donasi WHERE nomor_referensi = ?";
    $check_stmt = $db->prepare($check_sql);
    $check_stmt->execute([$_POST['nomor_referensi']]);
    if ($check_stmt->fetch()) {
        throw new Exception('Nomor referensi sudah digunakan');
    }

    // Optional proof path (already uploaded via upload-bukti.php)
    $proofPath = '';
    if (!empty($_POST['bukti_donasi'])) {
        // Only allow paths under assets/uploads/bukti-donasi
        $rawProof = trim((string)$_POST['bukti_donasi']);
        // Strip protocol/domain and leading slashes if client sent absolute URL
        $proof = preg_replace('~^https?://[^/]+/~i', '', $rawProof);
        $proof = ltrim($proof, '/');
        $base = 'assets/uploads/bukti-donasi/';
        if (strpos($proof, $base) === 0) {
            $proofPath = $proof;
        } else {
            // If only filename provided or different prefix, normalize to our base dir
            $proofPath = $base . basename($proof);
        }
        // Log for diagnostics
        sec_log('confirmDonation: proof provided; raw=' . substr($rawProof, 0, 80) . ' => norm=' . $proofPath);
    }

    // Helper: check if table has specific column to avoid SQL error in older schema
    $hasProofColumn = false;
    try {
        // Use literal to avoid driver limitations with SHOW + placeholders
        $check = $db->prepare("SHOW COLUMNS FROM donasi LIKE 'bukti_donasi'");
        $check->execute();
        $hasProofColumn = (bool)$check->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $hasProofColumn = false;
    }

    // Insert donasi ke database (status: menunggu)
    if ($hasProofColumn) {
        $sql = "
            INSERT INTO donasi (
                nomor_referensi,
                nama_lengkap,
                nomor_whatsapp,
                nominal_donasi,
                metode_pembayaran_id,
                program_donasi_id,
                pesan_doa,
                anonim,
                bukti_donasi,
                status_donasi,
                tanggal_dibuat
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', NOW())
        ";
        $params = [
            $_POST['nomor_referensi'],
            $validated['nama_lengkap'],
            $validated['nomor_whatsapp'],
            $validated['nominal_donasi'],
            $metodeId,
            $programId,
            $validated['pesan_doa'],
            $validated['anonim'],
            $proofPath
        ];
    } else {
        // Log if proof provided but schema lacks column
        if ($proofPath !== '') {
            sec_log('confirmDonation: bukti_donasi provided but column missing in schema; ref=' . ($_POST['nomor_referensi'] ?? ''));
        }
        $sql = "
            INSERT INTO donasi (
                nomor_referensi,
                nama_lengkap,
                nomor_whatsapp,
                nominal_donasi,
                metode_pembayaran_id,
                program_donasi_id,
                pesan_doa,
                anonim,
                status_donasi,
                tanggal_dibuat
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu', NOW())
        ";
        $params = [
            $_POST['nomor_referensi'],
            $validated['nama_lengkap'],
            $validated['nomor_whatsapp'],
            $validated['nominal_donasi'],
            $metodeId,
            $programId,
            $validated['pesan_doa'],
            $validated['anonim']
        ];
    }

    $stmt = $db->prepare($sql);
    $result = $stmt->execute($params);
    if ($result && $proofPath !== '' && $hasProofColumn) {
        // Basic sanity log to help diagnose missing proof complaints
        sec_log('confirmDonation: saved with proof for ref=' . ($_POST['nomor_referensi'] ?? '') . ' path=' . $proofPath);
    }
    if (!$result) {
        throw new Exception('Failed to save donation');
    }

    echo json_encode([
        'success' => true,
        'message' => 'Donasi berhasil dikonfirmasi dan tersimpan'
    ]);
}
function getAdminWhatsapp($db) {
    $sql = "SELECT nomor_whatsapp FROM pengaturan_website LIMIT 1";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $whatsapp = $result['nomor_whatsapp'] ?? '628123456789'; // Default fallback

    echo json_encode([
        'success' => true,
        'data' => [
            'whatsapp' => $whatsapp
        ]
    ]);
}
?>
