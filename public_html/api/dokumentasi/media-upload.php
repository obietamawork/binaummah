<?php
// Dokumentasi Media Upload API (standardized via ApiAuth)

require_once __DIR__ . '/../middleware/ApiAuth.php';
require_once __DIR__ . '/../middleware/SecurityMiddleware.php';
require_once __DIR__ . '/../../../application/config/Database.php';

$api = new ApiAuth();

// Preflight OPTIONS
$api->handlePreflight();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $api->errorResponse('Method not allowed', 405);
    }

    // Require authenticated admin or superadmin
    $api->validateRequest(true, ['admin','superadmin']);
    csrf_validate_or_fail();
    rate_limit_check('dokumentasi_media_upload', 20, 60);

    // Allow temporary upload without dokumentasi_id for new documentation
    $dokId = (int)($_POST['dokumentasi_id'] ?? 0);
    $isTemporary = ($dokId <= 0);

    if (!$isTemporary && !isset($_POST['dokumentasi_id'])) {
        $api->errorResponse('dokumentasi_id wajib diisi untuk dokumentasi existing', 400);
    }

    // Accept either 'files[]' (multiple) or single 'media'
    if (empty($_FILES['files']) && empty($_FILES['media'])) {
        // Often caused by PHP upload limits: post_max_size / upload_max_filesize
        $postMax = ini_get('post_max_size');
        $uploadMax = ini_get('upload_max_filesize');
        $contentLen = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
        $msg = 'Tidak ada file yang diupload';
        $debug = [ 'post_max_size' => $postMax, 'upload_max_filesize' => $uploadMax, 'content_length' => $contentLen, 'keys' => array_keys($_POST ?: []) ];
        $api->errorResponse($msg, 400, ['debug' => $debug]);
    }

    $db = Database::getInstance()->getConnection();

    // For existing documentation, verify it exists
    if (!$isTemporary) {
        $chk = $db->prepare('SELECT id FROM dokumentasi WHERE id = ?');
        $chk->execute([$dokId]);
        if (!$chk->fetchColumn()) {
            $api->errorResponse('Dokumentasi tidak ditemukan', 404);
        }
    }

    // Save under assets/uploads/dokumentasi to match frontend expectations
    $uploadDir = __DIR__ . '/../../assets/uploads/dokumentasi/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            $api->errorResponse('Gagal membuat direktori upload', 500);
        }
    }

    // Only allow images now (videos replaced by YouTube embed via youtube_url)
    $allowedImage = ['jpg','jpeg','png','gif'];
    $allowedVideo = []; // legacy disabled

    // New policy: max 500KB per image
    $maxImage = 500 * 1024;   // 500KB
    $maxVideo = 0; // disabled

    if (!empty($_FILES['files'])) {
        $names = $_FILES['files']['name'];
        $tmpNames = $_FILES['files']['tmp_name'];
        $sizes = $_FILES['files']['size'];
        $errors = $_FILES['files']['error'];
    } else {
        // Normalize single upload to arrays
        $names = [ $_FILES['media']['name'] ];
        $tmpNames = [ $_FILES['media']['tmp_name'] ];
        $sizes = [ $_FILES['media']['size'] ];
        $errors = [ $_FILES['media']['error'] ];
    }

    $uploaded = [];
    $skipped = [];

    // For temporary uploads, we'll store files but not insert to DB yet
    if ($isTemporary) {
        // Just upload files and return file info for frontend to handle later
        for ($i = 0; $i < count($names); $i++) {
            if ($errors[$i] !== UPLOAD_ERR_OK) {
                $skipped[] = [
                    'name' => $names[$i] ?? '',
                    'reason' => 'upload_error',
                    'error_code' => $errors[$i]
                ];
                continue;
            }
            $orig = $names[$i];
            $tmp = $tmpNames[$i];
            $size = (int)$sizes[$i];
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

            $type = null;
            if (in_array($ext, $allowedImage, true)) {
                if ($size > $maxImage) {
                    $skipped[] = [ 'name' => $orig, 'reason' => 'size_exceeds_limit', 'limit_kb' => (int)($maxImage/1024) ];
                    continue;
                }
                $type = 'gambar';
            } else {
                $skipped[] = [ 'name' => $orig, 'reason' => 'unsupported_extension_only_image_allowed' ];
                continue;
            }

            $safeName = uniqid('dok_', true) . '.' . $ext;
            $destPath = $uploadDir . $safeName;
            if (!move_uploaded_file($tmp, $destPath)) {
                $skipped[] = [ 'name' => $orig, 'reason' => 'move_failed' ];
                continue;
            }

            $relativePath = 'assets/uploads/dokumentasi/' . $safeName;
            $uploaded[] = [
                'file_path' => $relativePath,
                'nama' => $safeName,
                'tipe' => $type,
                'temp_file' => true // Mark as temporary
            ];
        }
    } else {
        // Normal flow: insert to database immediately
        $insert = $db->prepare('INSERT INTO media_dokumentasi (dokumentasi_id, nama, tipe) VALUES (?, ?, ?)');

        for ($i = 0; $i < count($names); $i++) {
            if ($errors[$i] !== UPLOAD_ERR_OK) {
                $skipped[] = [
                    'name' => $names[$i] ?? '',
                    'reason' => 'upload_error',
                    'error_code' => $errors[$i]
                ];
                continue;
            }
            $orig = $names[$i];
            $tmp = $tmpNames[$i];
            $size = (int)$sizes[$i];
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

            $type = null;
            if (in_array($ext, $allowedImage, true)) {
                if ($size > $maxImage) {
                    $skipped[] = [ 'name' => $orig, 'reason' => 'size_exceeds_limit', 'limit_kb' => (int)($maxImage/1024) ];
                    continue;
                }
                $type = 'gambar';
            } else {
                $skipped[] = [ 'name' => $orig, 'reason' => 'unsupported_extension_only_image_allowed' ];
                continue;
            }

            $safeName = uniqid('dok_', true) . '.' . $ext;
            $destPath = $uploadDir . $safeName;
            if (!move_uploaded_file($tmp, $destPath)) {
                $skipped[] = [ 'name' => $orig, 'reason' => 'move_failed' ];
                continue;
            }

            $relativePath = 'assets/uploads/dokumentasi/' . $safeName;
            $insert->execute([$dokId, $safeName, $type]);
            $uploaded[] = [
                'file_path' => $relativePath,
                'nama' => $safeName,
                'tipe' => $type
            ];
        }
    }

    // If nothing uploaded but some skipped, return clear error with reasons
    if (empty($uploaded) && !empty($skipped)) {
        $limits = [ 'image_max_kb' => (int)($maxImage/1024), 'only_images_allowed' => true ];
        $api->errorResponse('Tidak ada file valid (hanya gambar <=500KB diperbolehkan).', 400, [ 'skipped' => $skipped, 'limits' => $limits ]);
    }

    $api->successResponse([ 'uploaded' => $uploaded, 'skipped' => $skipped ], 'Upload berhasil', 200);
} catch (Exception $e) {
    error_log('dokumentasi/media-upload error: '.$e->getMessage());
    $api->errorResponse('Internal error', 500, ['error' => $e->getMessage()]);
}

