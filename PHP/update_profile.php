<?php
// ini_set('display_errors', 0);
// ini_set('log_errors', 1);
// error_reporting(E_ALL);

session_start();
header('Content-Type: application/json');

// Safe include
if (!file_exists(__DIR__ . '/../dbconnect.php')) {
    error_log("update_profile.php: dbconnect.php not found");
    echo json_encode(['success' => false, 'error' => 'Service unavailable']);
    exit;
}
include_once __DIR__ . '/../dbconnect.php';

$response = [];

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// CSRF check
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf_token'] ?? '')) {
    error_log("CSRF attempt in profile update from user: $user_id");
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

// Validate input
$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');

if ($username === '' || $email === '') {
    echo json_encode(['success' => false, 'error' => 'Username and email cannot be empty']);
    exit;
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'error' => 'Invalid email format']);
    exit;
}

try {
    // Check if username/email
    $stmt = $pdo->prepare("
        SELECT user_id FROM users 
        WHERE (username = ? OR email = ?) AND user_id != ?
    ");
    $stmt->execute([$username, $email, $user_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Username or email already taken']);
        exit;
    }

    $profile_picture = null;
    $uploadDir = __DIR__ . '/../uploads/';
    
    // Create upload dir if missing
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            error_log("Failed to create upload directory: $uploadDir");
            echo json_encode(['success' => false, 'error' => 'Upload directory error']);
            exit;
        }
    }
    // Handle file upload
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['profile_picture']['tmp_name'];
        $fileName = $_FILES['profile_picture']['name'];
        $fileSize = $_FILES['profile_picture']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($ext, $allowed)) {
            echo json_encode(['success' => false, 'error' => 'Invalid image type. Allowed: JPG, PNG, GIF']);
            exit;
        }

        if ($fileSize > 2 * 1024 * 1024) {
            echo json_encode(['success' => false, 'error' => 'File size exceeds 2MB limit']);
            exit;
        }
        // Verify it's a real image
        $imageInfo = getimagesize($fileTmp);
        if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF])) {
            echo json_encode(['success' => false, 'error' => 'File is not a valid image']);
            exit;
        }
        // Generate safe filename
        $newFileName = 'profile_' . $user_id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $targetPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmp, $targetPath)) {
            $profile_picture = 'uploads/' . $newFileName;
        
            $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $oldPic = $stmt->fetchColumn();
            if ($oldPic && strpos($oldPic, 'default.png') === false && file_exists(__DIR__ . '/../' . $oldPic)) {
                unlink(__DIR__ . '/../' . $oldPic);
            }
        } else {
            error_log("Failed to move uploaded file to: $targetPath");
            echo json_encode(['success' => false, 'error' => 'Failed to save image']);
            exit;
        }
    }
    // Update user
    $fields = ['username' => $username, 'email' => $email];
    if ($profile_picture) {
        $fields['profile_picture'] = $profile_picture;
    }

    $sql = "UPDATE users SET " . implode(', ', array_map(fn($k) => "$k = ?", array_keys($fields))) . " WHERE user_id = ?";
    $params = array_values($fields);
    $params[] = $user_id;

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Update session data
    $_SESSION['username'] = $username;
    if ($profile_picture) {
        $_SESSION['profile_picture'] = $profile_picture;
    }

    // Regenerate CSRF token
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $response = [
        'success' => true,
        'username' => $username,
        'email' => $email,
        'profile_picture' => $profile_picture ?? null,
        'csrf_token' => $_SESSION['csrf_token']
    ];

} catch (PDOException $e) {
    error_log("Profile update DB error: " . $e->getMessage());
    $response = ['success' => false, 'error' => 'Database error. Please try again.'];
} catch (Exception $e) {
    error_log("Profile update error: " . $e->getMessage());
    $response = ['success' => false, 'error' => 'An unexpected error occurred.'];
}

echo json_encode($response);
?>