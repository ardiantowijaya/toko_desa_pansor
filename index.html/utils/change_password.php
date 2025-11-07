<?php
require_once '../config.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate input
    if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
        header('Location: pengaturan.php?error=empty');
        exit;
    }

    if ($new_password !== $confirm_password) {
        header('Location: pengaturan.php?error=mismatch');
        exit;
    }

    if (strlen($new_password) < 6) {
        header('Location: pengaturan.php?error=short');
        exit;
    }

    // Verify old password
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($old_password, $user['password'])) {
        header('Location: pengaturan.php?error=wrong_old');
        exit;
    }

    // Update password
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$hashed_password, $_SESSION['user_id']]);

    header('Location: pengaturan.php?success=password');
    exit;
}

header('Location: pengaturan.php');
exit;
