<?php
session_start();
include_once "dbconnect.php"; 

if (isset($_SESSION['user_id'])) {
    try {
        // Update user status to offline
        $stmt = $pdo->prepare("UPDATE users SET status = 'offline' WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (Exception $e) {
        // error_log("Logout error: " . $e->getMessage());
    }
}

// Destroy session completely
$_SESSION = [];
session_unset();
session_destroy();

// Redirect to login
header("Location: boot.php");
exit;
