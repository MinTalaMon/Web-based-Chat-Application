<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit;
}

if (!file_exists(__DIR__ . '/../dbconnect.php')) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'DB unavailable']);
    exit;
}
require_once __DIR__ . '/../dbconnect.php';

$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("UPDATE users SET last_seen = NOW() WHERE user_id = ?");
    $stmt->execute([$user_id]);

    echo json_encode([
        'status' => 'success',
        'user_id' => $user_id,
        'timestamp' => date('Y-m-d H:i:s')
    ]);

} catch (PDOException $e) {
    error_log("Status update error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to update status']);
}
?>