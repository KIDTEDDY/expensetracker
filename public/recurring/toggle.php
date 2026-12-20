
<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/recurring/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request. Please try again.');
    redirect(BASE_URL . '/recurring/index.php');
}

$userId = (int) $_SESSION['user_id'];
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    setFlashMessage('danger', 'Invalid recurring transaction.');
    redirect(BASE_URL . '/recurring/index.php');
}

// Toggle active status for this user's schedule only.
$stmt = $pdo->prepare("
    UPDATE recurring_transactions
    SET is_active = CASE
        WHEN is_active = 1 THEN 0
        ELSE 1
    END
    WHERE id = ?
      AND user_id = ?
");

$stmt->execute([$id, $userId]);

if ($stmt->rowCount() > 0) {
    setFlashMessage('success', 'Recurring transaction status updated.');
} else {
    setFlashMessage('danger', 'Recurring transaction not found.');
}

redirect(BASE_URL . '/recurring/index.php');
