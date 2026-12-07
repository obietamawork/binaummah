<?php
/**
 * Public Donation Model
 * Menangani data donasi untuk halaman public (beranda, donasi)
 * Integrasi dengan Database.php dan SSE real-time
 */

// Use absolute path to ensure proper loading
$configPath = dirname(dirname(__FILE__)) . '/config/Database.php';
if (!file_exists($configPath)) {
    die('Database config file not found at: ' . $configPath);
}
require_once $configPath;

class PublicDonationModel {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get program donasi untuk halaman public
     */
    public function getPublicPrograms($limit = null, $tampilBeranda = false) {
        try {
            $sql = "SELECT
                        pd.id,
                        pd.judul,
                        pd.deskripsi,
                        pd.gambar,
                        pd.target_nominal,
                        pd.status,
                        pd.tanggal_dibuat,
                        pd.tanggal_berakhir,
                        pd.tampil_beranda,
                        pd.slug,
                        k.nama_kategori as kategori_nama,
                        LOWER(REPLACE(k.nama_kategori, ' ', '-')) as kategori_slug,
                        COALESCE(SUM(d.nominal_donasi), 0) as total_terkumpul,
                        COUNT(DISTINCT d.id) as jumlah_donatur
                    FROM program_donasi pd
                    LEFT JOIN kategori k ON pd.kategori_id = k.id
                    LEFT JOIN donasi d ON pd.id = d.program_donasi_id AND d.status_donasi = 'berhasil'
                    WHERE pd.status = 'aktif'";

            if ($tampilBeranda) {
                $sql .= " AND pd.tampil_beranda = 1";
            }

            $sql .= " GROUP BY pd.id, pd.judul, pd.deskripsi, pd.gambar, pd.target_nominal, pd.status, pd.tanggal_dibuat, pd.tanggal_berakhir, pd.tampil_beranda, pd.slug, k.nama_kategori";
            $sql .= " ORDER BY pd.tanggal_dibuat DESC";

            if ($limit) {
                $sql .= " LIMIT " . intval($limit);
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute();

            $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Debug logging
            error_log("DEBUG PublicDonationModel: SQL Query: " . $sql);
            error_log("DEBUG PublicDonationModel: tampilBeranda flag: " . ($tampilBeranda ? 'true' : 'false'));
            error_log("DEBUG PublicDonationModel: Found " . count($programs) . " programs");

            if ($tampilBeranda && empty($programs)) {
                // Additional debug - check if programs exist at all
                $debugStmt = $this->db->prepare("SELECT COUNT(*) as total FROM program_donasi WHERE status = 'aktif'");
                $debugStmt->execute();
                $totalActive = $debugStmt->fetchColumn();
                error_log("DEBUG PublicDonationModel: Total active programs in database: " . $totalActive);

                $debugStmt2 = $this->db->prepare("SELECT COUNT(*) as total FROM program_donasi WHERE tampil_beranda = 1 AND status = 'aktif'");
                $debugStmt2->execute();
                $totalBeranda = $debugStmt2->fetchColumn();
                error_log("DEBUG PublicDonationModel: Programs with tampil_beranda=1: " . $totalBeranda);
            }

            // Format data untuk frontend
            foreach ($programs as &$program) {
                $program['target_nominal'] = (int)$program['target_nominal'];
                $program['total_terkumpul'] = (int)$program['total_terkumpul'];
                $program['collected'] = (int)$program['total_terkumpul']; // Alias untuk frontend
                $program['jumlah_donatur'] = (int)$program['jumlah_donatur'];

                // Calculate progress percentage
                if ($program['target_nominal'] > 0) {
                    $program['progress'] = ($program['total_terkumpul'] / $program['target_nominal']) * 100;
                    $program['percentage'] = round($program['progress'], 1);
                } else {
                    $program['progress'] = 0;
                    $program['percentage'] = 0;
                }

                $program['image_url'] = $this->getImageUrl($program['gambar']);
                $program['days_left'] = $this->calculateDaysLeft($program['tanggal_berakhir']);
                $program['is_urgent'] = $this->isUrgent($program['tanggal_berakhir']);

                // Add category for frontend compatibility
                $program['kategori'] = $program['kategori_nama'];
                $program['gambar'] = $program['image_url']; // Alias for frontend
                // Ensure slug key exists for frontend route linking
                if (!isset($program['slug']) || !is_string($program['slug'])) {
                    // Fallback generate simple slug from title (not ideal, but avoids breaking UI)
                    $program['slug'] = strtolower(trim(preg_replace('~[^a-z0-9]+~i', '-', (string)($program['judul'] ?? '')),'-'));
                }
            }

            return $programs;

        } catch (PDOException $e) {
            error_log("Error getting public programs: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get statistics untuk SSE real-time updates
     */
    public function getDonationStats() {
        try {
            // Get total donations dari semua program
            $stmt = $this->db->prepare("
                SELECT
                    SUM(target_nominal * (progress / 100)) as total_donations,
                    COUNT(*) as total_programs,
                    SUM(jumlah_donatur) as total_donors,
                    COUNT(CASE WHEN status = 'aktif' THEN 1 END) as active_programs,
                    COUNT(CASE WHEN status = 'selesai' THEN 1 END) as completed_programs
                FROM program_donasi
            ");
            $stmt->execute();
            $mainStats = $stmt->fetch(PDO::FETCH_ASSOC);

            // Get today's donations dari qris_log
            $stmt = $this->db->prepare("
                SELECT
                    COALESCE(SUM(nominal), 0) as today_donations,
                    COUNT(*) as today_count
                FROM qris_log
                WHERE DATE(tanggal_dibuat) = CURDATE()
                AND status = 'berhasil'
            ");
            $stmt->execute();
            $todayStats = $stmt->fetch(PDO::FETCH_ASSOC);

            // Get growth data (simplified)
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as new_donors_this_month
                FROM qris_log
                WHERE MONTH(tanggal_dibuat) = MONTH(CURRENT_DATE())
                AND YEAR(tanggal_dibuat) = YEAR(CURRENT_DATE())
                AND status = 'berhasil'
            ");
            $stmt->execute();
            $growthStats = $stmt->fetch(PDO::FETCH_ASSOC);

            return [
                'total_donations' => (int)($mainStats['total_donations'] ?? 0),
                'total_donors' => (int)($mainStats['total_donors'] ?? 0),
                'active_programs' => (int)($mainStats['active_programs'] ?? 0),
                'completed_programs' => (int)($mainStats['completed_programs'] ?? 0),
                'today_donations' => (int)($todayStats['today_donations'] ?? 0),
                'today_count' => (int)($todayStats['today_count'] ?? 0),
                'donations_growth' => $this->calculateGrowthPercentage(),
                'donors_growth' => (int)($growthStats['new_donors_this_month'] ?? 0)
            ];

        } catch (PDOException $e) {
            error_log("Error getting donation stats: " . $e->getMessage());
            return [
                'total_donations' => 0,
                'total_donors' => 0,
                'active_programs' => 0,
                'completed_programs' => 0,
                'today_donations' => 0,
                'today_count' => 0,
                'donations_growth' => 0,
                'donors_growth' => 0
            ];
        }
    }

    /**
     * Get donation messages untuk real-time display
     */
    public function getRecentDonationMessages($limit = 20) {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    CASE
                        WHEN d.anonim = 1 THEN 'Hamba Allah'
                        ELSE d.nama_lengkap
                    END as donor_name,
                    CASE
                        WHEN d.anonim = 1 THEN 'Hamba Allah'
                        ELSE d.nama_lengkap
                    END as display_name,
                    d.pesan_doa as message,
                    d.pesan_doa,
                    pd.judul as program_name,
                    pd.judul as program_title,
                    d.nominal_donasi as amount,
                    d.nominal_donasi,
                    d.tanggal_dibuat as date
                FROM donasi d
                LEFT JOIN program_donasi pd ON d.program_donasi_id = pd.id
                WHERE d.status_donasi = 'berhasil'
                AND d.pesan_doa IS NOT NULL
                AND d.pesan_doa != ''
                ORDER BY d.tanggal_dibuat DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);

            $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Format messages untuk frontend
            foreach ($messages as &$message) {
                $message['amount'] = (int)$message['amount'];
                $message['nominal_donasi'] = (int)$message['nominal_donasi'];
                $message['timestamp'] = strtotime($message['date']);
            }

            return $messages;

        } catch (PDOException $e) {
            error_log("Error getting donation messages: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get program details by ID
     */
    public function getProgramDetails($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    pd.*,
                    k.nama_kategori as kategori_nama,
                    LOWER(REPLACE(k.nama_kategori, ' ', '-')) as kategori_slug,
                    COALESCE(SUM(d.nominal_donasi), 0) as total_terkumpul,
                    COUNT(DISTINCT d.id) as jumlah_donatur
                FROM program_donasi pd
                LEFT JOIN kategori k ON pd.kategori_id = k.id
                LEFT JOIN donasi d ON pd.id = d.program_donasi_id AND d.status_donasi = 'berhasil'
                WHERE pd.id = ? AND pd.status = 'aktif'
                GROUP BY pd.id
            ");
            $stmt->execute([$id]);

            $program = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($program) {
                $program['target_nominal'] = (int)$program['target_nominal'];
                $program['total_terkumpul'] = (int)$program['total_terkumpul'];
                $program['collected'] = (int)$program['total_terkumpul']; // Alias untuk frontend
                $program['jumlah_donatur'] = (int)$program['jumlah_donatur'];

                // Calculate progress percentage
                if ($program['target_nominal'] > 0) {
                    $program['progress'] = ($program['total_terkumpul'] / $program['target_nominal']) * 100;
                    $program['percentage'] = round($program['progress'], 1);
                } else {
                    $program['progress'] = 0;
                    $program['percentage'] = 0;
                }

                $program['image_url'] = $this->getImageUrl($program['gambar']);
                $program['days_left'] = $this->calculateDaysLeft($program['tanggal_berakhir']);
                $program['is_urgent'] = $this->isUrgent($program['tanggal_berakhir']);

                // Add category for frontend compatibility
                $program['kategori'] = $program['kategori_nama'];
                $program['gambar'] = $program['image_url']; // Alias for frontend
            }

            return $program;

        } catch (PDOException $e) {
            error_log("Error getting program details: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Helper method: Calculate collected amount
     **/
    private function calculateCollected($target, $progress) {
        return (int)($target * ($progress / 100));
    }

    /**
     * Helper method: Get image URL
     **/
    private function getImageUrl($gambar) {
        // Use dynamic base path (avoid hardcoded /bmtbinaummah)
        if (!function_exists('base_url')) {
            require_once dirname(__DIR__) . '/helpers/UrlHelper.php';
        }
        $default = base_url('assets/images/default-program.jpg');
        if (empty($gambar)) {
            return $default;
        }
        // Absolute URL
        if (preg_match('~^https?://~i', $gambar)) {
            return $gambar;
        }
        $v = trim($gambar);
        // Normalize leading slashes & potential hostless base
        $v = preg_replace('~^/+~','',$v);
        // Strip known prefixes (environment-agnostic)
        $v = preg_replace('~^(bmtbinaummah|binaummah)/(public_html/)?~i','',$v);
        $v = preg_replace('~^public_html/~i','',$v);
        // If path already starts with assets/uploads/program-donasi keep it
        if (preg_match('~^assets/uploads/program-donasi/~i',$v)) {
            $clean = $v;
        } else {
            // If includes '/', take basename only to prevent directory traversal / mismap
            if (strpos($v,'/')!==false) {
                $v = basename($v);
            }
            $clean = 'assets/uploads/program-donasi/' . $v;
        }
        // Final safety: only allow safe filename chars
        $clean = preg_replace('/[^a-zA-Z0-9._\-\/]/','', $clean);
        $url = base_url($clean);
        error_log("DEBUG IMAGE PUBLIC: in={$gambar} norm={$clean} final={$url}");
        return $url;
    }

    /**
     * Helper method: Calculate days left
     */
    private function calculateDaysLeft($tanggalBerakhir) {
        if (empty($tanggalBerakhir)) {
            return null;
        }

        $endDate = new DateTime($tanggalBerakhir);
        $today = new DateTime();
        $diff = $today->diff($endDate);

        if ($endDate < $today) {
            return 0;
        }

        return $diff->days;
    }

    /**
     * Helper method: Check if program is urgent
     */
    private function isUrgent($tanggalBerakhir) {
        $daysLeft = $this->calculateDaysLeft($tanggalBerakhir);
        return $daysLeft !== null && $daysLeft <= 7;
    }

    /**
     * Helper method: Calculate growth percentage
     */
    private function calculateGrowthPercentage() {
        try {
            // Get this month's total
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(nominal), 0) as this_month
                FROM qris_log
                WHERE MONTH(tanggal_dibuat) = MONTH(CURRENT_DATE())
                AND YEAR(tanggal_dibuat) = YEAR(CURRENT_DATE())
                AND status = 'berhasil'
            ");
            $stmt->execute();
            $thisMonth = $stmt->fetchColumn();

            // Get last month's total
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(nominal), 0) as last_month
                FROM qris_log
                WHERE MONTH(tanggal_dibuat) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
                AND YEAR(tanggal_dibuat) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)
                AND status = 'berhasil'
            ");
            $stmt->execute();
            $lastMonth = $stmt->fetchColumn();

            if ($lastMonth == 0) {
                return $thisMonth > 0 ? 100 : 0;
            }

            return round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1);

        } catch (PDOException $e) {
            error_log("Error calculating growth: " . $e->getMessage());
            return 0;
        }
    }
}
?>
