
<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/budgets/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('danger', 'Invalid security token. Please try again.');
    redirect(BASE_URL . '/budgets/create.php');
}

$userId = $_SESSION['user_id'];

$categoryId = ($_POST['category_id'] ?? '') === ''
    ? null
    : filter_var($_POST['category_id'], FILTER_VALIDATE_INT);

$amount = trim($_POST['amount'] ?? '');
$currencyCode = $_POST['currency_code'] ?? '';
$periodType = $_POST['period_type'] ?? '';
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';

$errors = [];

if ($categoryId !== null && (!$categoryId || $categoryId <= 0)) {
    $errors[] = 'Invalid category selected.';
}

if (!is_numeric($amount) || !is_finite((float) $amount) || (float) $amount <= 0) {
    $errors[] = 'Budget amount must be greater than zero.';
}

if (!in_array($periodType, ['weekly', 'monthly', 'yearly'], true)) {
    $errors[] = 'Invalid budget period.';
}

function validBudgetDate($date)
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if (!validBudgetDate($startDate) || !validBudgetDate($endDate)) {
    $errors[] = 'Please enter valid budget dates.';
} elseif ($endDate < $startDate) {
    $errors[] = 'End date cannot be earlier than start date.';
}

if (!preg_match('/^[A-Z]{3}$/', $currencyCode)) {
    $errors[] = 'Invalid currency selected.';
}

if (!empty($errors)) {
    setFlashMessage('danger', implode(' ', $errors));
    redirect(BASE_URL . '/budgets/create.php');
}

try {

    // Verify selected category belongs to this user and is an expense category.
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
            redirect(BASE_URL . '/budgets/create.php');
        }
    }

    // Verify currency exists.
    $stmt = $pdo->prepare("
        SELECT code
        FROM currencies
        WHERE code = ?
    ");

    $stmt->execute([$currencyCode]);

    if (!$stmt->fetch()) {
        setFlashMessage('danger', 'Invalid currency.');
        redirect(BASE_URL . '/budgets/create.php');
    }

    $stmt = $pdo->prepare("
        INSERT INTO budgets (
            user_id,
            category_id,
            amount,
            currency_code,
            period_type,
            start_date,
            end_date
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $userId,
        $categoryId,
        $amount,
        $currencyCode,
        $periodType,
        $startDate,
        $endDate
    ]);

    setFlashMessage('success', 'Budget created successfully!');

    redirect(BASE_URL . '/budgets/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlashMessage('danger', 'Unable to create budget. Please try again.');

    redirect(BASE_URL . '/budgets/create.php');
}
