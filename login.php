<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include_once "dbconnect.php";
date_default_timezone_set("Asia/Yangon");

$lock_duration = 180; // 3 minutes

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login"])) {
    $email = trim($_POST["email"] ?? '');
    $password = $_POST["password"] ?? '';

    unset($_SESSION['login_error'], $_SESSION['login_success']);

    try {
        $stmt = $pdo->prepare("SELECT user_id, username, password_hash, fail_attempt, last_fail_login FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $current_time = time();
            $last_fail = $user['last_fail_login'] ? strtotime($user['last_fail_login']) : 0;
            $lock_expire = $last_fail + $lock_duration;

            if ($user['fail_attempt'] >= 3 && $user['last_fail_login'] && $current_time < $lock_expire) {
                $remaining = $lock_expire - $current_time;
                $minutes = floor($remaining / 60);
                $seconds = $remaining % 60;
                $_SESSION['login_error'] = "Account locked. Try again after {$minutes} minute(s) {$seconds} second(s).";
            } else {
                if ($user['fail_attempt'] >= 3 && $current_time >= $lock_expire) {
                    $reset = $pdo->prepare("UPDATE users SET fail_attempt = 0, last_fail_login = NULL WHERE user_id = ?");
                    $reset->execute([$user['user_id']]);
                }

                if (password_verify($password, $user['password_hash'])) {
                    $update = $pdo->prepare("UPDATE users SET fail_attempt = 0, last_fail_login = NULL, status = 'online' WHERE user_id = ?");
                    $update->execute([$user['user_id']]);

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    header("Location: boot.php");
                    exit;
                } else {
                    $fail = $pdo->prepare("UPDATE users SET fail_attempt = fail_attempt + 1, last_fail_login = NOW() WHERE user_id = ?");
                    $fail->execute([$user['user_id']]);
                    $_SESSION['login_error'] = "Invalid email or password.";
                }
            }
        } else {
            $_SESSION['login_error'] = "Invalid email or password.";
        }
    } catch (Exception $e) {
        $_SESSION['login_error'] = "System error. Please try again.";
    }

    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | ChatConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="login-page">

<div class="card">
    <h4 class="text-black">Welcome To <strong class="text-white">WeTalk</strong></h4>
    <p class="text-center mb-4" style="opacity: 0.8;">Login to your account</p>

    <?php if (!empty($_SESSION['login_success'])): ?>
        <div class="alert alert-success"><?= $_SESSION['login_success'] ?></div>
        <?php unset($_SESSION['login_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['login_error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['login_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['login_error']); ?>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <input type="email" name="email" class="form-control" placeholder="Email Address" required>
        </div>
        <div class="mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
        </div>
        <button type="submit" name="login" class="btn btn-primary w-100">Login</button>
    </form>
    <p class="text-center mt-3" style="opacity: 0.9;">
        Don't have an account? <a href="register.php">Register</a>
    </p>
</div>

</body>
</html>