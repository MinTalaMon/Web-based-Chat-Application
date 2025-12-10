<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$root = $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__, 2);
if (!file_exists($root . '/dbconnect.php')) {
    error_log("dbconnect.php not found");
    echo json_encode([]);
    exit;
}
include_once $root . '/dbconnect.php';

$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT 
            u.user_id,
            u.username,
            u.profile_picture,
            u.last_seen,
            CASE 
                WHEN u.last_seen >= NOW() - INTERVAL 30 SECOND THEN 1 
                ELSE 0 
            END AS is_online
        FROM friends f
        INNER JOIN users u ON (
            u.user_id = CASE 
                WHEN f.user_id = ? THEN f.friend_id 
                ELSE f.user_id 
            END
        )
        WHERE f.user_id = ? OR f.friend_id = ?
    ");

    $stmt->execute([$user_id, $user_id, $user_id]);
    $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);
    //Sort online first
    usort($friends, function($a, $b) {
        if ($a['is_online'] === $b['is_online']) {
            return strcasecmp($a['username'], $b['username']);
        }
        return $b['is_online'] - $a['is_online'];
    });

    echo json_encode($friends);

} catch (Exception $e) {
    error_log("Fetch friends error: " . $e->getMessage());
    echo json_encode([]);
}
?>