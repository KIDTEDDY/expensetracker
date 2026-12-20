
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

$type = $_POST['transaction_type'] ?? '';
$categoryId = filter_var(
    $_POST['category_id'] ?? null,
    FILTER_VALIDATE_INT
);
$amountInput = trim($_POST['amount'] ?? '');
$currency = $_POST['currency_code'] ?? '';
$description = trim($_POST['description'] ?? '');
$date = $_POST['transaction_date'] ?? '';

$errors = [];

if (!$transactionId || $transactionId < 1) {
    $errors[] = 'Invalid transaction.';
}

if (!in_array($type, ['income', 'expense'], true)) {
    $errors[] = 'Invalid transaction type.';
}

if (!$categoryId || $categoryId < 1) {
    $errors[] = 'Please select a valid category.';
}

if (
    !is_numeric($amountInput) ||
    !is_finite((float) $amountInput) ||
    (float) $amountInput <= 0 ||
    (float) $amountInput > 999999999999999
) {
    $errors[] = 'Please enter a valid amount.';
}

if (strlen($description) > 255) {
    $errors[] = 'Description cannot exceed 255 characters.';
}

$dateObject = DateTime::createFromFormat('!Y-m-d', $date);

if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
    $errors[] = 'Please enter a valid transaction date.';
}

if (!empty($errors)) {
    setFlashMessage('error', implode(' ', $errors));
    redirect(BASE_URL . '/transactions/index.php');
}

try {

    // Confirm that this transaction belongs to the logged-in user.
    $stmt = $pdo->prepare("
        SELECT id
        FROM transactions
        WHERE id = ? AND user_id = ?
        LIMIT 1
    ");

    $stmt->execute([$transactionId, $userId]);

    if (!$stmt->fetch()) {
        setFlashMessage('error', 'Transaction not found.');
        redirect(BASE_URL . '/transactions/index.php');
    }

    // Confirm that the category belongs to this user and matches its type.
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
        setFlashMessage('error', 'Invalid transaction category.');
        redirect(BASE_URL . '/transactions/index.php');
    }

    // Confirm that the currency exists.
    $stmt = $pdo->prepare("
        SELECT code
        FROM currencies
        WHERE code = ?
        LIMIT 1
    ");

    $stmt->execute([$currency]);

    if (!$stmt->fetch()) {
        setFlashMessage('error', 'Invalid currency.');
        redirect(BASE_URL . '/transactions/index.php');
    }

    $stmt = $pdo->prepare("
        UPDATE transactions
        SET
            category_id = ?,
            transaction_type = ?,
            amount = ?,
            currency_code = ?,
            description = ?,
            transaction_date = ?
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([
        $categoryId,
        $type,
        $amountInput,
        $currency,
        $description !== '' ? $description : null,
        $date,
        $transactionId,
        $userId
    ]);

    setFlashMessage('success', 'Transaction updated successfully.');

    redirect(BASE_URL . '/transactions/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlashMessage('error', 'Unable to update transaction.');

    redirect(BASE_URL . '/transactions/index.php');
}
