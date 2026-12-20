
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
    redirect(BASE_URL . '/recurring/create.php');
}

$userId = (int) $_SESSION['user_id'];

$type = $_POST['transaction_type'] ?? '';
$categoryId = $_POST['category_id'] ?? '';
$amount = $_POST['amount'] ?? '';
$currencyCode = strtoupper(trim($_POST['currency_code'] ?? ''));
$description = trim($_POST['description'] ?? '');
$frequency = $_POST['frequency'] ?? '';
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';

// Validate transaction type
if (!in_array($type, ['income', 'expense'], true)) {
    setFlashMessage('danger', 'Invalid transaction type.');
    redirect(BASE_URL . '/recurring/create.php');
}

// Validate amount
if (!is_numeric($amount) || !is_finite((float) $amount) || (float) $amount <= 0) {
    setFlashMessage('danger', 'Please enter a valid amount.');
    redirect(BASE_URL . '/recurring/create.php');
}

// Validate description
if (mb_strlen($description) > 255) {
    setFlashMessage('danger', 'Description cannot exceed 255 characters.');
    redirect(BASE_URL . '/recurring/create.php');
}

// Validate frequency
if (!in_array($frequency, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
    setFlashMessage('danger', 'Invalid recurring frequency.');
    redirect(BASE_URL . '/recurring/create.php');
}

// Validate dates
function validRecurringDate($date)
{
    if (!is_string($date) || $date === '') {
        return false;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if (!validRecurringDate($startDate)) {
    setFlashMessage('danger', 'Please enter a valid start date.');
    redirect(BASE_URL . '/recurring/create.php');
}

if ($endDate !== '' && !validRecurringDate($endDate)) {
    setFlashMessage('danger', 'Please enter a valid end date.');
    redirect(BASE_URL . '/recurring/create.php');
}

if ($endDate !== '' && $endDate < $startDate) {
    setFlashMessage('danger', 'End date cannot be before the start date.');
    redirect(BASE_URL . '/recurring/create.php');
}

// Validate currency
$stmt = $pdo->prepare("
    SELECT code
    FROM currencies
    WHERE code = ?
    LIMIT 1
");

$stmt->execute([$currencyCode]);

if (!$stmt->fetch()) {
    setFlashMessage('danger', 'Invalid currency.');
    redirect(BASE_URL . '/recurring/create.php');
}

// Validate category ownership and type
$categoryId = $categoryId === '' ? null : (int) $categoryId;

if ($categoryId !== null) {
    $stmt = $pdo->prepare("
        SELECT id
        FROM categories
        WHERE id = ?
          AND user_id = ?
          AND category_type = ?
        LIMIT 1
    ");

    $stmt->execute([$categoryId, $userId, $type]);

    if (!$stmt->fetch()) {
        setFlashMessage('danger', 'Please select a valid category for this transaction type.');
        redirect(BASE_URL . '/recurring/create.php');
    }
}

// Save recurring transaction
$stmt = $pdo->prepare("
    INSERT INTO recurring_transactions (
        user_id,
        category_id,
        transaction_type,
        amount,
        currency_code,
        description,
        frequency,
        start_date,
        next_due_date,
        end_date
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    $userId,
    $categoryId,
    $type,
    $amount,
    $currencyCode,
    $description !== '' ? $description : null,
    $frequency,
    $startDate,
    $startDate,
    $endDate !== '' ? $endDate : null
]);

setFlashMessage('success', 'Recurring transaction created successfully.');

redirect(BASE_URL . '/recurring/index.php');
