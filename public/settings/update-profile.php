
<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/settings/profile.php');
}

// Verify CSRF token
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request. Please try again.');
    redirect(BASE_URL . '/settings/profile.php');
}

$userId = (int) $_SESSION['user_id'];

$fullName = trim($_POST['full_name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$preferredCurrency = strtoupper(trim($_POST['preferred_currency'] ?? ''));

// Validate full name
if ($fullName === '' || mb_strlen($fullName) > 150) {
    setFlashMessage('danger', 'Please enter a valid full name.');
    redirect(BASE_URL . '/settings/profile.php');
}

// Validate email
if (
    $email === '' ||
    strlen($email) > 190 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    setFlashMessage('danger', 'Please enter a valid email address.');
    redirect(BASE_URL . '/settings/profile.php');
}

// Validate preferred currency
$stmt = $pdo->prepare("
    SELECT code
    FROM currencies
    WHERE code = ?
    LIMIT 1
");

$stmt->execute([$preferredCurrency]);

if (!$stmt->fetch()) {
    setFlashMessage('danger', 'Invalid preferred currency.');
    redirect(BASE_URL . '/settings/profile.php');
}

// Check whether another user already uses this email
$stmt = $pdo->prepare("
    SELECT id
    FROM users
    WHERE email = ?
      AND id != ?
    LIMIT 1
");

$stmt->execute([$email, $userId]);

if ($stmt->fetch()) {
    setFlashMessage('danger', 'This email address is already registered.');
    redirect(BASE_URL . '/settings/profile.php');
}

// Update profile
$stmt = $pdo->prepare("
    UPDATE users
    SET full_name = ?,
        email = ?,
        preferred_currency = ?
    WHERE id = ?
");

$stmt->execute([
    $fullName,
    $email,
    $preferredCurrency,
    $userId
]);

// Update session information
$_SESSION['user_name'] = $fullName;
$_SESSION['user_currency'] = $preferredCurrency;

setFlashMessage('success', 'Your profile has been updated successfully.');

redirect(BASE_URL . '/settings/profile.php');
