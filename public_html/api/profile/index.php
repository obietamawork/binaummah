<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../application/config/Database.php';

try {
    // Use the existing Database class
    $db = Database::getInstance();
    $pdo = $db->getConnection();

    // Check session (DRY via helper)
    ensure_session_started();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    $userId = $_SESSION['user_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get user profile
        $stmt = $pdo->prepare("
            SELECT id, nama_lengkap, email, nomor_whatsapp, alamat,
                   role, status, foto_profil, tanggal_dibuat,
                   last_login, google_2fa_enabled,
                   CASE WHEN google_2fa_secret IS NOT NULL AND google_2fa_secret != ''
                        THEN 1 ELSE 0 END as has_2fa_secret
            FROM pengguna
            WHERE id = ? AND status = 'aktif'
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }

        // Convert to frontend format
        $userData = [
            'id' => (int)$user['id'],
            'nama' => $user['nama_lengkap'],
            'email' => $user['email'],
            'whatsapp' => $user['nomor_whatsapp'],
            'alamat' => $user['alamat'],
            'role' => $user['role'],
            'status' => $user['status'],
            'photo_profile' => $user['foto_profil'],
            'created_at' => $user['tanggal_dibuat'],
            'last_login' => $user['last_login'],
            'is_2fa_enabled' => (bool)$user['google_2fa_enabled'],
            'has_2fa_secret' => (bool)$user['has_2fa_secret']
        ];

        echo json_encode([
            'success' => true,
            'data' => $userData
        ]);

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Update user profile
        $input = json_decode(file_get_contents('php://input'), true);

        // CSRF validation for POST
        $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? null);
        if (!validate_csrf_token($providedToken)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
            exit;
        }

        // Validate required fields
        if (!isset($input['nama']) || !isset($input['email']) || !isset($input['whatsapp'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }

        // Check if email already exists for other users
        $stmt = $pdo->prepare("SELECT id FROM pengguna WHERE email = ? AND id != ?");
        $stmt->execute([$input['email'], $userId]);
        if ($stmt->rowCount() > 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Email sudah digunakan oleh user lain']);
            exit;
        }

        // Update user data
        $stmt = $pdo->prepare("
            UPDATE pengguna
            SET nama_lengkap = ?, email = ?, nomor_whatsapp = ?, alamat = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $input['nama'],
            $input['email'],
            $input['whatsapp'],
            $input['alamat'] ?? '',
            $userId
        ]);

        // Get updated user data
        $stmt = $pdo->prepare("
            SELECT id, nama_lengkap, email, nomor_whatsapp, alamat,
                   role, status, foto_profil, tanggal_dibuat,
                   last_login, google_2fa_enabled
            FROM pengguna
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // Update session with new data
        $_SESSION['user_name'] = $user['nama_lengkap'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_photo'] = $user['foto_profil'];

        // Convert to frontend format
        $userData = [
            'id' => (int)$user['id'],
            'full_name' => $user['nama_lengkap'],
            'email' => $user['email'],
            'phone' => $user['nomor_whatsapp'],
            'address' => $user['alamat'],
            'role' => $user['role'],
            'status' => $user['status'],
            'photo_profile' => $user['foto_profil'],
            'created_at' => $user['tanggal_dibuat'],
            'last_login' => $user['last_login'],
            'two_fa_enabled' => (bool)$user['google_2fa_enabled']
        ];

        echo json_encode([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'data' => $userData
        ]);

    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }

} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
