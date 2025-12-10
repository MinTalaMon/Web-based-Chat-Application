<?php
session_start();
include_once "dbconnect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fetch current user info
$stmt = $pdo->prepare("SELECT user_id, username, profile_picture, email FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Determine chat partner or group
$chatWith = null;
$groupId = null;
$chatPartner = null;
$groupInfo = null;
$isGroupChat = false;

if (isset($_GET['user_id'])) {
    $chatWith = filter_var($_GET['user_id'], FILTER_VALIDATE_INT);
    if ($chatWith === false || $chatWith <= 0 || $chatWith === $user_id) $chatWith = null;
} elseif (isset($_GET['group_id'])) {
    $groupId = filter_var($_GET['group_id'], FILTER_VALIDATE_INT);
    if ($groupId === false || $groupId <= 0) $groupId = null;
    $isGroupChat = true;
}

// Fetch chat friend
if ($chatWith) {
    $stmt = $pdo->prepare("SELECT user_id, username, profile_picture FROM users WHERE user_id = ?");
    $stmt->execute([$chatWith]);
    $chatPartner = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fetch group
if ($groupId) {
    $stmt = $pdo->prepare("
        SELECT 
            g.group_id, 
            g.group_name, 
            g.group_avatar,
            COUNT(gm.user_id) as member_count
        FROM groups g
        LEFT JOIN group_members gm ON g.group_id = gm.group_id
        WHERE g.group_id = ?
        GROUP BY g.group_id, g.group_name, g.group_avatar
    ");
    $stmt->execute([$groupId]);
    $groupInfo = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ChatConnect</title>
    <link href="style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body>
<div class="container-chat d-flex">
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header d-flex align-items-center justify-content-between p-2 text-white">
            <div class="d-flex align-items-center">
                <div class="profile-container">
                    <img src="<?= htmlspecialchars($user['profile_picture'] ?? 'uploads/default.png') ?>" 
                         alt="Profile" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover; border:2px solid #fff;">
                    <span class="online-indicator online"></span>
                </div>
                <div class="d-flex flex-column">
                    <span class="fw-bold"><?= htmlspecialchars($user['username']) ?></span>
                    <small id="ownStatusText" class="status-text text-success">Online</small>
                </div>
            </div>
            <div>
                <button class="btn btn-link text-light me-2 p-0" data-bs-toggle="modal" data-bs-target="#profileModal" title="Profile">
                    <i class="fas fa-user-circle fa-lg"></i>
                </button>
                <button class="btn btn-link text-light me-2 p-0" data-bs-toggle="modal" data-bs-target="#addFriendModal" title="Add Friend">
                    <i class="fas fa-user-plus fa-lg"></i>
                </button>
                <button class="btn btn-link text-light me-2 p-0" data-bs-toggle="modal" data-bs-target="#createGroupModal" title="Create Group">
                    <i class="fas fa-users fa-lg"></i>
                </button>
                <a href="logout.php" class="text-light"><i class="fas fa-sign-out-alt fa-lg"></i></a>
            </div>
        </div>

        <div class="chat-list list-group list-group-flush" id="chatList"></div>

    </div>

    <!-- Chat -->
    <div class="main-chat">
        <?php if (($chatWith && $chatPartner) || ($groupId && $groupInfo)): ?>
        <div class="chat-header">
            <?php if ($chatWith && $chatPartner): ?>
            <div class="profile-container">
                <img src="<?= htmlspecialchars($chatPartner['profile_picture'] ?? 'uploads/default.png') ?>" 
                     alt="Avatar" onerror="this.src='uploads/default.png'">
            </div>
            <div class="ms-2">
                <span class="username"><?= htmlspecialchars($chatPartner['username']) ?></span><br>
                <small id="chatOnlineStatus" class="text-muted">Offline</small>
            </div>
            <?php elseif ($groupId && $groupInfo): ?>
                <img src="<?= htmlspecialchars($groupInfo['group_avatar'] ?? 'uploads/default.png') ?>" 
                     alt="Group Avatar" style="width:40px;height:40px;object-fit:cover;border-radius: 50%;">
                <div>
                    <span class="username ms-2 fw-bold"><?= htmlspecialchars($groupInfo['group_name']) ?></span><br>
                    <small class="text-muted ms-2" style="color:#001f3f !important;font-size: 0.85rem;opacity: 1 !important;">
                        <?= (int)($groupInfo['member_count'] ?? 0) ?> member<?= ((int)($groupInfo['member_count'] ?? 0) !== 1) ? 's' : '' ?>
                    </small>
                </div>
            <?php endif; ?>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="text-center text-muted mt-5">Start the conversation 💬</div>
        </div>
        <div class="chat-input">
            <input type="text" id="messageInput" class="form-control" placeholder="Type a message..." maxlength="500">
            <button id="sendBtn" class="btn btn-primary"><i class="fas fa-paper-plane"></i></button>
        </div>
        <?php else: ?>
        <div class="d-flex flex-column justify-content-center align-items-center h-100 text-white">
            <i class="fas fa-comments fa-3x mb-3"></i>
            <h5>Select a chat to start messaging</h5>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modals -->
<?php 
include 'modal/profile.php';
include 'modal/add_friend.php';
include 'modal/create_group.php';
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

<script>
window.chatConfig = {
    chatWith: <?= $chatWith ? (int)$chatWith : 'null' ?>,
    groupId: <?= $groupId ? (int)$groupId : 'null' ?>,
    userId: <?= $user_id ?>,
    csrf: '<?= $_SESSION['csrf_token'] ?>',
    isGroupChat: <?= $isGroupChat ? 'true':'false' ?>
};
</script>

<!-- JS Files -->
<script src="JS/friend_modal.js"></script>
<script src="JS/profile_modal.js"></script>
<script src="JS/group_modal.js"></script>
<script src="JS/message_load.js"></script>
<script src="JS/send_message.js"></script>
<script src="JS/chat_list.js"></script>
<script src="JS/status.js"></script>

</body>
</html>