
<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/settings/change-password.php');
}

// Verify CSRF token
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request. Please try again.');
    redirect(BASE_URL . '/settings/change-password.php');
}

$userId = (int) $_SESSION['user_id'];

$currentPassword = $_POST['current_password'] ?? '';
$newPassword = $_POST['new_password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

// Validate password lengths
if (
    strlen($currentPassword) > 4096 ||
    strlen($newPassword) < 8 ||
    strlen($newPassword) > 4096 ||
    strlen($confirmPassword) > 4096
) {
    setFlashMessage('danger', 'New password must contain at least 8 characters.');
    redirect(BASE_URL . '/settings/change-password.php');
}

// Confirm new password
if ($newPassword !== $confirmPassword) {
    setFlashMessage('danger', 'New passwords do not match.');
    redirect(BASE_URL . '/settings/change-password.php');
}

// Get current password hash
$stmt = $pdo->prepare("
    SELECT password_hash
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
    setFlashMessage('danger', 'Your current password is incorrect.');
    redirect(BASE_URL . '/settings/change-password.php');
}

// Prevent reusing the current password
if (password_verify($newPassword, $user['password_hash'])) {
    setFlashMessage('danger', 'Choose a different password.');
    redirect(BASE_URL . '/settings/change-password.php');
}

// Hash new password
$newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

// Update password
$stmt = $pdo->prepare("
    UPDATE users
    SET password_hash = ?
    WHERE id = ?
");

$stmt->execute([$newPasswordHash, $userId]);

setFlashMessage('success', 'Your password has been changed successfully.');

redirect(BASE_URL . '/settings/change-password.php');
