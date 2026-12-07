<?php
/**
 * 📄 Dokumentasi Model - Admin
 * Handles dokumentasi listing, filters, stats, and details.
 */

require_once __DIR__ . '/../../../config/Database.php';

class DokumentasiModel {
    private $db;
    private $table = 'dokumentasi';
    private $mediaTable = 'media_dokumentasi';
    private $columnExistCache = [];

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private function hasColumn($column) {
        if (isset($this->columnExistCache[$column])) return $this->columnExistCache[$column];
        // MySQL does not support server-side prepared statements for SHOW; avoid placeholders
        $safe = str_replace(['`', "'", "\\"], '', $column);
        $sql = "SHOW COLUMNS FROM {$this->table} LIKE '" . $safe . "'";
        $stmt = $this->db->query($sql);
        $exists = (bool)$stmt->fetch(PDO::FETCH_ASSOC);
        $this->columnExistCache[$column] = $exists;
        return $exists;
    }

    private function slugify($text) {
        $text = trim(strtolower((string)$text));
        // replace non letter or digits by -
        $text = preg_replace('~[^a-z0-9]+~', '-', $text);
        $text = trim($text, '-');
        if ($text === '') $text = 'dokumentasi';
        return $text;
    }

    private function generateUniqueSlug($judul, $excludeId = null) {
        $base = $this->slugify($judul);
        if (!$this->hasColumn('slug')) return null;
        $slug = $base;
        $i = 1;
        while (true) {
            $params = [$slug];
            $sql = "SELECT COUNT(*) FROM {$this->table} WHERE slug = ?";
            if ($excludeId !== null) {
                $sql .= " AND id <> ?";
                $params[] = (int)$excludeId;
            }
            $cnt = (int)$this->scalar($sql, $params);
            if ($cnt === 0) break;
            $i++;
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    private function isAutoIncrementId() {
        // Use direct query for SHOW COLUMNS (avoid prepared statements)
        $stmt = $this->db->query("SHOW COLUMNS FROM {$this->table} LIKE 'id'");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return false;
        return isset($row['Extra']) && stripos($row['Extra'], 'auto_increment') !== false;
    }

    private function nextId() {
        $stmt = $this->db->query("SELECT COALESCE(MAX(id),0)+1 AS next_id FROM {$this->table}");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)($row['next_id'] ?? 1);
    }

    /**
     * Update an existing dokumentasi record
     */
    public function update($id, $payload) {
        try {
            $set = [];
            $params = [ ':id' => (int)$id ];

            // Build dynamic fields only for provided keys
            // Length validations if provided
            if (array_key_exists('judul', $payload)) {
                $j = trim((string)$payload['judul']);
                if (mb_strlen($j) > 150) {
                    return [ 'success' => false, 'message' => 'Judul maksimal 150 karakter' ];
                }
            }
            if (array_key_exists('deskripsi', $payload)) {
                $d = (string)$payload['deskripsi'];
                if (mb_strlen($d) > 5000) {
                    return [ 'success' => false, 'message' => 'Deskripsi maksimal 5000 karakter' ];
                }
            }

            $map = [
                'judul' => 'judul',
                'deskripsi' => 'deskripsi',
                'lokasi_kegiatan' => 'lokasi_kegiatan',
                'tanggal_kegiatan' => 'tanggal_kegiatan',
                'status_publikasi' => 'status_publikasi',
                'penerima_donasi' => 'penerima_donasi',
                'donasi_disalurkan' => 'donasi_disalurkan',
                'kategori_id' => 'kategori_id',
            ];
            // Optional youtube_url column (embed YouTube instead of heavy video uploads)
            if ($this->hasColumn('youtube_url') && array_key_exists('youtube_url', $payload)) {
                $url = trim((string)$payload['youtube_url']);
                if ($url === '') {
                    $payload['youtube_url'] = null; // allow clearing
                } else {
                    // Basic validation for YouTube URL formats
                    if (!preg_match('~^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\/~i', $url)) {
                        // Ignore invalid URL silently (do not block other updates)
                        unset($payload['youtube_url']);
                    }
                }
                if (array_key_exists('youtube_url', $payload)) {
                    $map['youtube_url'] = 'youtube_url';
                }
            }
            foreach ($map as $key => $col) {
                if (array_key_exists($key, $payload)) {
                    // Avoid referencing non-existent columns
                    if (!$this->hasColumn($col)) continue;
                    $set[] = "$col = :$key";
                    if ($key === 'penerima_donasi' || $key === 'donasi_disalurkan' || $key === 'kategori_id') {
                        $params[":$key"] = ($payload[$key] === '' || $payload[$key] === null) ? null : (int)$payload[$key];
                    } else {
                        $params[":$key"] = ($key === 'judul') ? trim((string)$payload[$key]) : $payload[$key];
                    }
                }
            }

            // Optional: program_donasi_id if column exists
            if ($this->hasColumn('program_donasi_id') && array_key_exists('program_donasi_id', $payload)) {
                $set[] = 'program_donasi_id = :program_donasi_id';
                $params[':program_donasi_id'] = ($payload['program_donasi_id'] === '' || $payload['program_donasi_id'] === null) ? null : (int)$payload['program_donasi_id'];
            }

            // tipe only if both amounts are present in payload
            if ($this->hasColumn('tipe')) {
                if (array_key_exists('penerima_donasi', $payload) && array_key_exists('donasi_disalurkan', $payload)) {
                    $hasAmounts = ($payload['donasi_disalurkan'] ?? null) !== null && ($payload['penerima_donasi'] ?? null) !== null;
                    $set[] = 'tipe = :tipe';
                    $params[':tipe'] = $hasAmounts ? 'penyaluran' : 'umum';
                }
            }

            if ($this->hasColumn('tampil_beranda') && array_key_exists('tampil_beranda', $payload)) {
                // enforce max 4 only when enabling
                if ((int)$payload['tampil_beranda'] === 1) {
                    $cnt = (int)$this->scalar("SELECT COUNT(*) FROM {$this->table} WHERE tampil_beranda = 1 AND id <> ?", [(int)$id]);
                    if ($cnt >= 4) {
                        return [ 'success' => false, 'message' => 'Maksimal 4 dokumentasi dapat tampil di beranda' ];
                    }
                }
                $set[] = 'tampil_beranda = :tampil_beranda';
                $params[':tampil_beranda'] = !empty($payload['tampil_beranda']) ? 1 : 0;
            }

            if ($this->hasColumn('tanggal_diperbarui')) {
                $set[] = 'tanggal_diperbarui = NOW()';
            }

            // Optionally refresh slug if title changes and slug column exists
            if ($this->hasColumn('slug') && array_key_exists('judul', $payload)) {
                $newSlug = $this->generateUniqueSlug($payload['judul'], (int)$id);
                if ($newSlug) {
                    $set[] = 'slug = :slug';
                    $params[':slug'] = $newSlug;
                }
            }

            if (empty($set)) {
                return [ 'success' => true, 'message' => 'Tidak ada perubahan', 'id' => (int)$id, 'data' => ['id' => (int)$id] ];
            }

            $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return [ 'success' => true, 'message' => 'Dokumentasi berhasil diperbarui', 'id' => (int)$id, 'data' => ['id' => (int)$id] ];
        } catch (Exception $e) {
            error_log('DokumentasiModel::update error: ' . $e->getMessage());
            return [ 'success' => false, 'message' => 'Gagal memperbarui dokumentasi', 'error' => $e->getMessage() ];
        }
    }

    public function list($filters = [], $page = 1, $limit = 10) {
        try {
            $offset = ($page - 1) * $limit;
            $where = [];
            $params = [];

            if (!empty($filters['search'])) {
                $where[] = "(judul LIKE ? OR deskripsi LIKE ? OR lokasi_kegiatan LIKE ?)";
                $search = '%' . $filters['search'] . '%';
                array_push($params, $search, $search, $search);
            }
            if (!empty($filters['kategori_id'])) {
                $where[] = "kategori_id = ?";
                $params[] = (int)$filters['kategori_id'];
            }
            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                $where[] = "status_publikasi = ?";
                $params[] = $filters['status']; // 'draft','aktif','nonaktif'
            }
            // Filter by related program_donasi_id if column exists
            if ($this->hasColumn('program_donasi_id') && isset($filters['program_donasi_id']) && $filters['program_donasi_id'] !== '' && $filters['program_donasi_id'] !== null) {
                $where[] = "program_donasi_id = ?";
                $params[] = (int)$filters['program_donasi_id'];
            }
            // Featured filter (tampil_beranda)
            if ($this->hasColumn('tampil_beranda') && isset($filters['featured']) && $filters['featured'] !== '' && $filters['featured'] !== null) {
                $where[] = "tampil_beranda = ?";
                $params[] = (int)$filters['featured']; // 1=Unggulan, 0=Biasa
            }

            $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

            // Total records for filtered set
            $countSql = "SELECT COUNT(*) AS total FROM {$this->table}{$whereSql}";
            $countStmt = $this->db->prepare($countSql);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['total'];

            $rows = [];

            // If first page and no explicit featured filter, prioritize up to 4 featured at top
            $explicitFeaturedFilter = (isset($filters['featured']) && $filters['featured'] !== '' && $filters['featured'] !== null);
            if ($page === 1 && !$explicitFeaturedFilter && $this->hasColumn('tampil_beranda')) {
                // 1) Fetch up to 4 featured
                $featLimit = min(4, (int)$limit);
                $featWhereSql = $whereSql ? ($whereSql . ' AND tampil_beranda = 1') : ' WHERE tampil_beranda = 1';
                $sqlF = "SELECT d.*, k.nama_kategori
                         FROM {$this->table} d
                         LEFT JOIN kategori k ON d.kategori_id = k.id
                         {$featWhereSql}
                         ORDER BY d.tanggal_dibuat DESC
                         LIMIT ? OFFSET 0";
                $featParams = $params;
                $featParams[] = (int)$featLimit;
                $stmtF = $this->db->prepare($sqlF);
                $stmtF->execute($featParams);
                $featuredRows = $stmtF->fetchAll(PDO::FETCH_ASSOC);

                $rows = $featuredRows;

                // 2) Fill remaining from non-featured (exclude tampil_beranda=1)
                $remain = (int)$limit - count($featuredRows);
                if ($remain > 0) {
                    $nonWhereSql = $whereSql
                        ? ($whereSql . ' AND (tampil_beranda <> 1 OR tampil_beranda IS NULL)')
                        : ' WHERE (tampil_beranda <> 1 OR tampil_beranda IS NULL)';
                    $sqlN = "SELECT d.*, k.nama_kategori
                             FROM {$this->table} d
                             LEFT JOIN kategori k ON d.kategori_id = k.id
                             {$nonWhereSql}
                             ORDER BY d.tanggal_dibuat DESC
                             LIMIT ? OFFSET 0"; // first page remainder only
                    $nonParams = $params;
                    $nonParams[] = (int)$remain;
                    $stmtN = $this->db->prepare($sqlN);
                    $stmtN->execute($nonParams);
                    $nonRows = $stmtN->fetchAll(PDO::FETCH_ASSOC);
                    $rows = array_merge($rows, $nonRows);
                }
            } else {
                // Default pagination behavior for other pages or when featured filter is explicit
                $sql = "SELECT d.*, k.nama_kategori
                        FROM {$this->table} d
                        LEFT JOIN kategori k ON d.kategori_id = k.id
                        {$whereSql}
                        ORDER BY d.tanggal_dibuat DESC
                        LIMIT ? OFFSET ?";

                $qParams = $params;
                $qParams[] = (int)$limit;
                $qParams[] = (int)$offset;

                $stmt = $this->db->prepare($sql);
                $stmt->execute($qParams);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            // Attach media counts
            foreach ($rows as &$row) {
                $row['photos_count'] = $this->countMedia($row['id'], 'gambar');
                $row['videos_count'] = $this->countMedia($row['id'], 'video');
                // Backfill slug if column exists but value empty
                if ($this->hasColumn('slug')) {
                    if (empty($row['slug']) && !empty($row['judul'])) {
                        $row['slug'] = $this->slugify($row['judul']) . '-' . (int)$row['id'];
                    }
                }
            }

            return [
                'success' => true,
                'data' => $rows,
                'pagination' => [
                    'current_page' => (int)$page,
                    'per_page' => (int)$limit,
                    'total_records' => $total,
                    'total_pages' => (int)ceil($total / $limit),
                    'has_next' => $page < ceil($total / $limit),
                    'has_prev' => $page > 1
                ]
            ];
        } catch (Exception $e) {
            error_log('DokumentasiModel::list error: ' . $e->getMessage());
            return [ 'success' => false, 'message' => 'Gagal mengambil data dokumentasi', 'error' => $e->getMessage() ];
        }
    }

    public function stats($filters = []) {
        try {
            // Same filters except pagination
            $where = [];
            $params = [];
            if (!empty($filters['search'])) {
                $where[] = "(judul LIKE ? OR deskripsi LIKE ? OR lokasi_kegiatan LIKE ?)";
                $search = '%' . $filters['search'] . '%';
                array_push($params, $search, $search, $search);
            }
            if (!empty($filters['kategori_id'])) {
                $where[] = "kategori_id = ?";
                $params[] = (int)$filters['kategori_id'];
            }
            if (!empty($filters['status']) && $filters['status'] !== 'all') {
                $where[] = "status_publikasi = ?";
                $params[] = $filters['status'];
            }
            if ($this->hasColumn('tampil_beranda') && isset($filters['featured']) && $filters['featured'] !== '' && $filters['featured'] !== null) {
                $where[] = "tampil_beranda = ?";
                $params[] = (int)$filters['featured'];
            }
            $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

            // Totals
            $total = (int)$this->scalar("SELECT COUNT(*) FROM {$this->table}{$whereSql}", $params);
            $published = (int)$this->scalar("SELECT COUNT(*) FROM {$this->table}{$whereSql}" . ($whereSql ? ' AND' : ' WHERE') . " status_publikasi = 'aktif'", $params);
            $beneficiaries = (int)$this->scalar("SELECT COALESCE(SUM(penerima_donasi),0) FROM {$this->table}{$whereSql}", $params);
            $totalMedia = (int)$this->scalar("SELECT COUNT(*) FROM {$this->mediaTable} m JOIN {$this->table} d ON m.dokumentasi_id = d.id{$whereSql}", $params);
            $totalFunds = (int)$this->scalar("SELECT COALESCE(SUM(donasi_disalurkan),0) FROM {$this->table}{$whereSql}", $params);

            return [
                'success' => true,
                'data' => [
                    'total_documentations' => $total,
                    'published_count' => $published,
                    'total_beneficiaries' => $beneficiaries,
                    'total_media' => $totalMedia,
                    'total_funds' => $totalFunds
                ]
            ];
        } catch (Exception $e) {
            error_log('DokumentasiModel::stats error: ' . $e->getMessage());
            return [ 'success' => false, 'message' => 'Gagal mengambil statistik', 'error' => $e->getMessage() ];
        }
    }

    public function detail($id) {
        try {
            $stmt = $this->db->prepare("SELECT d.*, k.nama_kategori FROM {$this->table} d LEFT JOIN kategori k ON d.kategori_id = k.id WHERE d.id = ?");
            $stmt->execute([(int)$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return [ 'success' => false, 'message' => 'Dokumentasi tidak ditemukan' ];

            // media: table uses 'nama' (filename). Also expose computed file_path for compatibility.
            $m = $this->db->prepare("SELECT id, nama, tipe FROM {$this->mediaTable} WHERE dokumentasi_id = ? ORDER BY id ASC");
            $m->execute([(int)$id]);
            $media = $m->fetchAll(PDO::FETCH_ASSOC);
            foreach ($media as &$mm) {
                $mm['file_path'] = isset($mm['nama']) ? ('assets/uploads/dokumentasi/' . $mm['nama']) : null;
            }
            $row['media'] = $media;
            // Decode youtube_url JSON array reuse
            if (isset($row['youtube_url']) && is_string($row['youtube_url']) && $row['youtube_url'] !== '') {
                $u = $row['youtube_url'];
                if ($u[0]=='[') { $arr = json_decode($u,true); if (is_array($arr)) $row['youtube_urls']=$arr; }
                else { $row['youtube_urls']=[$u]; }
            } else { $row['youtube_urls']=[]; }

            // Ensure slug present for detail
            if ($this->hasColumn('slug')) {
                if (empty($row['slug']) && !empty($row['judul'])) {
                    $row['slug'] = $this->slugify($row['judul']) . '-' . (int)$row['id'];
                }
            }

            return [ 'success' => true, 'data' => $row ];
        } catch (Exception $e) {
            error_log('DokumentasiModel::detail error: ' . $e->getMessage());
            return [ 'success' => false, 'message' => 'Gagal mengambil detail', 'error' => $e->getMessage() ];
        }
    }

    /**
     * Create a new dokumentasi record
     */
    public function create($payload) {
        try {
            // Determine tipe
            $hasAmounts = ($payload['donasi_disalurkan'] ?? null) !== null && ($payload['penerima_donasi'] ?? null) !== null;
            $tipe = $hasAmounts ? 'penyaluran' : 'umum';

            // Length validations
            $judul = trim((string)($payload['judul'] ?? ''));
            if (mb_strlen($judul) > 150) {
                return [ 'success' => false, 'message' => 'Judul maksimal 150 karakter' ];
            }
            $deskripsi = (string)($payload['deskripsi'] ?? '');
            if ($deskripsi !== '' && mb_strlen($deskripsi) > 5000) {
                return [ 'success' => false, 'message' => 'Deskripsi maksimal 5000 karakter' ];
            }

            // Enforce max 4 featured on create when enabling
            if ($this->hasColumn('tampil_beranda') && isset($payload['tampil_beranda']) && (int)$payload['tampil_beranda'] === 1) {
                $cnt = (int)$this->scalar("SELECT COUNT(*) FROM {$this->table} WHERE tampil_beranda = 1");
                if ($cnt >= 4) {
                    return [ 'success' => false, 'message' => 'Maksimal 4 dokumentasi dapat tampil di beranda' ];
                }
            }

            $columns = ['judul','deskripsi','lokasi_kegiatan','tanggal_kegiatan','status_publikasi','penerima_donasi','donasi_disalurkan','kategori_id'];
            $placeholders = [':judul',':deskripsi',':lokasi_kegiatan',':tanggal_kegiatan',':status_publikasi',':penerima_donasi',':donasi_disalurkan',':kategori_id'];
            // Optional program_donasi_id
            if ($this->hasColumn('program_donasi_id')) {
                $columns[] = 'program_donasi_id';
                $placeholders[] = ':program_donasi_id';
            }
            // Optional youtube_url (embed link instead of direct video upload)
            if ($this->hasColumn('youtube_url')) {
                $columns[] = 'youtube_url';
                $placeholders[] = ':youtube_url';
            }
            // Optional slug
            if ($this->hasColumn('slug')) {
                $columns[] = 'slug';
                $placeholders[] = ':slug';
            }
            // Timestamps
            if ($this->hasColumn('tanggal_dibuat')) {
                $columns[] = 'tanggal_dibuat';
                $placeholders[] = 'NOW()';
            }
            // Include explicit ID if table does not auto-increment
            $explicitId = !$this->isAutoIncrementId();
            if ($explicitId) {
                array_unshift($columns, 'id');
                array_unshift($placeholders, ':id');
            }
            if ($this->hasColumn('tipe')) {
                array_splice($columns, -1, 0, 'tipe');
                array_splice($placeholders, -1, 0, ':tipe');
            }
            if ($this->hasColumn('tampil_beranda')) {
                array_splice($columns, -1, 0, 'tampil_beranda');
                array_splice($placeholders, -1, 0, ':tampil_beranda');
            }
            $sql = "INSERT INTO {$this->table} (" . implode(',', $columns) . ") VALUES (" . implode(',', $placeholders) . ")";

            $params = [
                ':judul' => $judul,
                ':deskripsi' => ($deskripsi === '' ? null : $deskripsi),
                ':lokasi_kegiatan' => $payload['lokasi_kegiatan'] ?? null,
                ':tanggal_kegiatan' => $payload['tanggal_kegiatan'] ?? null,
                ':status_publikasi' => $payload['status_publikasi'] ?? 'draft',
                ':penerima_donasi' => isset($payload['penerima_donasi']) ? (int)$payload['penerima_donasi'] : null,
                ':donasi_disalurkan' => isset($payload['donasi_disalurkan']) ? (int)$payload['donasi_disalurkan'] : null,
                ':kategori_id' => !empty($payload['kategori_id']) ? (int)$payload['kategori_id'] : null,
            ];
            if ($this->hasColumn('program_donasi_id')) {
                $params[':program_donasi_id'] = isset($payload['program_donasi_id']) && $payload['program_donasi_id'] !== ''
                    ? (int)$payload['program_donasi_id'] : null;
            }
            if ($this->hasColumn('youtube_url')) {
                $yt = isset($payload['youtube_url']) ? trim((string)$payload['youtube_url']) : '';
                if ($yt !== '' && !preg_match('~^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\/~i', $yt)) {
                    $yt = ''; // basic validation fail -> empty it
                }
                $params[':youtube_url'] = ($yt === '' ? null : $yt);
            }
            if ($this->hasColumn('slug')) {
                $params[':slug'] = $this->generateUniqueSlug($judul);
            }
            if ($this->hasColumn('tipe')) {
                $params[':tipe'] = $tipe;
            }
            if ($this->hasColumn('youtube_url') && array_key_exists('youtube_url', $payload)) {
                $params[':youtube_url'] = ($payload['youtube_url'] === '' ? null : trim((string)$payload['youtube_url']));
            }
            if ($this->hasColumn('tampil_beranda')) {
                $params[':tampil_beranda'] = !empty($payload['tampil_beranda']) ? 1 : 0;
            }
            if ($explicitId) {
                $params[':id'] = $this->nextId();
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            // Determine inserted ID
            $insertedId = null;
            if ($explicitId) {
                $insertedId = (int)$params[':id'];
            } else {
                $insertedId = (int)$this->db->lastInsertId();
                if (!$insertedId) {
                    // Fallback if lastInsertId not available
                    $insertedId = (int)$this->scalar("SELECT MAX(id) FROM {$this->table}");
                }
            }
            return [ 'success' => true, 'message' => 'Dokumentasi berhasil dibuat', 'id' => $insertedId, 'data' => ['id' => $insertedId] ];
        } catch (Exception $e) {
            error_log('DokumentasiModel::create error: ' . $e->getMessage());
            return [ 'success' => false, 'message' => 'Gagal menyimpan dokumentasi', 'error' => $e->getMessage() ];
        }
    }

    public function detailBySlug($slug) {
        try {
            if (!$this->hasColumn('slug')) {
                return [ 'success' => false, 'message' => 'Slug tidak didukung' ];
            }
            $stmt = $this->db->prepare("SELECT d.*, k.nama_kategori FROM {$this->table} d LEFT JOIN kategori k ON d.kategori_id = k.id WHERE d.slug = ? LIMIT 1");
            $stmt->execute([ (string)$slug ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) return [ 'success' => false, 'message' => 'Dokumentasi tidak ditemukan' ];

            $m = $this->db->prepare("SELECT id, nama, tipe FROM {$this->mediaTable} WHERE dokumentasi_id = ? ORDER BY id ASC");
            $m->execute([(int)$row['id']]);
            $media = $m->fetchAll(PDO::FETCH_ASSOC);
            foreach ($media as &$mm) {
                $mm['file_path'] = isset($mm['nama']) ? ('assets/uploads/dokumentasi/' . $mm['nama']) : null;
            }
            $row['media'] = $media;
            if (isset($row['youtube_url']) && is_string($row['youtube_url']) && $row['youtube_url'] !== '') {
                $u=$row['youtube_url']; if ($u[0]=='[') { $arr=json_decode($u,true); if(is_array($arr)) $row['youtube_urls']=$arr; } else { $row['youtube_urls']=[$u]; }
            } else { $row['youtube_urls']=[]; }
            return [ 'success' => true, 'data' => $row ];
        } catch (Exception $e) {
            error_log('DokumentasiModel::detailBySlug error: ' . $e->getMessage());
            return [ 'success' => false, 'message' => 'Gagal mengambil detail', 'error' => $e->getMessage() ];
        }
    }

    private function countMedia($dokumentasiId, $type) {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS c FROM {$this->mediaTable} WHERE dokumentasi_id = ? AND tipe = ?");
        $stmt->execute([(int)$dokumentasiId, $type]);
        return (int)$stmt->fetch(PDO::FETCH_ASSOC)['c'];
    }

    private function scalar($sql, $params = []) {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $val = $stmt->fetchColumn();
        return $val === false ? null : $val;
    }
}
