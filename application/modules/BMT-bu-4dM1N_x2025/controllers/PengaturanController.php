<?php
/**
 * PengaturanController - Controller untuk mengelola pengaturan sistem
 * BMT Bina Ummah - PHP Native HMVC
 */

require_once __DIR__ . '/../models/PengaturanModel.php';
require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../helpers/UrlHelper.php';

class PengaturanController extends Controller
{
    private $pengaturanModel;

    public function __construct()
    {
        parent::__construct();

        // Check authentication
        $auth = Auth::getInstance();
        $legacyOk = function_exists('is_admin_authenticated') && is_admin_authenticated();
        if (!$auth->isAuthenticated() && !$legacyOk) {
            if (function_exists('send_sanitized_404')) { send_sanitized_404(); }
            http_response_code(404);
            include PROJECT_ROOT . '/application/views/public/404.php';
            exit;
        }

        // RBAC: Hanya superadmin yang boleh mengakses pengaturan
        if (!$auth->hasRole('superadmin')) {
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied: superadmin only']);
                exit;
            }
            header('Location: ' . base_url('set/dashboard'));
            exit;
        }

        $this->pengaturanModel = new PengaturanModel();
    }

    /**
     * Index - Display pengaturan page
     */
    public function index()
    {
        $data = [
            'title' => 'Pengaturan Sistem',
            'pengaturan' => $this->pengaturanModel->getPengaturanWebsite(),
            'metode_pembayaran' => $this->pengaturanModel->getMetodePembayaran()
        ];

        $this->loadView('pengaturan', $data);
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

            // Validate required fields
            $required_fields = ['url_youtube', 'url_instagram', 'url_facebook', 'url_google_maps', 'nomor_whatsapp', 'alamat_lengkap'];
            foreach ($required_fields as $field) {
                if (!isset($input[$field])) {
                    throw new Exception("Field {$field} is required");
                }
            }

            $update_data = [
                'logo_utama' => $input['logo_utama'] ?? null,
                'logo_partner' => $input['logo_partner'] ?? null,
                'url_youtube' => $input['url_youtube'],
                'url_instagram' => $input['url_instagram'],
                'url_facebook' => $input['url_facebook'],
                'url_google_maps' => $input['url_google_maps'],
                'nomor_whatsapp' => $input['nomor_whatsapp'],
                'alamat_lengkap' => $input['alamat_lengkap']
            ];

            $result = $this->pengaturanModel->updatePengaturanWebsite($update_data);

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
     * Update metode pembayaran via AJAX
     */
    public function updateMetodePembayaran()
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

            $update_data = [
                'nama_metode' => $input['nama_metode'] ?? '',
                'kode' => $input['kode'] ?? '',
                'status' => $input['status'] ?? 'aktif',
                'type_table' => $input['type_table'] ?? null,
                'type_id' => $input['type_id'] ?? null,
                'deskripsi' => $input['deskripsi'] ?? null
            ];

            $result = $this->pengaturanModel->updateMetodePembayaran($id, $update_data);

            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Metode pembayaran berhasil diperbarui',
                    'data' => array_merge(['id' => $id], $update_data),
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
            } else {
                throw new Exception('Gagal memperbarui metode pembayaran');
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

            $result = $this->pengaturanModel->toggleStatusMetodePembayaran($id);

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

    /**
     * Upload logo via AJAX
     */
    public function uploadLogo()
    {
        header('Content-Type: application/json');

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Method not allowed');
            }

            $type = $_POST['type'] ?? 'utama';

            if (!isset($_FILES['logo'])) {
                throw new Exception('File logo tidak ditemukan');
            }

            $file = $_FILES['logo'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('Error upload file: ' . $file['error']);
            }

            $file_path = $this->pengaturanModel->uploadLogo($file, $type);

            if ($file_path) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Logo berhasil diupload',
                    'data' => [
                        'file_path' => $file_path,
                        'type' => $type
                    ],
                    'timestamp' => date('Y-m-d H:i:s')
                ]);
            } else {
                throw new Exception('Gagal upload logo');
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
     * Get pengaturan data via AJAX
     */
    public function getPengaturan()
    {
        header('Content-Type: application/json');

        try {
            $pengaturan = $this->pengaturanModel->getPengaturanWebsite();
            $metode_pembayaran = $this->pengaturanModel->getMetodePembayaran();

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
}
?>
