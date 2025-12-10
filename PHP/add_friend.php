<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 0);
// ini_set('log_errors', 1);     

session_start();
header('Content-Type: application/json');

if (!file_exists(__DIR__ . '/../dbconnect.php')) {
    error_log("System error: dbconnect.php missing");
    echo json_encode(['success' => false, 'error' => 'Service unavailable']);
    exit;
}
include_once __DIR__ . '/../dbconnect.php';


if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// CSRF Protection
if (!isset($_POST['csrf']) || $_POST['csrf'] !== ($_SESSION['csrf_token'] ?? '')) {
    error_log("CSRF attempt from user ID: " . $user_id);
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

// Input validation
$friend_username = trim($_POST['friend_username'] ?? '');
if ($friend_username === '') {
    echo json_encode(['success' => false, 'error' => 'Username cannot be empty']);
    exit;
}

try {
    $pdo->beginTransaction();
    // Check if user exists
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
    $stmt->execute([$friend_username]);
    $friend = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$friend) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'error' => 'User not found']);
        exit;
    }

    $friend_id = (int)$friend['user_id'];
    if ($friend_id === $user_id) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'error' => "You can't add yourself"]);
        exit;
    }
    // Check existing friendship
    $stmt = $pdo->prepare("
        SELECT 1 FROM friends 
        WHERE (user_id = ? AND friend_id = ?) 
           OR (user_id = ? AND friend_id = ?)
        FOR UPDATE
    ");
    $stmt->execute([$user_id, $friend_id, $friend_id, $user_id]);
    
    if ($stmt->fetch()) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'error' => 'Already friends']);
        exit;
    }
    // Create friendship
    $stmt = $pdo->prepare("INSERT INTO friends (user_id, friend_id) VALUES (?, ?)");
    $stmt->execute([$user_id, $friend_id]);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Friend added successfully']);

} catch (PDOException $e) {
    $pdo->rollback();

    error_log("Add friend DB error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error. Please try again.']);
} catch (Exception $e) {
    $pdo->rollback();
    error_log("Add friend general error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'An unexpected error occurred.']);
}
?>