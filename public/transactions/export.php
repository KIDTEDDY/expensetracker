
<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

// Read filters
$search = trim($_GET['search'] ?? '');
$type = $_GET['type'] ?? '';
$categoryId = $_GET['category'] ?? '';
$currencyCode = $_GET['currency'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

// Validate transaction type
if (!in_array($type, ['', 'income', 'expense'], true)) {
    $type = '';
}

// Validate dates
function validExportDate($date)
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if ($startDate !== '' && !validExportDate($startDate)) {
    $startDate = '';
}

if ($endDate !== '' && !validExportDate($endDate)) {
    $endDate = '';
}

if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $startDate = '';
    $endDate = '';
}

// Validate category ownership
if ($categoryId !== '') {
    $stmt = $pdo->prepare("
        SELECT id FROM categories
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([(int) $categoryId, $userId]);

    if (!$stmt->fetch()) {
        $categoryId = '';
    }
}

// Validate currency
if ($currencyCode !== '') {
    $stmt = $pdo->prepare("
        SELECT code FROM currencies WHERE code = ?
    ");
    $stmt->execute([$currencyCode]);

    if (!$stmt->fetch()) {
        $currencyCode = '';
    }
}

// Build filters
$where = ['t.user_id = ?'];
$params = [$userId];

if ($search !== '') {
    $where[] = 't.description LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($type !== '') {
    $where[] = 't.transaction_type = ?';
    $params[] = $type;
}

if ($categoryId !== '') {
    $where[] = 't.category_id = ?';
    $params[] = (int) $categoryId;
}

if ($currencyCode !== '') {
    $where[] = 't.currency_code = ?';
    $params[] = $currencyCode;
}

if ($startDate !== '') {
    $where[] = 't.transaction_date >= ?';
    $params[] = $startDate;
}

if ($endDate !== '') {
    $where[] = 't.transaction_date <= ?';
    $params[] = $endDate;
}

$whereSql = implode(' AND ', $where);

// Retrieve all matching transactions
$stmt = $pdo->prepare("
    SELECT
        t.id,
        t.transaction_type,
        t.amount,
        t.currency_code,
        t.description,
        t.transaction_date,
        c.name AS category_name
    FROM transactions t
    LEFT JOIN categories c
        ON t.category_id = c.id
       AND c.user_id = t.user_id
    WHERE $whereSql
    ORDER BY t.transaction_date DESC, t.id DESC
");

$stmt->execute($params);

// CSV output
$filename = 'transactions_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'ID',
    'Type',
    'Description',
    'Category',
    'Amount',
    'Currency',
    'Transaction Date'
]);

// Protect text cells against spreadsheet formula injection
function safeCsvText($value)
{
    $value = (string) $value;

    if (preg_match('/^[\s]*[=+\-@]/', $value)) {
        return "'" . $value;
    }

    return $value;
}

while ($transaction = $stmt->fetch()) {

    fputcsv($output, [
        $transaction['id'],
        $transaction['transaction_type'],
        safeCsvText($transaction['description'] ?? ''),
        safeCsvText($transaction['category_name'] ?? 'Uncategorized'),
        $transaction['amount'],
        $transaction['currency_code'],
        $transaction['transaction_date']
    ]);
}

fclose($output);
exit;
