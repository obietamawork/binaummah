<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../../application/helpers/SessionHelper.php';
require_once __DIR__ . '/../../../application/helpers/UrlHelper.php';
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

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    // CSRF validation (support header and form field)
    $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
    if (!validate_csrf_token($providedToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    // Check if file was uploaded
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
        exit;
    }

    $file = $_FILES['photo'];

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF allowed']);
        exit;
    }

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum 2MB allowed']);
        exit;
    }

    // Get current user data to delete old photo
    $stmt = $pdo->prepare("SELECT foto_profil FROM pengguna WHERE id = ?");
    $stmt->execute([$userId]);
    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

    // Create upload directory if it doesn't exist
    $uploadDir = '../../assets/uploads/profil/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'user_' . time() . '_' . uniqid() . '.' . $extension;
    $uploadPath = $uploadDir . $filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
        exit;
    }

    // Update database
    $stmt = $pdo->prepare("UPDATE pengguna SET foto_profil = ? WHERE id = ?");
    $stmt->execute([$filename, $userId]);

    // Delete old photo if exists
    if ($currentUser['foto_profil'] && $currentUser['foto_profil'] !== $filename) {
        $oldPhotoPath = $uploadDir . $currentUser['foto_profil'];
        if (file_exists($oldPhotoPath)) {
            unlink($oldPhotoPath);
        }
    }

    // Update session
    $_SESSION['user_photo'] = $filename;

    echo json_encode([
        'success' => true,
        'message' => 'Foto profil berhasil diperbarui',
        'data' => [
            'filename' => $filename,
            'url' => base_url('assets/uploads/profil/' . $filename)
        ]
    ]);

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
