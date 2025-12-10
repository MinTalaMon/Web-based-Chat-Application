<?php
// ini_set('display_errors', 0);
// ini_set('log_errors', 1);
// error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Safe include
if (!file_exists(__DIR__ . '/../dbconnect.php')) {
    error_log("get_message.php: dbconnect.php not found");
    echo json_encode(['messages' => []]);
    exit;
}
include_once __DIR__ . '/../dbconnect.php';

$user_id = (int)($_SESSION['user_id'] ?? 0);
if (!$user_id) {
    http_response_code(401);
    echo json_encode(['messages' => []]);
    exit;
}

$chatWith = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
$groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : null;
$last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

try {
    $messages = [];

    if ($chatWith) {
        // Verify friendship
        $stmt = $pdo->prepare("
            SELECT 1 FROM friends 
            WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)
        ");
        $stmt->execute([$user_id, $chatWith, $chatWith, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['messages' => []]);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT m.message_id AS id, m.message, m.sender_id, m.created_at, 
                   u.username, u.profile_picture
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE ((m.sender_id = ? AND m.receiver_id = ?) 
                   OR (m.sender_id = ? AND m.receiver_id = ?))
              AND m.message_id > ?
            ORDER BY m.message_id ASC
        ");
        $stmt->execute([$user_id, $chatWith, $chatWith, $user_id, $last_id]);

    } elseif ($groupId) {
        // Verify group membership
        $stmt = $pdo->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->execute([$groupId, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['messages' => []]);
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT m.message_id AS id, m.message, m.sender_id, m.created_at, 
                   u.username, u.profile_picture
            FROM messages m
            JOIN users u ON m.sender_id = u.user_id
            WHERE m.group_id = ? AND m.message_id > ?
            ORDER BY m.message_id ASC
        ");
        $stmt->execute([$groupId, $last_id]);

    } else {
        echo json_encode(['messages' => []]);
        exit;
    }

    foreach ($stmt as $msg) {
        $messages[] = [
            'id' => (int)$msg['id'],
            'message' => htmlspecialchars($msg['message'] ?? '', ENT_QUOTES, 'UTF-8'),
            'sender_id' => (int)$msg['sender_id'],
            'username' => htmlspecialchars($msg['username'] ?? '', ENT_QUOTES, 'UTF-8'),
            'profile_picture' => htmlspecialchars($msg['profile_picture'] ?? 'uploads/default.png', ENT_QUOTES, 'UTF-8'),
            'time' => date("h:i A", strtotime($msg['created_at'] ?? 'now'))
        ];
    }

    echo json_encode(['messages' => $messages]);

} catch (PDOException $e) {
    error_log("get_message.php DB error: " . $e->getMessage());
    echo json_encode(['messages' => []]);
} catch (Exception $e) {
    error_log("get_message.php error: " . $e->getMessage());
    echo json_encode(['messages' => []]);
}
?>