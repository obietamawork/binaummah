<?php
/**
 * 👥 PENGGUNA CONTROLLER - BMT BINA UMMAH
 *
 * Handles user management operations (CRUD)
 * Integrated with authentication system
 *
 * @author BMT Development Team
 * @version 1.0.0
 * @since 2025-08-06
 */

require_once __DIR__ . '/../models/PenggunaModel.php';
require_once __DIR__ . '/../../../core/Controller.php';
require_once __DIR__ . '/../../../core/Auth.php';
require_once __DIR__ . '/../../../helpers/UrlHelper.php';

class PenggunaController extends Controller {

    private $penggunaModel;

    public function __construct() {
        parent::__construct();

        // Standar autentikasi admin/private
        $auth = Auth::getInstance();
        $legacyOk = function_exists('is_admin_authenticated') && is_admin_authenticated();
        if (!$auth->isAuthenticated() && !$legacyOk) {
            if (function_exists('send_sanitized_404')) { send_sanitized_404(); }
            http_response_code(404);
            include PROJECT_ROOT . '/application/views/public/404.php';
            exit;
        }

        // RBAC: Batasi akses hanya untuk superadmin
        if (!$auth->hasRole('superadmin')) {
            // Deteksi AJAX sederhana
            $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
            if ($isAjax) {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Access denied: superadmin only']);
                exit;
            } else {
                // Redirect user admin biasa ke dashboard
                header('Location: ' . base_url('set/dashboard'));
                exit;
            }
        }

        // Initialize model setelah lolos autentikasi
        $this->penggunaModel = new PenggunaModel();
    }

    /**
     * Get all users with pagination
     */
    public function index() {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $page = (int)($_GET['page'] ?? 1);
            $limit = (int)($_GET['limit'] ?? 10);
            $search = $_GET['search'] ?? '';

            try {
                if (!empty($search)) {
                    $result = $this->penggunaModel->search($search, $page, $limit);
                } else {
                    $result = $this->penggunaModel->getAll($page, $limit);
                }

                $this->jsonResponse([
                    'success' => true,
                    'data' => $result['data'],
                    'pagination' => [
                        'current_page' => $result['current_page'],
                        'per_page' => $result['per_page'],
                        'total' => $result['total'],
                        'last_page' => $result['last_page']
                    ]
                ]);

            } catch (Exception $e) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Gagal mengambil data pengguna: ' . $e->getMessage()
                ], 500);
            }
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
    }

    /**
     * Create new user
     */
    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Debug logging
            error_log("CREATE USER DEBUG: Method = " . $_SERVER['REQUEST_METHOD']);
            error_log("CREATE USER DEBUG: Content-Type = " . ($_SERVER['CONTENT_TYPE'] ?? 'NOT_SET'));
            error_log("CREATE USER DEBUG: Raw input = " . file_get_contents('php://input'));
            error_log("CREATE USER DEBUG: POST data = " . print_r($_POST, true));

            // Handle JSON input for API calls
            $input = json_decode(file_get_contents('php://input'), true);
            if ($input === null) {
                $input = $_POST; // Fallback to form data
            }

            error_log("CREATE USER DEBUG: Final input = " . print_r($input, true));

            try {
                // Validate required fields
                $required = ['nama_lengkap', 'email', 'password', 'role'];
                foreach ($required as $field) {
                    if (empty($input[$field])) {
                        throw new Exception("Field {$field} harus diisi");
                    }
                }

                // Validate email format
                if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Format email tidak valid");
                }

                // Check if email already exists
                if ($this->penggunaModel->emailExists($input['email'])) {
                    throw new Exception("Email sudah terdaftar");
                }

                // Validate password
                if (strlen($input['password']) < 6) {
                    throw new Exception("Password minimal 6 karakter");
                }

                // Prepare data for insertion
                $userData = [
                    'nama_lengkap' => htmlspecialchars(trim($input['nama_lengkap'])),
                    'email' => strtolower(trim($input['email'])),
                    'alamat' => htmlspecialchars(trim($input['alamat'] ?? '')),
                    'nomor_whatsapp' => preg_replace('/[^0-9]/', '', $input['nomor_whatsapp'] ?? ''),
                    'password' => password_hash($input['password'], PASSWORD_BCRYPT, [
                        'cost' => 12
                    ]),
                    'role' => in_array($input['role'], ['superadmin', 'admin']) ? $input['role'] : 'admin',
                    'status' => 'aktif'
                    // Removed status_authenticator - using google_2fa_enabled instead
                ];

                // Handle photo upload if provided
                if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
                    $photoPath = $this->handlePhotoUpload($_FILES['foto_profil']);
                    if ($photoPath) {
                        $userData['foto_profil'] = $photoPath;
                    }
                }

                // Handle 2FA if provided
                if (!empty($input['google_2fa_secret']) && !empty($input['verification_code'])) {
                    require_once __DIR__ . '/../../../libraries/GoogleAuthenticator.php';
                    $googleAuth = new GoogleAuthenticator();

                    if ($googleAuth->verifyCode($input['google_2fa_secret'], $input['verification_code'])) {
                        $userData['google_2fa_secret'] = $input['google_2fa_secret'];
                        $userData['google_2fa_enabled'] = 1;
                        // Normalize recovery codes: accept array or JSON string; support alt key
                        $rcRaw = $input['recovery_codes'] ?? ($input['google_2fa_recovery_codes'] ?? []);
                        if (is_string($rcRaw)) {
                            $decoded = json_decode($rcRaw, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $rcRaw = $decoded;
                            } else {
                                // Fallback: try CSV to array
                                $rcRaw = array_values(array_filter(array_map('trim', explode(',', $rcRaw))));
                            }
                        }
                        if (!is_array($rcRaw)) { $rcRaw = []; }
                        $userData['google_2fa_recovery_codes'] = json_encode($rcRaw);
                        $userData['google_2fa_setup_at'] = date('Y-m-d H:i:s');
                    } else {
                        throw new Exception("Kode verifikasi 2FA tidak valid");
                    }
                }

                $userId = $this->penggunaModel->create($userData);

                if ($userId) {
                    // Get created user data
                    $newUser = $this->penggunaModel->getById($userId);

                    // SSE removed (no realtime push) - intentionally no action

                    $this->jsonResponse([
                        'success' => true,
                        'message' => 'Pengguna berhasil dibuat',
                        'data' => $newUser
                    ]);
                } else {
                    throw new Exception("Gagal menyimpan data pengguna");
                }

            } catch (Exception $e) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
    }

    /**
     * Get user by ID
     */
    public function show($id) {
        try {
            $user = $this->penggunaModel->getById($id);

            if ($user) {
                $this->jsonResponse([
                    'success' => true,
                    'data' => $user
                ]);
            } else {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Pengguna tidak ditemukan'
                ], 404);
            }

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal mengambil data pengguna: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user
     */
    public function update($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'PUT') {
            // Debug logging untuk update
            error_log("UPDATE USER DEBUG: Method = " . $_SERVER['REQUEST_METHOD']);
            error_log("UPDATE USER DEBUG: User ID = " . $id);
            error_log("UPDATE USER DEBUG: Raw input = " . file_get_contents('php://input'));
            error_log("UPDATE USER DEBUG: POST data = " . print_r($_POST, true));

            // Handle JSON input for API calls
            $input = json_decode(file_get_contents('php://input'), true);
            if ($input === null) {
                $input = $_POST; // Fallback to form data
            }

            error_log("UPDATE USER DEBUG: Final input = " . print_r($input, true));

            try {
                // Check if user exists
                $existingUser = $this->penggunaModel->getById($id);
                if (!$existingUser) {
                    throw new Exception("Pengguna tidak ditemukan");
                }

                error_log("UPDATE USER DEBUG: Existing user = " . print_r($existingUser, true));

                // Prepare data for update (only include provided fields)
                $userData = [];

                if (!empty($input['nama_lengkap'])) {
                    $userData['nama_lengkap'] = htmlspecialchars(trim($input['nama_lengkap']));
                }

                if (!empty($input['email'])) {
                    $email = strtolower(trim($input['email']));
                    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new Exception("Format email tidak valid");
                    }

                    // Check if email already exists (exclude current user)
                    if ($this->penggunaModel->emailExists($email, $id)) {
                        throw new Exception("Email sudah terdaftar");
                    }

                    $userData['email'] = $email;
                }

                if (isset($input['alamat'])) {
                    $userData['alamat'] = htmlspecialchars(trim($input['alamat']));
                }

                if (isset($input['nomor_whatsapp'])) {
                    $userData['nomor_whatsapp'] = preg_replace('/[^0-9]/', '', $input['nomor_whatsapp']);
                }

                // Handle password update dengan logging debug
                if (!empty($input['password'])) {
                    error_log("UPDATE USER DEBUG: Password provided, length = " . strlen($input['password']));

                    if (strlen($input['password']) < 6) {
                        throw new Exception("Password minimal 6 karakter");
                    }

                    $hashedPassword = password_hash($input['password'], PASSWORD_BCRYPT, [
                        'cost' => 12
                    ]);

                    error_log("UPDATE USER DEBUG: Password hashed successfully");
                    $userData['password'] = $hashedPassword;
                }

                if (isset($input['role']) && in_array($input['role'], ['superadmin', 'admin'])) {
                    $userData['role'] = $input['role'];
                }

                if (isset($input['status']) && in_array($input['status'], ['aktif', 'nonaktif', 'ditangguhkan'])) {
                    $userData['status'] = $input['status'];

                    // If deactivating user, set deactivation timestamp
                    if ($input['status'] === 'nonaktif') {
                        $userData['tanggal_dinonaktifkan'] = date('Y-m-d H:i:s');
                    } else {
                        $userData['tanggal_dinonaktifkan'] = null;
                    }
                }

                // Handle 2FA logic yang diperbaiki
                if (isset($input['google_2fa_enabled'])) {
                    $twoFAEnabled = (int)$input['google_2fa_enabled'];
                    error_log("UPDATE USER DEBUG: 2FA toggle to = " . $twoFAEnabled);

                    if ($twoFAEnabled === 1) {
                        // Aktifkan 2FA
                        if (!empty($input['google_2fa_secret']) && !empty($input['verification_code'])) {
                            // Setup 2FA baru
                            require_once __DIR__ . '/../../../libraries/GoogleAuthenticator.php';
                            $googleAuth = new GoogleAuthenticator();

                            if ($googleAuth->verifyCode($input['google_2fa_secret'], $input['verification_code'])) {
                                $userData['google_2fa_secret'] = $input['google_2fa_secret'];
                                $userData['google_2fa_enabled'] = 1;
                                // Normalize recovery codes: accept array or JSON string; support alt key
                                $rcRaw = $input['recovery_codes'] ?? ($input['google_2fa_recovery_codes'] ?? []);
                                if (is_string($rcRaw)) {
                                    $decoded = json_decode($rcRaw, true);
                                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                        $rcRaw = $decoded;
                                    } else {
                                        // Fallback: try CSV to array
                                        $rcRaw = array_values(array_filter(array_map('trim', explode(',', $rcRaw))));
                                    }
                                }
                                if (!is_array($rcRaw)) { $rcRaw = []; }
                                $userData['google_2fa_recovery_codes'] = json_encode($rcRaw);
                                $userData['google_2fa_setup_at'] = date('Y-m-d H:i:s');
                                error_log("UPDATE USER DEBUG: 2FA setup successful");
                            } else {
                                throw new Exception("Kode verifikasi 2FA tidak valid");
                            }
                        } else if (!empty($existingUser['google_2fa_secret'])) {
                            // Aktifkan kembali 2FA yang sudah ada
                            $userData['google_2fa_enabled'] = 1;
                            error_log("UPDATE USER DEBUG: 2FA re-enabled with existing secret");
                        } else {
                            throw new Exception("Setup 2FA diperlukan");
                        }
                    } else {
                        // Nonaktifkan 2FA (tapi jangan hapus secret)
                        $userData['google_2fa_enabled'] = 0;
                        error_log("UPDATE USER DEBUG: 2FA disabled");
                    }
                }

                // Handle reset 2FA
                if (isset($input['reset_2fa']) && $input['reset_2fa'] === true) {
                    $userData['google_2fa_secret'] = null;
                    $userData['google_2fa_enabled'] = 0;
                    $userData['google_2fa_recovery_codes'] = null;
                    $userData['google_2fa_setup_at'] = null;
                    error_log("UPDATE USER DEBUG: 2FA reset completed");
                }

                // Handle photo upload if provided
                if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
                    $photoPath = $this->handlePhotoUpload($_FILES['foto_profil']);
                    if ($photoPath) {
                        // Delete old photo if exists
                        if (!empty($existingUser['foto_profil'])) {
                            $this->deletePhoto($existingUser['foto_profil']);
                        }
                        $userData['foto_profil'] = $photoPath;
                    }
                }
                // Handle explicit remove photo when no new upload
                if (
                    (isset($input['remove_photo']) && (string)$input['remove_photo'] === '1')
                    && empty($_FILES['foto_profil']['name'])
                ) {
                    if (!empty($existingUser['foto_profil'])) {
                        $this->deletePhoto($existingUser['foto_profil']);
                    }
                    $userData['foto_profil'] = null;
                }

                // Always include timestamp
                $userData['tanggal_diperbarui'] = date('Y-m-d H:i:s');

                error_log("UPDATE USER DEBUG: Final userData = " . print_r($userData, true));

                $success = $this->penggunaModel->update($id, $userData);

                if ($success) {
                    error_log("UPDATE USER DEBUG: Database update successful");

                    // Get updated user data
                    $updatedUser = $this->penggunaModel->getById($id);

                    // SSE removed

                    $this->jsonResponse([
                        'success' => true,
                        'message' => 'Data pengguna berhasil diupdate',
                        'data' => $updatedUser
                    ]);
                } else {
                    throw new Exception("Gagal mengupdate data pengguna");
                }

            } catch (Exception $e) {
                error_log("UPDATE USER DEBUG: Exception = " . $e->getMessage());
                $this->jsonResponse([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
    }

    /**
     * Delete user
     */
    public function delete($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'DELETE' || $_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                // Check if user exists
                $user = $this->penggunaModel->getById($id);
                if (!$user) {
                    throw new Exception("Pengguna tidak ditemukan");
                }

                // Prevent self-deletion
                if ($user['id'] == ($_SESSION['user_id'] ?? 0)) {
                    throw new Exception("Tidak dapat menghapus akun sendiri");
                }

                $success = $this->penggunaModel->delete($id);

                if ($success) {
                    // Delete photo if exists
                    if (!empty($user['foto_profil'])) {
                        $this->deletePhoto($user['foto_profil']);
                    }

                    // SSE removed

                    $this->jsonResponse([
                        'success' => true,
                        'message' => 'Pengguna berhasil dihapus'
                    ]);
                } else {
                    throw new Exception("Gagal menghapus pengguna");
                }

            } catch (Exception $e) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
    }

    /**
     * Get user statistics
     */
    public function stats() {
        try {
            $stats = $this->penggunaModel->getStats();

            $this->jsonResponse([
                'success' => true,
                'data' => $stats
            ]);

        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Gagal mengambil statistik: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reset 2FA for user
     */
    public function reset2FA($id) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                // Check if user exists
                $user = $this->penggunaModel->getById($id);
                if (!$user) {
                    throw new Exception("Pengguna tidak ditemukan");
                }

                error_log("RESET 2FA DEBUG: Resetting 2FA for user ID = " . $id);

                // Reset all 2FA related fields
                $userData = [
                    'google_2fa_secret' => null,
                    'google_2fa_enabled' => 0,
                    'google_2fa_recovery_codes' => null,
                    'google_2fa_setup_at' => null,
                    'tanggal_diperbarui' => date('Y-m-d H:i:s')
                ];

                $success = $this->penggunaModel->update($id, $userData);

                if ($success) {
                    error_log("RESET 2FA DEBUG: 2FA reset successful for user ID = " . $id);

                    // Get updated user data
                    $updatedUser = $this->penggunaModel->getById($id);

                    // SSE removed

                    $this->jsonResponse([
                        'success' => true,
                        'message' => '2FA berhasil direset',
                        'data' => $updatedUser
                    ]);
                } else {
                    throw new Exception("Gagal mereset 2FA");
                }

            } catch (Exception $e) {
                error_log("RESET 2FA DEBUG: Exception = " . $e->getMessage());
                $this->jsonResponse([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }
        } else {
            $this->jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
        }
    }

    /**
     * Handle photo upload
     */
    private function handlePhotoUpload($file) {
        $uploadDir = __DIR__ . '/../../../../public_html/assets/uploads/profil/';
        if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }

        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new Exception('Upload tidak valid');
        }

        // Enforce 50KB limit
        $maxSize = 50 * 1024; // 50KB
        if ($file['size'] > $maxSize) {
            throw new Exception('Ukuran file terlalu besar. Maksimal 50KB');
        }

        // Strong MIME check
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMime = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowedMime[$mime])) {
            throw new Exception('Format file tidak didukung. Gunakan JPG, PNG, atau WEBP');
        }

        // Basic image dimension validation
        $imgInfo = @getimagesize($file['tmp_name']);
        if (!$imgInfo) { throw new Exception('File bukan gambar valid'); }
        $width = $imgInfo[0]; $height = $imgInfo[1];
        if ($width > 512 || $height > 512) { throw new Exception('Dimensi gambar terlalu besar (maks 512x512)'); }

        // Random cryptographic filename
        $ext = $allowedMime[$mime];
        $random = bin2hex(random_bytes(8));
        $filename = 'usr_' . date('YmdHis') . '_' . $random . '.' . $ext;
        $dest = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            throw new Exception('Gagal menyimpan file');
        }

        // Remove executable permissions just in case
        @chmod($dest, 0644);
        return $filename;
    }

    /**
     * Trigger SSE notification untuk update real-time
     */
    // triggerSSEUpdate removed (legacy real-time feature disabled)

    /**
     * Delete photo file
     */
    private function deletePhoto($photoPath) {
        // Handle both old format (profil/filename) and new format (filename)
        if (strpos($photoPath, 'profil/') === 0) {
            $fullPath = __DIR__ . '/../../../../public_html/assets/uploads/' . $photoPath;
        } else {
            $fullPath = __DIR__ . '/../../../../public_html/assets/uploads/profil/' . $photoPath;
        }

        if (file_exists($fullPath)) {
            unlink($fullPath);
            return true;
        }
        return false;
    }

    /**
     * Send JSON response
     */
    private function jsonResponse($data, $httpCode = 200) {
        header('Content-Type: application/json');
        http_response_code($httpCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }
}
?>
