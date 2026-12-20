
<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/transactions/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('error', 'Invalid request. Please try again.');
    redirect(BASE_URL . '/transactions/index.php');
}

$userId = (int) $_SESSION['user_id'];
$transactionId = filter_var(
    $_POST['transaction_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$transactionId || $transactionId < 1) {
    setFlashMessage('error', 'Invalid transaction.');
    redirect(BASE_URL . '/transactions/index.php');
}

try {
    $stmt = $pdo->prepare("
        DELETE FROM transactions
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$transactionId, $userId]);

    if ($stmt->rowCount() > 0) {
        setFlashMessage('success', 'Transaction deleted successfully.');
    } else {
        setFlashMessage('error', 'Transaction not found.');
    }

} catch (PDOException $e) {
    error_log($e->getMessage());
    setFlashMessage('error', 'Unable to delete transaction.');
}

redirect(BASE_URL . '/transactions/index.php');
