<?php
/**
 * DonasiModel - Admin Donasi Model
 * BMT Bina Ummah - Admin Donation Data Management (Using Database Singleton)
 */



require_once __DIR__ . '/../../../config/Database.php';

class DonasiModel {

    protected $table = 'donasi';

    public function __construct() {
        // Constructor kosong karena menggunakan Database singleton
    }

    /**
     * Get donations list with pagination and filters
     */
    public function getList($filters = []) {
        $db = Database::getInstance()->getConnection();

        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? 10;
        $status = $filters['status'] ?? 'all';
        $search = $filters['search'] ?? '';
        $dateRange = $filters['date_range'] ?? 'all';

        $offset = ($page - 1) * $limit;

        // Build WHERE conditions
        $whereConditions = ['1=1'];
        $params = [];

        // Status filter
        if ($status !== 'all') {
            $dbStatus = '';
            switch ($status) {
                case 'verified':
                    $dbStatus = 'berhasil';
                    break;
                case 'pending':
                    $dbStatus = 'menunggu';
                    break;
                case 'rejected':
                    $dbStatus = 'gagal';
                    break;
            }
            if ($dbStatus) {
                $whereConditions[] = 'd.status_donasi = ?';
                $params[] = $dbStatus;
            }
        }

        // Search filter
        if (!empty($search)) {
            $whereConditions[] = '(d.nama_lengkap LIKE ? OR d.nomor_referensi LIKE ? OR pd.judul LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        // Date range filter
        if ($dateRange !== 'all') {
            switch ($dateRange) {
                case 'today':
                    $whereConditions[] = 'DATE(d.tanggal_dibuat) = CURDATE()';
                    break;
                case 'week':
                    $whereConditions[] = 'd.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                    break;
                case 'month':
                    $whereConditions[] = 'd.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                    break;
            }
        }

        $whereClause = implode(' AND ', $whereConditions);

        // Get total count
        $countQuery = "
            SELECT COUNT(*) as total
            FROM donasi d
            LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
            WHERE $whereClause
        ";
        $countStmt = $db->prepare($countQuery);
        $countStmt->execute($params);
        $totalRecords = (int)$countStmt->fetchColumn();


        // Get paginated data
        $query = "
            SELECT
                d.id,
                d.nomor_referensi,
                d.nama_lengkap,
                d.nomor_whatsapp,
                d.nominal_donasi,
                COALESCE(pd.judul, 'Program Tidak Dikenal') as program_nama,
                d.program_donasi_id,
                CASE
                    WHEN d.metode_pembayaran_id = 1 THEN 'Transfer Bank'
                    WHEN d.metode_pembayaran_id = 2 THEN 'QRIS'
                    WHEN d.metode_pembayaran_id = 3 THEN 'E-Wallet'
                    ELSE 'Transfer Bank'
                END as metode_pembayaran,
                d.status_donasi,
                d.pesan_doa,
                d.tanggal_dibuat,
                d.tanggal_verifikasi,
                d.tanggal_gagal,
                d.anonim
            FROM donasi d
            LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
            WHERE $whereClause
            ORDER BY d.tanggal_dibuat DESC
            LIMIT ? OFFSET ?
        ";

        $dataParams = array_merge($params, [$limit, $offset]);
        $stmt = $db->prepare($query);
        $stmt->execute($dataParams);
        $donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Format data for frontend
        $formattedDonations = array_map(function($donation) {
            return [
                'id' => (int)$donation['id'],
                'ref' => $donation['nomor_referensi'],
                'donor_name' => $donation['nama_lengkap'],
                'donor_phone' => $donation['nomor_whatsapp'],
                'amount' => (int)$donation['nominal_donasi'],
                'program' => $donation['program_nama'],
                'program_id' => (int)$donation['program_donasi_id'],
                'payment_method' => $this->mapPaymentMethod($donation['metode_pembayaran']),
                'status' => $this->mapStatus($donation['status_donasi']),
                'notes' => $donation['pesan_doa'],
                'created_at' => $donation['tanggal_dibuat'],
                'verified_at' => $donation['tanggal_verifikasi'],
                'rejected_at' => $donation['tanggal_gagal'],
                'is_anonymous' => (bool)$donation['anonim']
            ];
        }, $donations);

        // Calculate pagination
        $totalPages = ceil($totalRecords / $limit);

        return [
            'data' => $formattedDonations,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'per_page' => $limit,
                'total_records' => $totalRecords,
                'has_next_page' => $page < $totalPages,
                'has_prev_page' => $page > 1,
                'showing_start' => $totalRecords > 0 ? $offset + 1 : 0,
                'showing_end' => min($offset + $limit, $totalRecords)
            ]
        ];
    }

    /**
     * Get donation by ID
     */
    public function getById($id) {
        $db = Database::getInstance()->getConnection();

        $query = "
            SELECT
                d.*,
                COALESCE(pd.judul, 'Program Tidak Dikenal') as program_nama,
                CASE
                    WHEN d.metode_pembayaran_id = 1 THEN 'Transfer Bank'
                    WHEN d.metode_pembayaran_id = 2 THEN 'QRIS'
                    WHEN d.metode_pembayaran_id = 3 THEN 'E-Wallet'
                    ELSE 'Transfer Bank'
                END as metode_pembayaran_nama
            FROM donasi d
            LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
            WHERE d.id = ?
        ";

        $stmt = $db->prepare($query);
        $stmt->execute([$id]);
        $donation = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$donation) {
            return null;
        }

        return [
            'id' => (int)$donation['id'],
            'ref' => $donation['nomor_referensi'],
            'donor_name' => $donation['nama_lengkap'],
            'donor_phone' => $donation['nomor_whatsapp'],
            'amount' => (int)$donation['nominal_donasi'],
            'program' => $donation['program_nama'],
            'program_id' => (int)$donation['program_donasi_id'],
            'payment_method' => $donation['metode_pembayaran_nama'],
            'status' => $this->mapStatus($donation['status_donasi']),
            'notes' => $donation['pesan_doa'],
            'created_at' => $donation['tanggal_dibuat'],
            'verified_at' => $donation['tanggal_verifikasi'],
            'rejected_at' => $donation['tanggal_gagal'],
            'is_anonymous' => (bool)$donation['anonim']
        ];
    }

    /**
     * Verify donation
     */
    public function verify($id, $adminId, $notes = '') {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            UPDATE donasi
            SET status_donasi = 'berhasil',
                tanggal_verifikasi = ?,
                tanggal_gagal = NULL
            WHERE id = ?
        ");

        return $stmt->execute([date('Y-m-d H:i:s'), $id]);
    }

    /**
     * Reject donation
     */
    public function reject($id, $adminId, $reason) {
        $db = Database::getInstance()->getConnection();

        $stmt = $db->prepare("
            UPDATE donasi
            SET status_donasi = 'gagal',
                tanggal_gagal = ?,
                tanggal_verifikasi = NULL
            WHERE id = ?
        ");

        return $stmt->execute([date('Y-m-d H:i:s'), $id]);
    }

    /**
     * Get donation statistics
     */
    public function getStats($period = 'all') {
        $db = Database::getInstance()->getConnection();

        // Build date filter
        $dateFilter = '';
        $params = [];

        switch ($period) {
            case 'today':
                $dateFilter = ' AND DATE(d.tanggal_dibuat) = CURDATE()';
                break;
            case 'week':
                $dateFilter = ' AND d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
                break;
            case 'month':
                $dateFilter = ' AND d.tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
                break;
        }

        // Get basic stats
        $query = "
            SELECT
                COALESCE(SUM(d.nominal_donasi), 0) as total_donasi,
                COUNT(DISTINCT d.nama_lengkap) as total_donatur,
                COUNT(*) as total_transaksi,
                COUNT(CASE WHEN d.status_donasi = 'menunggu' THEN 1 END) as pending_verifikasi
            FROM donasi d
            WHERE 1=1 $dateFilter
        ";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $totalDonasi = (int)$stats['total_donasi'];
        $totalDonatur = (int)$stats['total_donatur'];
        $totalTransaksi = (int)$stats['total_transaksi'];
        $pendingVerifikasi = (int)$stats['pending_verifikasi'];

        $rataRataDonasi = $totalTransaksi > 0 ? (int)($totalDonasi / $totalTransaksi) : 0;

        // Get time-based stats
        $stmt = $db->prepare("SELECT COALESCE(SUM(nominal_donasi), 0) as total FROM donasi WHERE DATE(tanggal_dibuat) = CURDATE()");
        $stmt->execute();
        $donasiHariIni = (int)$stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(nominal_donasi), 0) as total FROM donasi WHERE tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        $stmt->execute();
        $donasiMingguIni = (int)$stmt->fetchColumn();

        $stmt = $db->prepare("SELECT COALESCE(SUM(nominal_donasi), 0) as total FROM donasi WHERE tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        $donasiBulanIni = (int)$stmt->fetchColumn();

        return [
            'totalDonasi' => $totalDonasi,
            'totalDonatur' => $totalDonatur,
            'totalTransaksi' => $totalTransaksi,
            'rataRataDonasi' => $rataRataDonasi,
            'pendingVerifikasi' => $pendingVerifikasi,
            'donasiHariIni' => $donasiHariIni,
            'donasiMingguIni' => $donasiMingguIni,
            'donasiBulanIni' => $donasiBulanIni,
            'growthRate' => 0 // Calculate if needed
        ];
    }

    /**
     * Get donations for export
     */
    public function getForExport($filters = []) {
        $db = Database::getInstance()->getConnection();

        $whereConditions = ['1=1'];
        $params = [];

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $whereConditions[] = 'd.status_donasi = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['date_from'])) {
            $whereConditions[] = 'DATE(d.tanggal_dibuat) >= ?';
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $whereConditions[] = 'DATE(d.tanggal_dibuat) <= ?';
            $params[] = $filters['date_to'];
        }

        if (!empty($filters['program_id'])) {
            $whereConditions[] = 'd.program_donasi_id = ?';
            $params[] = $filters['program_id'];
        }

        $whereClause = implode(' AND ', $whereConditions);

        $query = "
            SELECT
                d.nomor_referensi,
                d.nama_lengkap,
                d.nomor_whatsapp,
                d.nominal_donasi,
                COALESCE(pd.judul, 'Program Tidak Dikenal') as program_nama,
                CASE
                    WHEN d.metode_pembayaran_id = 1 THEN 'Transfer Bank'
                    WHEN d.metode_pembayaran_id = 2 THEN 'QRIS'
                    WHEN d.metode_pembayaran_id = 3 THEN 'E-Wallet'
                    ELSE 'Transfer Bank'
                END as metode_pembayaran,
                d.status_donasi,
                d.pesan_doa,
                d.tanggal_dibuat,
                d.tanggal_verifikasi
            FROM donasi d
            LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
            WHERE $whereClause
            ORDER BY d.tanggal_dibuat DESC
        ";

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Map payment method for API compatibility
     */
    private function mapPaymentMethod($method) {
        $mapping = [
            'Transfer Bank' => 'transfer_bank',
            'QRIS' => 'qris',
            'E-Wallet' => 'ewallet'
        ];

        return $mapping[$method] ?? 'transfer_bank';
    }

    /**
     * Map status for API compatibility
     */
    private function mapStatus($status) {
        $mapping = [
            'berhasil' => 'verified',
            'menunggu' => 'pending',
            'gagal' => 'rejected'
        ];

        return $mapping[$status] ?? 'pending';
    }
}
?>
