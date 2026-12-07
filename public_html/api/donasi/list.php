<?php
/**
 * API Endpoint untuk List Donasi
 * BMT Bina Ummah - Donation List API (Real Database)
 */

require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../application/helpers/RateLimitHelper.php';
ensure_session_started();
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $scheme . ($_SERVER['HTTP_HOST'] ?? '');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self';");
header('Access-Control-Allow-Origin: ' . $host);
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token, Accept');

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

if (!is_admin_authenticated(['admin','super_admin','superadmin'])) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Forbidden']); exit; }
$role = strtolower($_SESSION['user_role'] ?? '');
$isSuperAdmin = in_array($role, ['superadmin','super_admin'], true);
if (!rate_limit_allow('legacy_donasi_list', 60, 60)) { http_response_code(429); echo json_encode(['success'=>false,'message'=>'Terlalu banyak permintaan']); exit; }
$csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

require_once '../../../application/config/Database.php';

try {
    // Get query parameters with defaults
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = isset($_GET['limit']) ? max(1, min(100, intval($_GET['limit']))) : 10;
    // Export flag: when true, return all filtered data (no pagination)
    $exportFlag = isset($_GET['export']) ? trim((string)$_GET['export']) : '';
    $isExport = ($exportFlag === '1' || strcasecmp($exportFlag, 'true') === 0 || strcasecmp($exportFlag, 'yes') === 0);
    if ($isExport && !validate_csrf_token($csrfHeader)) { $isExport = false; }
    $status = isset($_GET['status']) ? $_GET['status'] : 'all';
    $dateRange = isset($_GET['dateRange']) ? $_GET['dateRange'] : 'all';
    $amount = isset($_GET['amount']) ? $_GET['amount'] : 'all';
    $method = isset($_GET['method']) ? $_GET['method'] : 'all';
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $startDate = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
    $endDate = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';
    // Optional filter by program (donasi per program)
    $programId = isset($_GET['program_id']) ? trim($_GET['program_id']) : '';

    // Calculate offset (ignored when export is requested)
    $offset = ($page - 1) * $limit;

    // Get database connection
    $db = Database::getInstance()->getConnection();

    // Build base query
    $baseQuery = "
        SELECT
            d.id,
            d.nomor_referensi as ref,
            d.nama_lengkap as donor_name,
            '' as donor_email,
            d.nomor_whatsapp as donor_phone,
            d.nominal_donasi as amount,
            COALESCE(pd.judul, 'Program Tidak Dikenal') as program,
            d.program_donasi_id as program_id,
            d.metode_pembayaran_id as payment_method_id,
            CASE
                WHEN d.metode_pembayaran_id = 1 THEN 'qris_statis'
                WHEN d.metode_pembayaran_id = 2 THEN 'qris_dinamis'
                WHEN d.metode_pembayaran_id = 3 THEN 'bank_muamalat'
                ELSE 'qris_statis'
            END as payment_method,
            '' as payment_proof,
            CASE d.status_donasi
                WHEN 'berhasil' THEN 'verified'
                WHEN 'menunggu' THEN 'pending'
                WHEN 'gagal' THEN 'rejected'
                ELSE 'pending'
            END as status,
            d.pesan_doa as notes,
            d.tanggal_dibuat as created_at,
            d.tanggal_verifikasi as verified_at,
            d.tanggal_gagal as rejected_at,
            'Admin' as verified_by
        FROM donasi d
        LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
        WHERE 1=1
    ";

    // Build WHERE conditions
    $whereConditions = [];
    $params = [];

    // Filter by status (supports API aliases and DB-native values)
    if ($status !== 'all') {
        $statusLower = strtolower(trim($status));
        $mapApiToDb = [
            'verified' => 'berhasil',
            'pending' => 'menunggu',
            'rejected' => 'gagal',
        ];
        $validDb = ['berhasil','menunggu','gagal'];
        $dbStatus = isset($mapApiToDb[$statusLower]) ? $mapApiToDb[$statusLower]
                   : (in_array($statusLower, $validDb, true) ? $statusLower : '');
        if ($dbStatus !== '') {
            $whereConditions[] = "d.status_donasi = ?";
            $params[] = $dbStatus;
        }
    }

    // Filter by payment method (supports multiple aliases)
    if ($method !== 'all' && $method !== '') {
        $methodLower = strtolower(trim((string)$method));
        $methodId = null;
        $inIds = null;

        if (ctype_digit($methodLower)) {
            $methodId = (int)$methodLower;
        } else {
            switch ($methodLower) {
                case '1': case 'qris_statis':
                    $methodId = 1; break;
                case '2': case 'qris_dinamis':
                    $methodId = 2; break;
                case '3': case 'bank_muamalat': case 'bank': case 'transfer': case 'transfer bank':
                    $methodId = 3; break;
                case 'qris': case 'qris_all':
                    $inIds = [1,2]; break;
                default:
                    // Unrecognized labels (e-wallet, cash, etc.) — do not filter to avoid hiding all data
                    $methodId = null; $inIds = null;
            }
        }

        if ($methodId !== null) {
            $whereConditions[] = "d.metode_pembayaran_id = ?";
            $params[] = $methodId;
        } elseif (is_array($inIds) && !empty($inIds)) {
            $placeholders = implode(',', array_fill(0, count($inIds), '?'));
            $whereConditions[] = "d.metode_pembayaran_id IN ($placeholders)";
            $params = array_merge($params, $inIds);
        }
    }

    // Filter by date range (created_at/tanggal_dibuat)
    if ($startDate !== '' && $endDate !== '') {
        $whereConditions[] = "DATE(d.tanggal_dibuat) BETWEEN ? AND ?";
        $params[] = $startDate;
        $params[] = $endDate;
    } elseif ($startDate !== '') {
        $whereConditions[] = "DATE(d.tanggal_dibuat) >= ?";
        $params[] = $startDate;
    } elseif ($endDate !== '') {
        $whereConditions[] = "DATE(d.tanggal_dibuat) <= ?";
        $params[] = $endDate;
    }

    // Filter by program_id
    if ($programId !== '') {
        if (ctype_digit((string)$programId)) {
            $whereConditions[] = "d.program_donasi_id = ?";
            $params[] = (int)$programId;
        } else {
            // If non-numeric, try match by program title
            $whereConditions[] = "pd.judul LIKE ?";
            $params[] = '%' . $programId . '%';
        }
    }

    // Filter by search (name, reference, program title, WhatsApp number)
    if (!empty($search)) {
        $searchTerm = '%' . $search . '%';
        $digitsOnly = preg_replace('/\D+/', '', $search);

        $orConds = [];
        $orParams = [];

        $orConds[] = 'd.nama_lengkap LIKE ?';
        $orParams[] = $searchTerm;

        $orConds[] = 'd.nomor_referensi LIKE ?';
        $orParams[] = $searchTerm;

        $orConds[] = 'pd.judul LIKE ?';
        $orParams[] = $searchTerm;

        $orConds[] = 'd.nomor_whatsapp LIKE ?';
        $orParams[] = $searchTerm;

        if ($digitsOnly !== '') {
            $orConds[] = "REPLACE(REPLACE(REPLACE(d.nomor_whatsapp, ' ', ''), '-', ''), '+', '') LIKE ?";
            $orParams[] = '%' . $digitsOnly . '%';
        }

        $whereConditions[] = '(' . implode(' OR ', $orConds) . ')';
        $params = array_merge($params, $orParams);
    }

    // Add WHERE conditions to query
    if (!empty($whereConditions)) {
        $baseQuery .= " AND " . implode(" AND ", $whereConditions);
    }

    // Get total count (with current filters)
    $countQuery = "
        SELECT COUNT(*)
        FROM donasi d
        LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
        WHERE 1=1
    ";

    if (!empty($whereConditions)) {
        $countQuery .= " AND " . implode(" AND ", $whereConditions);
    }

    $countStmt = $db->prepare($countQuery);
    $countStmt->execute($params);
    $totalRecords = (int)$countStmt->fetchColumn();

    // Get total count of all donations regardless of any filters (global total)
    $countAllQuery = "SELECT COUNT(*) FROM donasi";
    $countAllStmt = $db->query($countAllQuery);
    $totalRecordsAll = (int)$countAllStmt->fetchColumn();

    // Sorting: support sort_by and sort_dir with whitelist mapping
    $sortBy = isset($_GET['sort_by']) ? trim($_GET['sort_by']) : '';
    $sortDir = isset($_GET['sort_dir']) ? strtolower(trim($_GET['sort_dir'])) : '';
    $sortDir = ($sortDir === 'asc' || $sortDir === 'desc') ? $sortDir : '';

    // Map allowed sort_by to SQL expressions (SAFE WHITELIST)
    $statusAwareTimestamp = "CASE
        WHEN d.status_donasi = 'berhasil' THEN d.tanggal_verifikasi
        WHEN d.status_donasi = 'gagal' THEN d.tanggal_gagal
        ELSE d.tanggal_dibuat
    END";

    $sortMap = [
        'created_at' => $statusAwareTimestamp,
        'ref'        => 'd.nomor_referensi',
        'donor_name' => 'd.nama_lengkap',
        'amount'     => 'd.nominal_donasi',
        'program'    => 'pd.judul',
        'status'     => 'd.status_donasi'
    ];

    if ($sortBy !== '' && isset($sortMap[$sortBy])) {
        $dir = $sortDir !== '' ? strtoupper($sortDir) : 'ASC';
        $baseQuery .= " ORDER BY {$sortMap[$sortBy]} {$dir}";
    } else {
        // Default: status-aware timestamp (newest first)
        $baseQuery .= " ORDER BY {$statusAwareTimestamp} DESC";
    }

    if (!$isExport) {
        $baseQuery .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
    }

    // Execute main query
    $stmt = $db->prepare($baseQuery);
    $stmt->execute($params);
    $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format data
    $maskFn = function($wa){ $wa = preg_replace('/[^0-9]/','',(string)$wa); $len=strlen($wa); if($len<=6) return $len?str_repeat('*',$len):''; return substr($wa,0,4).str_repeat('*',max(0,$len-7)).substr($wa,-3); };
    $paginatedDonations = array_map(function($donation) use($isSuperAdmin,$maskFn) {
        if (!$isSuperAdmin && !empty($donation['donor_phone'])) {
            $donation['donor_phone'] = $maskFn($donation['donor_phone']);
        }
        return [
            'id' => (int)$donation['id'],
            'ref' => $donation['ref'],
            'donor_name' => $donation['donor_name'],
            'donor_email' => $donation['donor_email'],
            'donor_phone' => $donation['donor_phone'],
            'amount' => (int)$donation['amount'],
            'program' => $donation['program'],
            'program_id' => (int)$donation['program_id'],
            'payment_method_id' => (int)$donation['payment_method_id'],
            'payment_method' => $donation['payment_method'],
            'payment_proof' => $donation['payment_proof'],
            'status' => $donation['status'],
            'notes' => $donation['notes'],
            'created_at' => $donation['created_at'],
            'verified_at' => $donation['verified_at'],
            'rejected_at' => $donation['rejected_at'],
            'verified_by' => $donation['verified_by']
        ];
    }, $donations);

    // Calculate pagination info
    if ($isExport) {
        // For export, reflect full dataset with single page
        $totalPages = 1;
        $hasNextPage = false;
        $hasPrevPage = false;
        // For consistency, override page/limit to represent all rows
        $page = 1;
        $limitForMeta = max(1, $totalRecords);
        $showingStart = $totalRecords > 0 ? 1 : 0;
        $showingEnd = $totalRecords;
    } else {
        $totalPages = ceil($totalRecords / $limit);
        $hasNextPage = $page < $totalPages;
        $hasPrevPage = $page > 1;
        $limitForMeta = $limit;
        $showingStart = $totalRecords > 0 ? $offset + 1 : 0;
        $showingEnd = min($offset + $limit, $totalRecords);
    }

    // Format response
    $response = [
        'success' => true,
        'data' => $paginatedDonations,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'per_page' => $isExport ? $limitForMeta : $limit,
            'total_records' => $totalRecords,
            'total_records_all' => $totalRecordsAll,
            'has_next_page' => $hasNextPage,
            'has_prev_page' => $hasPrevPage,
            'showing_start' => $showingStart,
            'showing_end' => $showingEnd
        ],
        'filters' => [
            'status' => $status,
            'date_range' => $dateRange,
            'amount' => $amount,
            'method' => $method,
            'search' => $search,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'program_id' => $programId,
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ];

    // Add some delay to simulate real database query
    usleep(100000); // 100ms delay

    echo json_encode($response);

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
