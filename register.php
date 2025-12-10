<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include_once "dbconnect.php"; 
date_default_timezone_set("Asia/Yangon");

$formData = $_SESSION['register_form_data'] ?? [];
$errors = $_SESSION['register_errors'] ?? [];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["register"])) {
    $username = trim($_POST["username"] ?? '');
    $email = strtolower(trim($_POST["email"] ?? ''));
    $password = $_POST["password"] ?? '';
    $confirm_password = $_POST["confirm_password"] ?? '';

    $usernameErr = $emailErr = $passwordErr = $confirm_passwordErr = $profilePicErr = "";

    // Username validation
    if (empty($username)) $usernameErr = "Username is required.";
    elseif (strlen($username) < 3) $usernameErr = "Username must be at least 3 characters.";

    // Email validation
    if (empty($email)) $emailErr = "Email is required.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $emailErr = "Invalid email format.";

    // Password validation
    if (empty($password)) $passwordErr = "Password is required.";
    elseif (
        strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)
    ) $passwordErr = "Password must be ≥8 chars with uppercase, lowercase, number, and symbol.";

    if ($password !== $confirm_password) $confirm_passwordErr = "Passwords do not match.";

    // Handle profile picture upload
    $profilePicPath = 'uploads/default.png'; // default
    if (!empty($_FILES['profile_picture']['name'])) {
        $allowedTypes = ['image/jpeg','image/png','image/gif'];
        $fileType = $_FILES['profile_picture']['type'];
        $fileSize = $_FILES['profile_picture']['size'];
        $tmpName = $_FILES['profile_picture']['tmp_name'];

        if (!in_array($fileType, $allowedTypes)) {
            $profilePicErr = "Only JPG, PNG, GIF allowed.";
        } elseif ($fileSize > 3*1024*1024) { // 3MB limit
            $profilePicErr = "File size must be <= 2MB.";
        } else {
            $ext = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $newFileName = 'uploads/profile_' . time() . '_' . rand(1000,9999) . '.' . $ext;
            if (!is_dir('uploads')) mkdir('uploads', 0777, true);
            if (move_uploaded_file($tmpName, $newFileName)) {
                $profilePicPath = $newFileName;
            } else {
                $profilePicErr = "Failed to upload image.";
            }
        }
    }

    if (!$usernameErr && !$emailErr && !$passwordErr && !$confirm_passwordErr && !$profilePicErr) {
        try {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->rowCount() > 0) {
                $_SESSION['register_error'] = "Username or email is already taken.";
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $insert = $pdo->prepare("INSERT INTO users (username, email, password_hash, profile_picture, status) VALUES (?, ?, ?, ?, 'offline')");
                if ($insert->execute([$username, $email, $hash, $profilePicPath])) {
                    $_SESSION['login_success'] = "Account created successfully! Please log in.";
                    header("Location: login.php");
                    exit;
                } else {
                    $_SESSION['register_error'] = "Registration failed. Please try again.";
                }
            }
        } catch (Exception $e) {
            $_SESSION['register_error'] = "System error. Please try again.";
        }
    } else {
        $_SESSION['register_form_data'] = [
            'username' => htmlspecialchars($username, ENT_QUOTES, 'UTF-8'),
            'email' => htmlspecialchars($email, ENT_QUOTES, 'UTF-8')
        ];
        $_SESSION['register_errors'] = [
            'usernameErr' => $usernameErr,
            'emailErr' => $emailErr,
            'passwordErr' => $passwordErr,
            'confirm_passwordErr' => $confirm_passwordErr,
            'profilePicErr' => $profilePicErr
        ];
    }

    header("Location: register.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | ChatConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>
<body class="register-page">
<div class="card p-4 mx-auto mt-5" style="max-width: 400px;">
    <h4>Create Account</h4>
    <p class="text-center mb-4" style="opacity: 0.85;">Fill the form to register</p>

    <?php if (!empty($_SESSION['register_error'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['register_error'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php unset($_SESSION['register_error']); ?>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <div class="mb-3">
            <input type="text" name="username" class="form-control" placeholder="Username (min 3 chars)"
                value="<?= $formData['username'] ?? '' ?>" required>
            <?php if (!empty($errors['usernameErr'])): ?>
                <div class="text-danger mt-1"><?= $errors['usernameErr'] ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <input type="email" name="email" class="form-control" placeholder="Email"
                value="<?= $formData['email'] ?? '' ?>" required>
            <?php if (!empty($errors['emailErr'])): ?>
                <div class="text-danger mt-1"><?= $errors['emailErr'] ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
            <?php if (!empty($errors['passwordErr'])): ?>
                <div class="text-danger mt-1"><?= $errors['passwordErr'] ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <input type="password" name="confirm_password" class="form-control" placeholder="Confirm Password" required>
            <?php if (!empty($errors['confirm_passwordErr'])): ?>
                <div class="text-danger mt-1"><?= $errors['confirm_passwordErr'] ?></div>
            <?php endif; ?>
        </div>

        <div class="mb-3">
            <label for="profile_picture" class="form-label">Profile Picture (optional)</label>
            <input type="file" name="profile_picture" id="profile_picture" class="form-control" accept="image/*">
            <?php if (!empty($errors['profilePicErr'])): ?>
                <div class="text-danger mt-1"><?= $errors['profilePicErr'] ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" name="register" class="btn btn-success w-100">Register</button>
    </form>

    <p class="text-center mt-3" style="opacity: 0.9;">
        Already have an account? <a href="login.php">Login</a>
    </p>
</div>
</body>
</html>