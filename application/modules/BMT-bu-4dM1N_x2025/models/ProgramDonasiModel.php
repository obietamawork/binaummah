<?php
/**
 * 🎯 PROGRAM DONASI MODEL - BMT BINA UMMAH
 *
 * Model untuk pengelolaan program donasi admin
 * Koneksi dengan tabel program_donasi, qris_log, kategori
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-08
 */

require_once __DIR__ . '/../../../config/Database.php';

class ProgramDonasiModel {
    private $db;
    private $table = 'program_donasi';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all programs dengan filter dan pagination untuk admin
             } catch (Exception $e) {
            error_log("ProgramDonasiModel::updateAllProgress Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal update progress',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Save base64 image to filesystem
     */
    private function saveBase64Image($base64Data) {
        try {
            // Extract image data from base64 string
            $imageData = explode(',', $base64Data);
            if (count($imageData) !== 2) {
                return null;
            }

            $imageType = $imageData[0];
            $imageContent = base64_decode($imageData[1]);

            // Determine file extension from MIME type
            $extension = 'jpg'; // default
            if (strpos($imageType, 'image/png') !== false) {
                $extension = 'png';
            } elseif (strpos($imageType, 'image/gif') !== false) {
                $extension = 'gif';
            } elseif (strpos($imageType, 'image/jpeg') !== false || strpos($imageType, 'image/jpg') !== false) {
                $extension = 'jpg';
            }

            // Generate unique filename
            $filename = 'program_' . date('YmdHis') . '_' . uniqid() . '.' . $extension;

            // Ensure upload directory exists
            $uploadDir = __DIR__ . '/../../../../assets/uploads/program-donasi/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fullPath = $uploadDir . $filename;

            // Save image to file
            if (file_put_contents($fullPath, $imageContent)) {
                // Return only filename for database storage (not full path)
                return $filename;
            }

            return null;

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::saveBase64Image Error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get all programs untuk statistics tanpa pagination
     */
    public function getAllProgramsForStats() {
        try {
            $sql = "SELECT
                        p.*,
                        k.nama_kategori,
                        COALESCE(SUM(d.nominal), 0) as total_donasi,
                        COUNT(DISTINCT d.id) as jumlah_donatur
                    FROM {$this->table} p
                    LEFT JOIN kategori k ON p.kategori_id = k.id
                    LEFT JOIN donasi d ON p.id = d.program_donasi_id AND d.status = 'berhasil'
                    GROUP BY p.id
                    ORDER BY p.tanggal_dibuat DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            error_log("🔍 MODEL DEBUG: getAllProgramsForStats returned " . count($programs) . " programs");

            return $programs;

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::getAllProgramsForStats Error: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Get all programs dengan filter dan pagination untuk admin
     */
    public function getAllPrograms($filters = [], $page = 1, $limit = 10) {
        try {
            error_log("🔍 MODEL DEBUG: getAllPrograms called with filters: " . json_encode($filters) . ", page: $page, limit: $limit");

            $offset = ($page - 1) * $limit;
            $whereConditions = [];
            $params = [];

            // Build WHERE conditions
            if (!empty($filters['search'])) {
                $whereConditions[] = "(judul LIKE ? OR deskripsi LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }

            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                $whereConditions[] = "status = ?";
                $params[] = $filters['status'];
            }

            if (isset($filters['tampil_beranda']) && $filters['tampil_beranda'] !== '' && $filters['tampil_beranda'] !== 'all') {
                $whereConditions[] = "tampil_beranda = ?";
                $params[] = (int)$filters['tampil_beranda'];
            }

            if (!empty($filters['kategori_id'])) {
                $whereConditions[] = "kategori_id = ?";
                $params[] = $filters['kategori_id'];
            }

            // Date range filters (by created date)
            if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
                // Ensure proper order; fallback handled by SQL regardless
                $whereConditions[] = "DATE(tanggal_dibuat) BETWEEN ? AND ?";
                $params[] = $filters['start_date'];
                $params[] = $filters['end_date'];
            } elseif (!empty($filters['start_date'])) {
                $whereConditions[] = "DATE(tanggal_dibuat) >= ?";
                $params[] = $filters['start_date'];
            } elseif (!empty($filters['end_date'])) {
                $whereConditions[] = "DATE(tanggal_dibuat) <= ?";
                $params[] = $filters['end_date'];
            }

            $whereClause = '';
            if (!empty($whereConditions)) {
                $whereClause = ' WHERE ' . implode(' AND ', $whereConditions);
            }

            error_log("🔍 MODEL DEBUG: WHERE clause: $whereClause");
            error_log("🔍 MODEL DEBUG: Params: " . json_encode($params));

            // Order by clause
            $orderBy = ' ORDER BY tanggal_dibuat DESC';
            if (!empty($filters['sort'])) {
                $allowedSorts = ['judul', 'target_nominal', 'progress', 'tanggal_dibuat', 'status'];
                if (in_array($filters['sort'], $allowedSorts)) {
                    $direction = (!empty($filters['direction']) && $filters['direction'] === 'desc') ? 'DESC' : 'ASC';
                    $orderBy = " ORDER BY {$filters['sort']} {$direction}";
                }
            }

            // Count total records
            $countSql = "SELECT COUNT(*) as total FROM {$this->table}{$whereClause}";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Get paginated records with category info
            $sql = "SELECT
                        p.*,
                        k.nama_kategori,
                        COALESCE(
                            (SELECT SUM(d.nominal_donasi) FROM donasi d WHERE d.program_donasi_id = p.id AND d.status_donasi = 'berhasil'),
                            0
                        ) as collected_amount,
                        COALESCE(
                            (SELECT COUNT(*) FROM donasi d WHERE d.program_donasi_id = p.id AND d.status_donasi = 'berhasil'),
                            0
                        ) as donor_count
                    FROM {$this->table} p
                    LEFT JOIN kategori k ON p.kategori_id = k.id
                    {$whereClause}
                    {$orderBy}
                    LIMIT ? OFFSET ?";

            $params[] = $limit;
            $params[] = $offset;

            error_log("🔍 MODEL DEBUG: Final SQL: $sql");
            error_log("🔍 MODEL DEBUG: Final params: " . json_encode($params));

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            error_log("🔍 MODEL DEBUG: Raw programs from DB: " . json_encode($programs));

            // Format data untuk frontend
            foreach ($programs as &$program) {
                // Map database fields to frontend expected fields
                // Pastikan tipe data numerik menjadi integer agar tidak bermasalah saat di-parse frontend
                $program['target_nominal'] = (int)($program['target_nominal'] ?? 0);
                $program['collected_amount'] = (int)($program['collected_amount'] ?? 0);
                $program['donor_count'] = (int)($program['donor_count'] ?? 0);

                // Alias yang umum digunakan di berbagai komponen frontend
                $program['target_donasi'] = $program['target_nominal'];
                $program['terkumpul'] = $program['collected_amount'];
                $program['total_terkumpul'] = $program['collected_amount'];
                $program['collected'] = $program['collected_amount'];
                $program['jumlah_donatur'] = $program['donor_count'];

                $program['percentage'] = $this->calculatePercentage(
                    $program['collected_amount'],
                    $program['target_nominal']
                );
                $program['formatted_target'] = $this->formatCurrency($program['target_nominal']);
                $program['formatted_collected'] = $this->formatCurrency($program['collected_amount']);
                $program['is_active'] = $program['status'] === 'aktif';
                $program['is_beranda'] = (bool)$program['tampil_beranda'];

                // Normalisasi URL/path gambar agar konsisten dan bebas duplikasi prefix
                $rawImage = $program['gambar'] ?? '';
                $imagePath = '';
                $imageUrl = '';
                if (empty($rawImage)) {
                    // Fallback ke default image yang tersedia di assets
                    $imagePath = 'assets/images/default-program.jpg';
                    $imageUrl = '/' . $imagePath;
                } else {
                    // Jika sudah URL absolut atau data URI, gunakan apa adanya
                    if (preg_match('/^(https?:)?\/\//i', $rawImage) || strpos($rawImage, 'data:image/') === 0) {
                        $imageUrl = $rawImage;
                        // Untuk konsistensi, coba turunkan menjadi relative path jika berasal dari domain yang sama (opsional)
                        $imagePath = $rawImage;
                    } else {
                        // Jika berisi path lengkap ke folder uploads, ambil basename saja
                        if (strpos($rawImage, 'assets/uploads/program-donasi/') !== false) {
                            $filename = basename($rawImage);
                        } else {
                            $filename = basename($rawImage);
                        }
                        // Path relatif tanpa leading slash untuk fleksibilitas base URL
                        $imagePath = 'assets/uploads/program-donasi/' . $filename;
                        // URL dengan leading slash cocok untuk akses langsung dari root
                        $imageUrl = '/' . $imagePath;
                    }
                }
                $program['image_path'] = $imagePath;
                $program['image_url'] = $imageUrl;
            }

            error_log("🔍 MODEL DEBUG: Processed programs for frontend: " . json_encode($programs));

            return [
                'success' => true,
                'data' => $programs,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total_records' => $totalRecords,
                    'total_pages' => ceil($totalRecords / $limit),
                    'has_next' => $page < ceil($totalRecords / $limit),
                    'has_prev' => $page > 1
                ]
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::getAllPrograms Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengambil data program donasi',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get program statistics untuk dashboard admin
     */
    public function getStatistics() {
        try {
            $stats = [];

            // Total Programs
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table}");
            $stmt->execute();
            $stats['total_programs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Active Programs
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'aktif'");
            $stmt->execute();
            $stats['active_programs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Completed Programs
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE status = 'selesai'");
            $stmt->execute();
            $stats['completed_programs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Total Target Amount
            $stmt = $this->db->prepare("SELECT COALESCE(SUM(target_nominal), 0) as total FROM {$this->table} WHERE status IN ('aktif', 'selesai')");
            $stmt->execute();
            $stats['total_target'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Total Collected Amount
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(d.nominal_donasi), 0) as total
                FROM donasi d
                JOIN {$this->table} p ON d.program_donasi_id = p.id
                WHERE d.status_donasi = 'berhasil'
            ");
            $stmt->execute();
            $stats['total_collected'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Total Donors
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as total
                FROM donasi d
                JOIN {$this->table} p ON d.program_donasi_id = p.id
                WHERE d.status_donasi = 'berhasil'
            ");
            $stmt->execute();
            $stats['total_donors'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Programs on Beranda
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE tampil_beranda = 1 AND status = 'aktif'");
            $stmt->execute();
            $stats['beranda_programs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // New Programs (created within last 30 days)
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM {$this->table} WHERE tanggal_dibuat >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $stmt->execute();
            $stats['new_programs'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Calculate collection rate
            $stats['collection_rate'] = $stats['total_target'] > 0
                ? ($stats['total_collected'] / $stats['total_target']) * 100
                : 0;

            // Format currency values
            $stats['formatted_total_target'] = $this->formatCurrency($stats['total_target']);
            $stats['formatted_total_collected'] = $this->formatCurrency($stats['total_collected']);

            return [
                'success' => true,
                'data' => $stats
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::getStatistics Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengambil statistik program donasi',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Create new program donasi
     */
    public function createProgram($data) {
        try {
            // Set timezone untuk WIB (UTC+7)
            date_default_timezone_set('Asia/Jakarta');
            $currentDateTime = date('Y-m-d H:i:s');

            // Handle image upload
            $imagePath = null;
            if (!empty($data['gambar']) && strpos($data['gambar'], 'data:image/') === 0) {
                $imagePath = $this->saveBase64Image($data['gambar']);
            }

            $sql = "INSERT INTO {$this->table} (
                        judul, gambar, deskripsi, target_nominal, kategori_id,
                        tanggal_berakhir, tampil_beranda, status, tanggal_dibuat
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $data['judul'],
                $imagePath,
                $data['deskripsi'],
                $data['target_nominal'],
                $data['kategori_id'] ?? null,
                $data['tanggal_berakhir'] ?? null,
                isset($data['tampil_beranda']) ? (int)$data['tampil_beranda'] : 0,
                $data['status'] ?? 'aktif',
                $currentDateTime
            ]);

            if ($result) {
                $programId = $this->db->lastInsertId();
                return [
                    'success' => true,
                    'message' => 'Program donasi berhasil dibuat',
                    'program_id' => $programId
                ];
            }

            return [
                'success' => false,
                'message' => 'Gagal membuat program donasi'
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::createProgram Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal membuat program donasi',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Update program donasi
     */
    /**
     * Get single program by ID
     */
    private function getProgramById($id) {
        try {
            $sql = "SELECT * FROM {$this->table} WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("ProgramDonasiModel::getProgramById Error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Delete image file from filesystem
     */
    private function deleteImageFile($imagePath) {
        if (empty($imagePath)) return;

        try {
            // Build full path
            $uploadDir = __DIR__ . '/../../../../assets/uploads/program-donasi/';

            // Handle both full path and filename only
            if (strpos($imagePath, 'assets/') === 0) {
                // Full path like: assets/uploads/program-donasi/filename.jpg
                $fullPath = __DIR__ . '/../../../../' . $imagePath;
            } else {
                // Filename only like: filename.jpg
                $fullPath = $uploadDir . $imagePath;
            }

            if (file_exists($fullPath)) {
                unlink($fullPath);
                error_log("Image deleted: " . $fullPath);
            }
        } catch (Exception $e) {
            error_log("ProgramDonasiModel::deleteImageFile Error: " . $e->getMessage());
        }
    }

    public function updateProgram($id, $data) {
        try {
            // Get existing program data first (for image handling)
            $existingProgram = $this->getProgramById($id);
            if (!$existingProgram) {
                return [
                    'success' => false,
                    'message' => 'Program tidak ditemukan'
                ];
            }

            $setParts = [];
            $params = [];

            $allowedFields = [
                'judul', 'gambar', 'deskripsi', 'target_nominal',
                'kategori_id', 'tanggal_berakhir', 'tampil_beranda', 'status'
            ];

            // Handle image update
            $newImagePath = null;
            if (array_key_exists('gambar', $data)) {
                if (!empty($data['gambar']) && strpos($data['gambar'], 'data:image/') === 0) {
                    // New image uploaded
                    $newImagePath = $this->saveBase64Image($data['gambar']);
                    if ($newImagePath) {
                        // Delete old image file if exists
                        if (!empty($existingProgram['gambar'])) {
                            $this->deleteImageFile($existingProgram['gambar']);
                        }
                        $data['gambar'] = $newImagePath;
                    }
                } elseif (empty($data['gambar'])) {
                    // Image removed
                    if (!empty($existingProgram['gambar'])) {
                        $this->deleteImageFile($existingProgram['gambar']);
                    }
                    $data['gambar'] = null;
                }
            }

            foreach ($allowedFields as $field) {
                if (array_key_exists($field, $data)) {
                    $setParts[] = "{$field} = ?";
                    $params[] = $data[$field];
                }
            }

            if (empty($setParts)) {
                return [
                    'success' => false,
                    'message' => 'Tidak ada data yang akan diupdate'
                ];
            }

            $params[] = $id;
            $sql = "UPDATE {$this->table} SET " . implode(', ', $setParts) . " WHERE id = ?";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute($params);

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Program donasi berhasil diupdate'
                ];
            }

            return [
                'success' => false,
                'message' => 'Gagal mengupdate program donasi'
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::updateProgram Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengupdate program donasi',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Delete program donasi
     */
    public function deleteProgram($id) {
        try {
            // Check if program has donations
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM donasi WHERE program_donasi_id = ?");
            $stmt->execute([$id]);
            $donationCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            if ($donationCount > 0) {
                return [
                    'success' => false,
                    'message' => 'Program tidak dapat dihapus karena sudah ada donasi masuk'
                ];
            }

            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $result = $stmt->execute([$id]);

            if ($result && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Program donasi berhasil dihapus'
                ];
            }

            return [
                'success' => false,
                'message' => 'Program tidak ditemukan'
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::deleteProgram Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal menghapus program donasi',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Toggle status beranda dengan limit maksimal 3 program
     */
    public function toggleBeranda($id) {
        try {
            $this->db->beginTransaction();

            // Get current status
            $stmt = $this->db->prepare("SELECT tampil_beranda FROM {$this->table} WHERE id = ?");
            $stmt->execute([$id]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Program tidak ditemukan'
                ];
            }

            $newStatus = !$current['tampil_beranda'];

            // If setting to show on beranda, check limit
            if ($newStatus) {
                // Count current programs on beranda
                $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM {$this->table} WHERE tampil_beranda = 1 AND id != ?");
                $stmt->execute([$id]);
                $berandaCount = (int)($stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0);

                if ($berandaCount >= 3) {
                    // Reject enabling when limit reached (do not auto-remove others)
                    $this->db->rollBack();
                    return [
                        'success' => false,
                        'message' => 'Maksimal 3 program dapat tampil di beranda. Nonaktifkan salah satu terlebih dahulu.',
                        'limit_reached' => true
                    ];
                }
            }

            // Update status - ensure integer value
            $stmt = $this->db->prepare("UPDATE {$this->table} SET tampil_beranda = ? WHERE id = ?");
            $result = $stmt->execute([(int)$newStatus, $id]);

            if ($result) {
                $this->db->commit();
                $message = $newStatus ? 'Program ditampilkan di beranda' : 'Program disembunyikan dari beranda';

                return [
                    'success' => true,
                    'message' => $message,
                    'new_status' => $newStatus
                ];
            }

            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Gagal mengubah status beranda'
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("ProgramDonasiModel::toggleBeranda Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengubah status beranda',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Toggle status program (aktif/nonaktif/selesai)
     */
    public function toggleStatus($id, $newStatus = null) {
        try {
            $allowedStatuses = ['aktif', 'nonaktif', 'selesai'];

            if ($newStatus && !in_array($newStatus, $allowedStatuses)) {
                return [
                    'success' => false,
                    'message' => 'Status tidak valid'
                ];
            }

            if (!$newStatus) {
                // Auto toggle: aktif -> nonaktif -> aktif
                $stmt = $this->db->prepare("SELECT status FROM {$this->table} WHERE id = ?");
                $stmt->execute([$id]);
                $current = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$current) {
                    return [
                        'success' => false,
                        'message' => 'Program tidak ditemukan'
                    ];
                }

                $newStatus = ($current['status'] === 'aktif') ? 'nonaktif' : 'aktif';
            }

            $stmt = $this->db->prepare("UPDATE {$this->table} SET status = ? WHERE id = ?");
            $result = $stmt->execute([$newStatus, $id]);

            if ($result && $stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => "Status program berhasil diubah ke {$newStatus}",
                    'new_status' => $newStatus
                ];
            }

            return [
                'success' => false,
                'message' => 'Program tidak ditemukan'
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::toggleStatus Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengubah status program',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get program detail by ID
     */
    public function getById($id) {
        try {
            $sql = "SELECT
                        p.*,
                        k.nama_kategori,
                        COALESCE(
                            (SELECT SUM(d.nominal_donasi) FROM donasi d WHERE d.program_donasi_id = p.id AND d.status_donasi = 'berhasil'),
                            0
                        ) as collected_amount,
                        COALESCE(
                            (SELECT COUNT(*) FROM donasi d WHERE d.program_donasi_id = p.id AND d.status_donasi = 'berhasil'),
                            0
                        ) as donor_count
                    FROM {$this->table} p
                    LEFT JOIN kategori k ON p.kategori_id = k.id
                    WHERE p.id = ?";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $program = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($program) {
                // Map database fields to frontend expected fields
                $program['target_donasi'] = $program['target_nominal']; // Frontend expects target_donasi
                $program['terkumpul'] = $program['collected_amount']; // Frontend expects terkumpul
                $program['jumlah_donatur'] = $program['donor_count']; // Frontend expects jumlah_donatur

                $program['percentage'] = $this->calculatePercentage(
                    $program['collected_amount'],
                    $program['target_nominal']
                );
                $program['formatted_target'] = $this->formatCurrency($program['target_nominal']);
                $program['formatted_collected'] = $this->formatCurrency($program['collected_amount']);

                // Normalisasi URL/path gambar untuk detail
                $rawImage = $program['gambar'] ?? '';
                $imagePath = '';
                $imageUrl = '';
                if (empty($rawImage)) {
                    $imagePath = 'assets/images/default-program.jpg';
                    $imageUrl = '/' . $imagePath;
                } else {
                    if (preg_match('/^(https?:)?\/\//i', $rawImage) || strpos($rawImage, 'data:image/') === 0) {
                        $imageUrl = $rawImage;
                        $imagePath = $rawImage;
                    } else {
                        $filename = basename($rawImage);
                        $imagePath = 'assets/uploads/program-donasi/' . $filename;
                        $imageUrl = '/' . $imagePath;
                    }
                }
                $program['image_path'] = $imagePath;
                $program['image_url'] = $imageUrl;

                return [
                    'success' => true,
                    'data' => $program
                ];
            }

            return [
                'success' => false,
                'message' => 'Program tidak ditemukan'
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::getById Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengambil detail program',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get kategori program untuk dropdown
     */
    public function getKategori() {
        try {
            $stmt = $this->db->prepare("SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori");
            $stmt->execute();
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'data' => $categories
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::getKategori Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengambil data kategori',
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Helper: Calculate percentage
     */
    private function calculatePercentage($collected, $target) {
        if ($target <= 0) return 0;
        return min(100, round(($collected / $target) * 100, 2));
    }

    /**
     * Helper: Format currency
     */
    private function formatCurrency($amount) {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    /**
     * Bulk update progress untuk semua program
     * Digunakan untuk sync data real-time
     */
    public function updateAllProgress() {
        try {
            $sql = "UPDATE {$this->table} p
                    SET progress = LEAST(100, ROUND(
                        COALESCE(
                            (SELECT SUM(d.nominal_donasi) FROM donasi d
                             WHERE d.program_donasi_id = p.id AND d.status_donasi = 'berhasil'),
                            0
                        ) / NULLIF(p.target_nominal, 0) * 100, 2
                    ))";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute();

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Progress semua program berhasil diupdate'
                ];
            }

            return [
                'success' => false,
                'message' => 'Gagal update progress'
            ];

        } catch (Exception $e) {
            error_log("ProgramDonasiModel::updateAllProgress Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal update progress program',
                'error' => $e->getMessage()
            ];
        }
    }
}
?>
