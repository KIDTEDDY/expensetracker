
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

$type = $_POST['transaction_type'] ?? '';
$categoryId = $_POST['category_id'] ?? '';
$amount = $_POST['amount'] ?? '';
$currencyCode = strtoupper(trim($_POST['currency_code'] ?? ''));
$description = trim($_POST['description'] ?? '');
$frequency = $_POST['frequency'] ?? '';
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';
$isActive = $_POST['is_active'] ?? '';

// Check ownership
$stmt = $pdo->prepare("
    SELECT id
    FROM recurring_transactions
    WHERE id = ? AND user_id = ?
    LIMIT 1
");

$stmt->execute([$id, $userId]);

if (!$stmt->fetch()) {
    setFlashMessage('danger', 'Recurring transaction not found.');
    redirect(BASE_URL . '/recurring/index.php');
}

// Validate transaction type
if (!in_array($type, ['income', 'expense'], true)) {
    setFlashMessage('danger', 'Invalid transaction type.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

// Validate amount
if (!is_numeric($amount) || !is_finite((float) $amount) || (float) $amount <= 0) {
    setFlashMessage('danger', 'Please enter a valid amount.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

// Validate description
if (mb_strlen($description) > 255) {
    setFlashMessage('danger', 'Description cannot exceed 255 characters.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

// Validate frequency
if (!in_array($frequency, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
    setFlashMessage('danger', 'Invalid recurring frequency.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

// Validate status
if (!in_array((string) $isActive, ['0', '1'], true)) {
    setFlashMessage('danger', 'Invalid recurring transaction status.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

// Validate dates
function validRecurringUpdateDate($date)
{
    if (!is_string($date) || $date === '') {
        return false;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if (!validRecurringUpdateDate($startDate)) {
    setFlashMessage('danger', 'Please enter a valid start date.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

if ($endDate !== '' && !validRecurringUpdateDate($endDate)) {
    setFlashMessage('danger', 'Please enter a valid end date.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

if ($endDate !== '' && $endDate < $startDate) {
    setFlashMessage('danger', 'End date cannot be before the start date.');
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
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
    redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
}

// Validate category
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
        setFlashMessage('danger', 'Please select a valid category.');
        redirect(BASE_URL . '/recurring/edit.php?id=' . $id);
    }
}

// Calculate the next due date from the updated start date.
// Do not schedule a new occurrence before today.
$today = date('Y-m-d');
$nextDueDate = $startDate > $today ? $startDate : $today;

// Update recurring transaction
$stmt = $pdo->prepare("
    UPDATE recurring_transactions
    SET
        category_id = ?,
        transaction_type = ?,
        amount = ?,
        currency_code = ?,
        description = ?,
        frequency = ?,
        start_date = ?,
        next_due_date = ?,
        end_date = ?,
        is_active = ?
    WHERE id = ? AND user_id = ?
");

$stmt->execute([
    $categoryId,
    $type,
    $amount,
    $currencyCode,
    $description !== '' ? $description : null,
    $frequency,
    $startDate,
    $nextDueDate,
    $endDate !== '' ? $endDate : null,
    (int) $isActive,
    $id,
    $userId
]);

setFlashMessage('success', 'Recurring transaction updated successfully.');

redirect(BASE_URL . '/recurring/index.php');

