<?php
// ini_set('display_errors', 0);
// ini_set('log_errors', 1);
// error_reporting(E_ALL);

session_start();
header('Content-Type: application/json');

// Safe include
$dbcPath = __DIR__ . '/../dbconnect.php';
if (!file_exists($dbcPath)) {
    error_log("get_chatlist.php: dbconnect.php not found at $dbcPath");
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Service unavailable']);
    exit;
}
include_once $dbcPath;

// Authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.user_id, u.username, u.profile_picture, u.last_seen
        FROM users u
        INNER JOIN friends f ON (
            (f.user_id = ? AND f.friend_id = u.user_id)
            OR
            (f.friend_id = ? AND f.user_id = u.user_id)
        )
        WHERE u.user_id != ?
    ");
    $stmt->execute([$user_id, $user_id, $user_id]);
    $friends = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT 
            g.group_id, 
            g.group_name, 
            g.group_avatar,
            COUNT(gm.user_id) as member_count
        FROM groups g
        INNER JOIN group_members gm_current ON g.group_id = gm_current.group_id
        LEFT JOIN group_members gm ON g.group_id = gm.group_id
        WHERE gm_current.user_id = ?
        GROUP BY g.group_id, g.group_name, g.group_avatar
        ORDER BY g.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $chat_list = [];
    // Process friends
    foreach ($friends as $f) {
        $isOnline = false;
        if (!empty($f['last_seen'])) {
            $lastSeen = new DateTime($f['last_seen']);
            $now = new DateTime();
            $diffSeconds = $now->getTimestamp() - $lastSeen->getTimestamp();
            $isOnline = $diffSeconds < 30; // Online active in last 30s
        }

        $chat_list[] = [
            'type' => 'user',
            'id' => (int)$f['user_id'],
            'name' => htmlspecialchars($f['username'], ENT_QUOTES, 'UTF-8'),
            'picture' => !empty($f['profile_picture']) 
                ? htmlspecialchars($f['profile_picture'], ENT_QUOTES, 'UTF-8') 
                : 'uploads/default.png',
            'is_online' => $isOnline
        ];
    }
    //groups member_count
    foreach ($groups as $g) {
        $chat_list[] = [
            'type' => 'group',
            'id' => (int)$g['group_id'],
            'name' => htmlspecialchars($g['group_name'], ENT_QUOTES, 'UTF-8'),
            'picture' => !empty($g['group_avatar']) 
                ? htmlspecialchars($g['group_avatar'], ENT_QUOTES, 'UTF-8') 
                : 'uploads/group_default.png',
            'member_count' => (int)$g['member_count'] 
        ];
    }

    //Sort online,offline,group
    usort($chat_list, function($a, $b) {
        if ($a['type'] !== $b['type']) {
            return $a['type'] === 'group' ? 1 : -1;
        }
        if ($a['type'] === 'user' && $b['type'] === 'user') {
            if ($a['is_online'] === $b['is_online']) {
                return strcasecmp($a['name'], $b['name']);
            }
            return $b['is_online'] - $a['is_online'];
        }
        return $a['id'] - $b['id'];
    });

    echo json_encode(['success' => true, 'chat_list' => $chat_list]);

} catch (PDOException $e) {
    error_log("get_chatlist.php DB error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
} catch (Exception $e) {
    error_log("get_chatlist.php error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error']);
    exit;
}
?>