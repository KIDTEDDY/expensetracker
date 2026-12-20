
<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/transactions/create.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('error', 'Invalid request. Please try again.');
    redirect(BASE_URL . '/transactions/create.php');
}

$userId = (int) $_SESSION['user_id'];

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

try {

    // Verify category belongs to this user and matches transaction type.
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
        $errors[] = 'Selected category is invalid.';
    }

    // Verify currency exists.
    $stmt = $pdo->prepare("
        SELECT code
        FROM currencies
        WHERE code = ?
        LIMIT 1
    ");

    $stmt->execute([$currency]);

    if (!$stmt->fetch()) {
        $errors[] = 'Please select a valid currency.';
    }

    if (!empty($errors)) {
        setFlashMessage('error', implode(' ', $errors));
        redirect(BASE_URL . '/transactions/create.php');
    }

    $stmt = $pdo->prepare("
        INSERT INTO transactions
        (
            user_id,
            category_id,
            transaction_type,
            amount,
            currency_code,
            description,
            transaction_date
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $userId,
        $categoryId,
        $type,
        $amountInput,
        $currency,
        $description !== '' ? $description : null,
        $date
    ]);

    setFlashMessage('success', 'Transaction saved successfully.');

    redirect(BASE_URL . '/transactions/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlashMessage('error', 'Unable to save transaction. Please try again.');

    redirect(BASE_URL . '/transactions/create.php');
}
