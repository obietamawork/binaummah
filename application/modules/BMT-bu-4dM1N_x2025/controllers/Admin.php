<?php
require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../helpers/UrlHelper.php';
require_once __DIR__ . '/../../../helpers/SessionHelper.php';
require_once __DIR__ . '/../../../core/Auth.php';
class Admin extends Controller {

    private $userType = 'superuser'; // Legacy field, tidak digunakan untuk RBAC
    private $auth;

    public function __construct() {
        // Pastikan sesi dimulai dengan parameter terpadu sebelum Auth melakukan inisialisasi
        ensure_session_started();
        // Inisialisasi Auth (tidak akan memulai sesi baru jika sudah aktif)
        $this->auth = Auth::getInstance();
    }

    // Helper untuk load view dengan perbedaan user type
    private function loadAdminView($viewName, $data = []) {
        // Cari file di folder views langsung dulu
        $viewPath = __DIR__ . '/../views/' . $viewName . '.php';

        // Jika tidak ada, coba di subfolder user type
        if (!file_exists($viewPath)) {
            $userFolder = $this->userType;
            $viewPath = __DIR__ . '/../views/' . $userFolder . '/' . $viewName . '.php';

            // Jika file tidak ditemukan di folder user type, coba di superuser
            if (!file_exists($viewPath) && $userFolder === 'user') {
                $viewPath = __DIR__ . '/../views/superuser/' . $viewName . '.php';
            }
        }

        // Jika masih tidak ditemukan, gunakan layout system
        if (!file_exists($viewPath)) {
            // Gunakan loadLayout dari parent Controller class untuk admin module
            $this->loadLayout($viewName, $data, 'BMT-bu-4dM1N_x2025');
            return;
        }

        // Pass user type ke view untuk conditional rendering
        $data['userType'] = $this->userType;
        $data['page_title'] = isset($data['pageTitle']) ? $data['pageTitle'] : 'Dashboard';

        // Gunakan layout system yang sudah dibuat
        $this->loadLayout($viewName, $data, 'BMT-bu-4dM1N_x2025');
    }

    // Handler untuk routing dinamis set/{menu}
    public function set($menu = null) {
        // Start session with unified parameters
        ensure_session_started();

        // Check if user is authenticated (accept multiple compatibility flags)
        $flagLoggedIn = isset($_SESSION['logged_in']) && (($_SESSION['logged_in'] === true) || ($_SESSION['logged_in'] === 1) || ($_SESSION['logged_in'] === '1'));
        $flagUserAuth = isset($_SESSION['user_authenticated']) && (($_SESSION['user_authenticated'] === true) || ($_SESSION['user_authenticated'] === 1) || ($_SESSION['user_authenticated'] === '1'));
        $authOk = $this->auth->isAuthenticated();
        $allow = $authOk || $flagLoggedIn || $flagUserAuth || is_admin_authenticated();

        if (!$allow) {
            // Debug log to trace why denied (temporary; can be removed after verification)
            try {
                $log = [
                    'ts' => date('Y-m-d H:i:s'),
                    'event' => 'ADMIN_SET_DENIED',
                    'php_sessid' => session_id(),
                    'session_name' => session_name(),
                    'session_status' => session_status(),
                    'session_var_count' => is_array($_SESSION) ? count($_SESSION) : null,
                    'session_save_path' => ini_get('session.save_path'),
                    'cookie_header_present' => isset($_SERVER['HTTP_COOKIE']) && strpos($_SERVER['HTTP_COOKIE'], session_name() . '=') !== false,
                    'cookie_header' => $_SERVER['HTTP_COOKIE'] ?? null,
                    'flags' => [
                        'logged_in' => $_SESSION['logged_in'] ?? null,
                        'user_authenticated' => $_SESSION['user_authenticated'] ?? null,
                        'admin_authenticated' => $_SESSION['admin_authenticated'] ?? null,
                        'user_id' => $_SESSION['user_id'] ?? null,
                        'user_role' => $_SESSION['user_role'] ?? null,
                    ],
                    'auth_isAuthenticated' => $authOk,
                    'remote_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                    'ua' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    'http_host' => $_SERVER['HTTP_HOST'] ?? null,
                    'server_name' => $_SERVER['SERVER_NAME'] ?? null,
                ];
                @file_put_contents(__DIR__ . '/../../../../logs/security.log', json_encode($log) . "\n", FILE_APPEND | LOCK_EX);
            } catch (\Throwable $e) { /* noop */ }
            // For direct access without login - show 404 instead of redirect
            http_response_code(404);
            include __DIR__ . '/../../../views/public/404.php';
            exit();
        }

        // Ambil menu dari parameter atau GET
        if ($menu === null) {
            $menu = isset($_GET['menu']) ? $_GET['menu'] : 'dashboard';
        }

        // Mapping menu ke method yang sesuai
        $menuMethods = [
            'dashboard' => 'dashboard',
            'dokumentasi' => 'dokumentasi',
            'donasi' => 'donasi',
            'program-donasi' => 'program_donasi',
            'laporan' => 'laporan',
            'pengguna' => 'pengguna',
            'qris-log' => 'qris_log',
            'pengaturan' => 'pengaturan',
            'metode-pembayaran' => 'metode_pembayaran'
        ];

        // Cek apakah menu valid
        if (array_key_exists($menu, $menuMethods)) {
            $method = $menuMethods[$menu];

            // Cek apakah method ada dan bisa dipanggil
            if (method_exists($this, $method)) {
                // RBAC: proteksi akses ke menu sensitif
                if (in_array($menu, ['pengguna', 'pengaturan', 'metode-pembayaran'])) {
                    if (!$this->auth->hasRole('superadmin')) {
                        // Non-AJAX view: redirect ke dashboard
                        header('Location: ' . base_url('set/dashboard'));
                        exit;
                    }
                }
                return $this->$method();
            }
        }

        // Jika menu tidak ditemukan, redirect ke dashboard (dinamis)
        header('Location: ' . base_url('set/dashboard'));
        exit;
    }

    // Set user type (untuk testing atau session)
    public function setUserType($type) {
        if (in_array($type, ['superuser', 'user'])) {
            $this->userType = $type;
        }
    }

    // Dashboard
    public function dashboard() {
        $data = [
            'pageTitle' => 'Dashboard Admin',
            'stats' => [
                'totalDonasi' => 12500000,
                'totalDonatur' => 320,
                'programAktif' => 8,
                'donasiMonthly' => 2100000
            ]
        ];

        // Gunakan layout system dengan module yang benar
        $this->loadLayout('dashboard', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Dokumentasi
    public function dokumentasi() {
        $data = ['pageTitle' => 'Dokumentasi'];
        $this->loadLayout('dokumentasi', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Donasi
    public function donasi() {
        // Load DonasiModel
        require_once __DIR__ . '/../models/DonasiModel.php';
        $model = new DonasiModel();

        $data = [
            'pageTitle' => 'Donasi - Admin Dashboard'
        ];
        $this->loadLayout('donasi', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Program Donasi
    public function program_donasi() {
        // Load ProgramDonasiModel
        require_once __DIR__ . '/../models/ProgramDonasiModel.php';
        $model = new ProgramDonasiModel();

        // Get initial statistics untuk halaman load
        $statsResult = $model->getStatistics();
        $stats = $statsResult['success'] ? $statsResult['data'] : [];

        // Get kategori untuk dropdown
        $kategoriResult = $model->getKategori();
        $kategori = $kategoriResult['success'] ? $kategoriResult['data'] : [];

        $data = [
            'pageTitle' => 'Program Donasi - Admin Dashboard',
            'initial_stats' => $stats,
            'kategori_list' => $kategori,
            'api_endpoints' => [
                'admin_program' => api_url('program/admin.php'),
                'sse_admin' => api_url('sse/admin-program.php')
            ]
        ];

        $this->loadLayout('program-donasi', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Laporan
    public function laporan() {
        $data = ['pageTitle' => 'Laporan & Analisis'];
        $this->loadLayout('laporan', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Pengguna (hanya untuk superadmin)
    public function pengguna() {
        if (!$this->auth->hasRole('superadmin')) {
            header('HTTP/1.0 403 Forbidden');
            echo "Access denied: superadmin only.";
            return;
        }
        $data = ['pageTitle' => 'Manajemen Pengguna'];
        $this->loadLayout('pengguna', $data, 'BMT-bu-4dM1N_x2025');
    }

    // QRIS Log (hanya untuk superuser)
    public function qris_log() {
        if ($this->userType !== 'superuser') {
            header('HTTP/1.0 403 Forbidden');
            echo "Access denied: This feature is only available for superusers.";
            return;
        }
        $data = ['pageTitle' => 'QRIS Log'];
        $this->loadLayout('qris-log', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Pengaturan (hanya untuk superadmin)
    public function pengaturan() {
        if (!$this->auth->hasRole('superadmin')) {
            header('HTTP/1.0 403 Forbidden');
            echo "Access denied: superadmin only.";
            return;
        }
        $data = ['pageTitle' => 'Pengaturan'];
        $this->loadLayout('pengaturan', $data, 'BMT-bu-4dM1N_x2025');
    }

    // Metode pembayaran (hanya untuk superadmin)
    public function metode_pembayaran() {
        if (!$this->auth->hasRole('superadmin')) {
            header('HTTP/1.0 403 Forbidden');
            echo "Access denied: superadmin only.";
            return;
        }
        $data = ['pageTitle' => 'Metode Pembayaran'];
        $this->loadAdminView('metode-pembayaran', $data);
    }

    // API untuk switch user type (untuk testing)
    public function switch_user($type = 'superuser') {
        $this->setUserType($type);
        echo json_encode(['status' => 'success', 'userType' => $this->userType]);
    }

    // ==================== PENGATURAN API METHODS ====================

    /**
     * Get pengaturan data via AJAX
     */
    public function getPengaturan()
    {
        header('Content-Type: application/json');

        try {
            // Load model
            require_once __DIR__ . '/../models/PengaturanModel.php';
            $pengaturanModel = new PengaturanModel();

            $pengaturan = $pengaturanModel->getPengaturanWebsite();
            $metode_pembayaran = $pengaturanModel->getMetodePembayaran();

            echo json_encode([
                'success' => true,
                'data' => [
                    'pengaturan' => $pengaturan,
                    'metode_pembayaran' => $metode_pembayaran
                ],
                'timestamp' => date('Y-m-d H:i:s')
            ]);

        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    }

    /**
     * Update pengaturan website via AJAX
     */
    public function updatePengaturan()
    {
        header('Content-Type: application/json');

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Method not allowed');
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                $input = $_POST;
            }

            // Load model
            require_once __DIR__ . '/../models/PengaturanModel.php';
            $pengaturanModel = new PengaturanModel();

            $update_data = [
                'logo_utama' => $input['logo_utama'] ?? null,
                'logo_partner' => $input['logo_partner'] ?? null,
                'url_youtube' => $input['url_youtube'] ?? '',
                'url_instagram' => $input['url_instagram'] ?? '',
                'url_facebook' => $input['url_facebook'] ?? '',
                'url_google_maps' => $input['url_google_maps'] ?? '',
                'nomor_whatsapp' => $input['nomor_whatsapp'] ?? '',
                'alamat_lengkap' => $input['alamat_lengkap'] ?? ''
            ];

            $result = $pengaturanModel->updatePengaturanWebsite($update_data);

            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Pengaturan berhasil diperbarui',
                    'data' => $update_data,
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
            } else {
                throw new Exception('Gagal memperbarui pengaturan');
            }

        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    }

    /**
     * Toggle status metode pembayaran
     */
    public function toggleStatusPembayaran()
    {
        header('Content-Type: application/json');

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Method not allowed');
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (!$input) {
                $input = $_POST;
            }

            $id = $input['id'] ?? null;
            if (!$id) {
                throw new Exception('ID metode pembayaran diperlukan');
            }

            // Load model
            require_once __DIR__ . '/../models/PengaturanModel.php';
            $pengaturanModel = new PengaturanModel();

            $result = $pengaturanModel->toggleStatusMetodePembayaran($id);

            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Status metode pembayaran berhasil diubah',
                    'data' => ['id' => $id],
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
            } else {
                throw new Exception('Gagal mengubah status metode pembayaran');
            }

        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => $e->getMessage(),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        }
    }
}
