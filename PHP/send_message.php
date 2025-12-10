<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');

// Safe include
if (!file_exists(__DIR__ . '/../dbconnect.php')) {
    error_log("send_message.php: dbconnect.php not found");
    echo json_encode(['error' => 'Service unavailable']);
    exit;
}
include_once __DIR__ . '/../dbconnect.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    error_log("CSRF attempt from user: " . ($_SESSION['user_id'] ?? 'unknown'));
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : null;
$group_id = isset($_POST['group_id']) ? (int)$_POST['group_id'] : null;
$message = trim($_POST['message'] ?? '');

// Validate context
if ($group_id && $receiver_id) {
    echo json_encode(['error' => 'Cannot send to group and user simultaneously']);
    exit;
}

if (!$group_id && !$receiver_id) {
    echo json_encode(['error' => 'Recipient not specified']);
    exit;
}

// Message is required
if (!$message) {
    echo json_encode(['error' => 'Message is required']);
    exit;
}

try {
    $pdo->beginTransaction();

    if ($group_id) {
        // Verify user is in group
        $stmt = $pdo->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$group_id, $user_id]);
        if (!$stmt->fetch()) {
            $pdo->rollback();
            echo json_encode(['error' => 'You are not a member of this group']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, group_id, message, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $group_id, $message]);
    } else {
        // Verify friendship
        $stmt = $pdo->prepare("
            SELECT 1 FROM friends 
            WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)
        ");
        $stmt->execute([$user_id, $receiver_id, $receiver_id, $user_id]);
        if (!$stmt->fetch()) {
            $pdo->rollback();
            echo json_encode(['error' => 'You are not friends with this user']);
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, receiver_id, message, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $receiver_id, $message]);
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message_id' => $pdo->lastInsertId()]);

} catch (PDOException $e) {
    $pdo->rollback();
    error_log("Send message DB error: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to send message. Please try again.']);
} catch (Exception $e) {
    $pdo->rollback();
    error_log("Send message error: " . $e->getMessage());
    echo json_encode(['error' => 'An unexpected error occurred.']);
}
?>