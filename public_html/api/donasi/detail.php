<?php
/**
 * API Endpoint untuk Detail Donasi
 * BMT Bina Ummah - Donation Detail API (Real Database)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

require_once '../../../application/config/Database.php';

try {
    // Get donation ID from various sources
    $donationId = null;

    // Check if ID is in URL path
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));

    // Check if last part is numeric
    if (count($pathParts) > 0 && is_numeric(end($pathParts))) {
        $donationId = (int)end($pathParts);
    }

    // Fallback to query parameter
    if (!$donationId) {
        $donationId = isset($_GET['id']) ? (int)$_GET['id'] : null;
    }

    if (!$donationId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid donation ID',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    // Get database connection
    $db = Database::getInstance()->getConnection();

    // Get donation details (without optional bukti_donasi first)
    $query = "
        SELECT
            d.id,
            d.nomor_referensi,
            d.nama_lengkap,
            d.nomor_whatsapp,
            d.nominal_donasi,
            COALESCE(pd.judul, 'Program Tidak Dikenal') as program_nama,
            d.program_donasi_id,
            d.metode_pembayaran_id,
            CASE
                WHEN d.metode_pembayaran_id = 1 THEN 'QRIS Statis'
                WHEN d.metode_pembayaran_id = 2 THEN 'QRIS Dinamis'
                WHEN d.metode_pembayaran_id = 3 THEN 'Bank Muamalat'
                ELSE 'QRIS Statis'
            END as metode_pembayaran,
            d.status_donasi,
            d.pesan_doa,
            d.tanggal_dibuat,
            d.tanggal_verifikasi,
            d.tanggal_gagal,
            d.anonim,
            d.alasan_gagal
        FROM donasi d
        LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
        WHERE d.id = ?
    ";

    $stmt = $db->prepare($query);
    $stmt->execute([$donationId]);
    $donation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$donation) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'error' => 'Donation not found',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit();
    }

    // Try to load optional bukti_donasi if column exists
    $proofPath = null;
    try {
        $check = $db->prepare("SHOW COLUMNS FROM donasi LIKE 'bukti_donasi'");
        $check->execute();
        $hasProof = (bool)$check->fetch(PDO::FETCH_ASSOC);
        if ($hasProof) {
            $st = $db->prepare("SELECT bukti_donasi FROM donasi WHERE id = ?");
            $st->execute([(int)$donation['id']]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row && isset($row['bukti_donasi'])) {
                $proofPath = $row['bukti_donasi'];
            }
        }
    } catch (Exception $e) {
        // ignore; older schema without column
        $proofPath = null;
    }

    // Fallback: if DB field empty but file exists in uploads by reference prefix
    if (!$proofPath && !empty($donation['nomor_referensi'])) {
        try {
            $baseDir = realpath(__DIR__ . '/../../'); // public_html
            $dir = $baseDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'bukti-donasi';
            if (is_dir($dir) && is_readable($dir)) {
                $prefix = preg_replace('/[^A-Za-z0-9\-]/', '', (string)$donation['nomor_referensi']);
                $allowedExt = ['jpg','jpeg','png','webp'];
                $dh = opendir($dir);
                if ($dh) {
                    while (($file = readdir($dh)) !== false) {
                        if ($file === '.' || $file === '..') continue;
                        $lower = strtolower($file);
                        $hasExt = false; foreach ($allowedExt as $ext) { if (substr($lower, -strlen($ext)) === $ext) { $hasExt = true; break; } }
                        if (!$hasExt) continue;
                        if (strpos($file, $prefix . '_') === 0) {
                            $proofPath = 'assets/uploads/bukti-donasi/' . $file;
                            break;
                        }
                    }
                    closedir($dh);
                }
            }
        } catch (Exception $e) { /* noop */ }
    }

    // Format response
    $formattedDonation = [
        'id' => (int)$donation['id'],
        'ref' => $donation['nomor_referensi'],
        'donor_name' => $donation['nama_lengkap'],
        'donor_phone' => $donation['nomor_whatsapp'],
        'amount' => (int)$donation['nominal_donasi'],
        'program' => $donation['program_nama'],
        'program_id' => (int)$donation['program_donasi_id'],
        'payment_method_id' => isset($donation['metode_pembayaran_id']) ? (int)$donation['metode_pembayaran_id'] : null,
        'payment_method' => $donation['metode_pembayaran'],
        'status' => $donation['status_donasi'] === 'berhasil' ? 'verified' :
                   ($donation['status_donasi'] === 'menunggu' ? 'pending' : 'rejected'),
        'notes' => $donation['pesan_doa'],
        'created_at' => $donation['tanggal_dibuat'],
        'verified_at' => $donation['tanggal_verifikasi'],
        'rejected_at' => $donation['tanggal_gagal'],
        'is_anonymous' => (bool)$donation['anonim'],
        // Map alasan penolakan dari database bila status gagal
        'alasan_gagal' => ($donation['status_donasi'] === 'gagal') ? ($donation['alasan_gagal'] ?? null) : null,
        // Optional proof image path relative to public_html
        'bukti_donasi' => $proofPath
    ];

    echo json_encode([
        'success' => true,
        'data' => $formattedDonation,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
