
<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/budgets/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('danger', 'Invalid security token.');
    redirect(BASE_URL . '/budgets/index.php');
}

$userId = $_SESSION['user_id'];

$budgetId = filter_input(INPUT_POST, 'budget_id', FILTER_VALIDATE_INT);

if (!$budgetId || $budgetId <= 0) {
    setFlashMessage('danger', 'Invalid budget ID.');
    redirect(BASE_URL . '/budgets/index.php');
}

try {

    $stmt = $pdo->prepare("
        DELETE FROM budgets
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$budgetId, $userId]);

    if ($stmt->rowCount() > 0) {
        setFlashMessage('success', 'Budget deleted successfully!');
    } else {
        setFlashMessage('warning', 'Budget not found.');
    }

    redirect(BASE_URL . '/budgets/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlashMessage('danger', 'Unable to delete this budget.');

    redirect(BASE_URL . '/budgets/index.php');
}
