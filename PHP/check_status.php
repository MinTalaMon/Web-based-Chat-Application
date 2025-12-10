<?php
header('Content-Type: application/json');

if (!file_exists(__DIR__ . '/../dbconnect.php')) {
    echo json_encode([]);
    exit;
}
require_once __DIR__ . '/../dbconnect.php';

$user_ids = $_GET['user_id'] ?? '';
if (!$user_ids) {
    echo json_encode([]);
    exit;
}

$ids = array_map('intval', array_filter(explode(',', $user_ids)));
$ids = array_filter($ids, fn($id) => $id > 0);
$ids = array_slice(array_unique($ids), 0, 100); // Max 100 users

if (empty($ids)) {
    echo json_encode([]);
    exit;
}

$placeholders = str_repeat('?,', count($ids) - 1) . '?';
$stmt = $pdo->prepare("
    SELECT 
        user_id,
        last_seen,
        CASE 
            WHEN last_seen >= DATE_SUB(NOW(), INTERVAL 30 SECOND) THEN 1 
            ELSE 0 
        END AS is_online
    FROM users 
    WHERE user_id IN ($placeholders)
");
$stmt->execute($ids);

$result = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $result[(int)$row['user_id']] = [
        'is_online' => (bool)(int)$row['is_online'],
        'last_seen' => $row['last_seen']
    ];
}

echo json_encode($result);
?>