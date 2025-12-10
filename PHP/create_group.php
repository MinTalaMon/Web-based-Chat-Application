<?php
// ini_set('display_errors', 0);
// ini_set('log_errors', 1);
// error_reporting(E_ALL);

session_start();
header('Content-Type: application/json');

// Safe include
if (!file_exists(__DIR__ . '/../dbconnect.php')) {
    error_log("create_group.php: dbconnect.php not found");
    echo json_encode(['success' => false, 'error' => 'Service unavailable']);
    exit;
}
include_once __DIR__ . '/../dbconnect.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// CSRF check
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf_token'] ?? '')) {
    error_log("CSRF attempt in group creation from user: $user_id");
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

// Validate group name
$group_name = trim($_POST['group_name'] ?? '');
if ($group_name === '') {
    echo json_encode(['success' => false, 'error' => 'Group name is required']);
    exit;
}
if (strlen($group_name) > 50) {
    echo json_encode(['success' => false, 'error' => 'Group name must be 50 characters or less']);
    exit;
}

// Validate members
$members_input = trim($_POST['members'] ?? '');
$member_usernames = [];
if ($members_input !== '') {
    $member_usernames = array_filter(array_map('trim', explode(',', $members_input)));

}

$group_avatar = 'uploads/group_default.png'; 
// Handle group picture upload
if (isset($_FILES['group_avatar']) && $_FILES['group_avatar']['error'] === UPLOAD_ERR_OK) {
    $fileTmp = $_FILES['group_avatar']['tmp_name'];
    $fileName = $_FILES['group_avatar']['name'];
    $fileSize = $_FILES['group_avatar']['size'];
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

    $imageInfo = getimagesize($fileTmp);
    if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF])) {
        echo json_encode(['success' => false, 'error' => 'File is not a valid image']);
        exit;
    }

    // Generate secure filename
    $safeFileName = 'group_' . bin2hex(random_bytes(16)) . '.' . $ext;
    $uploadDir = __DIR__ . '/../uploads/';
    $uploadPath = $uploadDir . $safeFileName;

    // Create uploads directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            error_log("Failed to create uploads directory: $uploadDir");
            echo json_encode(['success' => false, 'error' => 'Server configuration error']);
            exit;
        }
    }

    // Move uploaded file
    if (move_uploaded_file($fileTmp, $uploadPath)) {
        $group_avatar = 'uploads/' . $safeFileName; // relative path for web access
    } else {
        error_log("Failed to move uploaded file from $fileTmp to $uploadPath");
        echo json_encode(['success' => false, 'error' => 'Failed to save group picture']);
        exit;
    }
}

try {
    $pdo->beginTransaction();

    //Check for duplicate group name
    $stmt = $pdo->prepare("SELECT group_id FROM groups WHERE group_name = ? AND created_by = ?");
    $stmt->execute([$group_name, $user_id]);
    if ($stmt->fetch()) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'error' => 'You already have a group with this name']);
        exit;
    }

    // Insert group
    $stmt = $pdo->prepare("INSERT INTO groups (group_name, group_avatar, created_by, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$group_name, $group_avatar, $user_id]);
    $group_id = $pdo->lastInsertId();

    // Add creator as member
    $stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id, joined_at) VALUES (?, ?, NOW())");
    $stmt->execute([$group_id, $user_id]);

    // Add invited members (only if they are friends)
    if (!empty($member_usernames)) {
        $placeholders = implode(',', array_fill(0, count($member_usernames), '?'));
        $stmt = $pdo->prepare("
            SELECT u.user_id 
            FROM users u
            INNER JOIN friends f ON (
                (f.user_id = ? AND f.friend_id = u.user_id)
                OR
                (f.friend_id = ? AND f.user_id = u.user_id)
            )
            WHERE u.username IN ($placeholders)
        ");
        $params = array_merge([$user_id, $user_id], $member_usernames);
        $stmt->execute($params);
        $valid_members = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Insert valid friends
        if (!empty($valid_members)) {
            $stmtInsert = $pdo->prepare("INSERT INTO group_members (group_id, user_id, joined_at) VALUES (?, ?, NOW())");
            foreach ($valid_members as $friend_id) {
                if ($friend_id != $user_id) {
                    $stmtInsert->execute([$group_id, $friend_id]);
                }
            }
        }
    }

    $pdo->commit();

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    echo json_encode([
        'success' => true,
        'group_id' => $group_id,
        'group_name' => $group_name,
        'group_avatar' => $group_avatar,
        'csrf_token' => $_SESSION['csrf_token']
    ]);

} catch (PDOException $e) {
    $pdo->rollback();
    error_log("Group creation DB error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error. Please try again.']);
} catch (Exception $e) {
    $pdo->rollback();
    error_log("Group creation error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'An unexpected error occurred.']);
}
?>