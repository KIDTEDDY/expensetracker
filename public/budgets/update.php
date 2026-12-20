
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

$categoryInput = $_POST['category_id'] ?? '';

$categoryId = $categoryInput === ''
    ? null
    : filter_var($categoryInput, FILTER_VALIDATE_INT);

$amount = trim($_POST['amount'] ?? '');
$currencyCode = $_POST['currency_code'] ?? '';
$periodType = $_POST['period_type'] ?? '';
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';

if (!$budgetId || $budgetId <= 0) {
    setFlashMessage('danger', 'Invalid budget ID.');
    redirect(BASE_URL . '/budgets/index.php');
}

if ($categoryId !== null && (!$categoryId || $categoryId <= 0)) {
    setFlashMessage('danger', 'Invalid category.');
    redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
}

if (!is_numeric($amount) || !is_finite((float) $amount) || (float) $amount <= 0) {
    setFlashMessage('danger', 'Budget amount must be greater than zero.');
    redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
}

if (!in_array($periodType, ['weekly', 'monthly', 'yearly'], true)) {
    setFlashMessage('danger', 'Invalid budget period.');
    redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
}

function validUpdateBudgetDate($date)
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if (!validUpdateBudgetDate($startDate) || !validUpdateBudgetDate($endDate)) {
    setFlashMessage('danger', 'Invalid budget dates.');
    redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
}

if ($endDate < $startDate) {
    setFlashMessage('danger', 'End date cannot be earlier than start date.');
    redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
}

if (!preg_match('/^[A-Z]{3}$/', $currencyCode)) {
    setFlashMessage('danger', 'Invalid currency.');
    redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
}

try {

    // Confirm that this budget belongs to the logged-in user.
    $stmt = $pdo->prepare("
        SELECT id
        FROM budgets
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$budgetId, $userId]);

    if (!$stmt->fetch()) {
        setFlashMessage('danger', 'Budget not found.');
        redirect(BASE_URL . '/budgets/index.php');
    }

    // Validate expense category ownership.
    if ($categoryId !== null) {

        $stmt = $pdo->prepare("
            SELECT id
            FROM categories
            WHERE id = ?
              AND user_id = ?
              AND category_type = 'expense'
        ");

        $stmt->execute([$categoryId, $userId]);

        if (!$stmt->fetch()) {
            setFlashMessage('danger', 'Invalid expense category.');
            redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
        }
    }

    // Validate currency.
    $stmt = $pdo->prepare("
        SELECT code
        FROM currencies
        WHERE code = ?
    ");

    $stmt->execute([$currencyCode]);

    if (!$stmt->fetch()) {
        setFlashMessage('danger', 'Invalid currency.');
        redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
    }

    // Update budget.
    $stmt = $pdo->prepare("
        UPDATE budgets
        SET category_id = ?,
            amount = ?,
            currency_code = ?,
            period_type = ?,
            start_date = ?,
            end_date = ?
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([
        $categoryId,
        $amount,
        $currencyCode,
        $periodType,
        $startDate,
        $endDate,
        $budgetId,
        $userId
    ]);

    setFlashMessage('success', 'Budget updated successfully!');

    redirect(BASE_URL . '/budgets/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlashMessage('danger', 'Unable to update budget. Please try again.');

    redirect(BASE_URL . '/budgets/edit.php?id=' . $budgetId);
}
