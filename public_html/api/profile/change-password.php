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

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit;
    }

    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);

    // CSRF validation
    $providedToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? null);
    if (!validate_csrf_token($providedToken)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    // Validate required fields
    if (!isset($input['current_password']) || !isset($input['new_password']) || !isset($input['confirm_password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    // Validate new password confirmation
    if ($input['new_password'] !== $input['confirm_password']) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Password confirmation does not match']);
        exit;
    }

    // Get current user password
    $stmt = $pdo->prepare("SELECT password FROM pengguna WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit;
    }

    // Verify current password using bcrypt
    if (!password_verify($input['current_password'], $user['password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
        exit;
    }

    // Validate new password strength
    $newPassword = $input['new_password'];
    if (strlen($newPassword) < 8) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters long']);
        exit;
    }

    // Check for password complexity
    $hasUpper = preg_match('/[A-Z]/', $newPassword);
    $hasLower = preg_match('/[a-z]/', $newPassword);
    $hasNumber = preg_match('/[0-9]/', $newPassword);
    $hasSpecial = preg_match('/[!@#$%^&*(),.?":{}|<>]/', $newPassword);

    if (!$hasUpper || !$hasLower || !$hasNumber) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Password must contain uppercase, lowercase, and numeric characters']);
        exit;
    }

    // Hash new password using bcrypt
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);

    if (!$hashedPassword) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to hash password']);
        exit;
    }

    // Update password in database
    $stmt = $pdo->prepare("UPDATE pengguna SET password = ?, tanggal_diperbarui = NOW() WHERE id = ?");
    $stmt->execute([$hashedPassword, $userId]);

    if ($stmt->rowCount() === 0) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update password']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Password berhasil diperbarui'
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
