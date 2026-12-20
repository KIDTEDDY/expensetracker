
<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/recurring/index.php');
}

// Verify CSRF token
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

// Delete only the current user's recurring transaction
$stmt = $pdo->prepare("
    DELETE FROM recurring_transactions
    WHERE id = ?
      AND user_id = ?
");

$stmt->execute([$id, $userId]);

if ($stmt->rowCount() > 0) {
    setFlashMessage('success', 'Recurring transaction deleted successfully.');
} else {
    setFlashMessage('danger', 'Recurring transaction not found.');
}

redirect(BASE_URL . '/recurring/index.php');
