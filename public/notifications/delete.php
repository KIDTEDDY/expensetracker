
<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/notifications.php');
}

$userId = (int) $_SESSION['user_id'];

$token = $_POST['csrf_token'] ?? '';

if (!verifyCsrfToken($token)) {
    setFlashMessage('danger', 'Invalid security token. Please try again.');
    redirect(BASE_URL . '/notifications.php');
}

$notificationId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$notificationId || $notificationId < 1) {
    setFlashMessage('danger', 'Invalid notification.');
    redirect(BASE_URL . '/notifications.php');
}

$stmt = $pdo->prepare("
    DELETE FROM notifications
    WHERE id = ?
      AND user_id = ?
");

$stmt->execute([$notificationId, $userId]);

if ($stmt->rowCount() > 0) {
    setFlashMessage('success', 'Notification deleted successfully.');
} else {
    setFlashMessage('info', 'Notification not found.');
}

redirect(BASE_URL . '/notifications.php');
