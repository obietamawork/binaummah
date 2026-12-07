<?php
/**
 * Pesan Doa API - Real Data from Database
 * Displays prayer messages from successful donations with anonymous handling
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Load .env for direct API access
    require_once __DIR__ . '/_env_bootstrap.php';
    // Use existing database configuration
    require_once __DIR__ . '/../../application/config/Database.php';

    $database = Database::getInstance();
    $pdo = $database->getConnection();

    // Set timezone to WIB (GMT+7)
    $pdo->exec("SET time_zone = '+07:00'");

    // Get query parameters
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 6;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

    // Query for real prayer messages from successful donations
    $sql = "
        SELECT
            d.id,
            d.pesan_doa,
            d.nama_lengkap,
            d.anonim,
            d.nominal_donasi,
            d.status_donasi,
            CONVERT_TZ(d.tanggal_dibuat, '+00:00', '+07:00') as tanggal_dibuat,
            CONVERT_TZ(d.tanggal_verifikasi, '+00:00', '+07:00') as tanggal_verifikasi,
            p.judul as program_title,
            p.id as program_id
        FROM donasi d
        LEFT JOIN program_donasi p ON d.program_donasi_id = p.id
        WHERE d.pesan_doa IS NOT NULL
        AND d.pesan_doa != ''
        AND d.pesan_doa != ' '
        AND d.status_donasi = 'berhasil'
        ORDER BY d.tanggal_verifikasi DESC, d.tanggal_dibuat DESC
        LIMIT {$limit} OFFSET {$offset}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total count for pagination
    $countSql = "
        SELECT COUNT(*) as total
        FROM donasi d
        WHERE d.pesan_doa IS NOT NULL
        AND d.pesan_doa != ''
        AND d.pesan_doa != ' '
        AND d.status_donasi = 'berhasil'
    ";

    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute();
    $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Format data for frontend
    foreach ($messages as &$message) {
        // Format currency
        $message['nominal_formatted'] = 'Rp ' . number_format($message['nominal_donasi'], 0, ',', '.');

        // Format dates to WIB
        if ($message['tanggal_dibuat']) {
            $message['tanggal_dibuat_formatted'] = date('d M Y, H:i', strtotime($message['tanggal_dibuat'])) . ' WIB';
        }

        if ($message['tanggal_verifikasi']) {
            $message['tanggal_verifikasi_formatted'] = date('d M Y, H:i', strtotime($message['tanggal_verifikasi'])) . ' WIB';
        }

        // Clean and sanitize message - XSS PROTECTION
        $message['pesan_doa'] = htmlspecialchars(trim($message['pesan_doa']), ENT_QUOTES, 'UTF-8');

        // Sanitize names - XSS PROTECTION
        $namaLengkap = htmlspecialchars($message['nama_lengkap'], ENT_QUOTES, 'UTF-8');
        $message['display_name'] = $message['anonim'] == 1 ? 'Hamba Allah' : $namaLengkap;

        // Keep original name in database (not modified) but sanitized for output
        $message['original_name'] = $namaLengkap;

        // Sanitize program title - XSS PROTECTION
        if (isset($message['program_title'])) {
            $message['program_title'] = htmlspecialchars($message['program_title'], ENT_QUOTES, 'UTF-8');
        }
    }

    // Calculate pagination info
    $hasMore = ($offset + $limit) < $totalCount;
    $totalPages = ceil($totalCount / $limit);
    $currentPage = floor($offset / $limit) + 1;

    echo json_encode([
        'success' => true,
        'message' => 'Prayer messages loaded successfully',
        'data' => $messages,
        'pagination' => [
            'total' => (int)$totalCount,
            'count' => count($messages),
            'limit' => $limit,
            'offset' => $offset,
            'has_more' => $hasMore,
            'total_pages' => $totalPages,
            'current_page' => $currentPage
        ],
        'timestamp' => date('Y-m-d H:i:s') . ' WIB'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s') . ' WIB'
    ]);
}
?>
