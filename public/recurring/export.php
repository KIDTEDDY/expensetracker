
<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

// Get filters
$search = trim($_GET['search'] ?? '');
$type = $_GET['type'] ?? '';
$frequency = $_GET['frequency'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

// Validate filters
if (!in_array($type, ['income', 'expense'], true)) {
    $type = '';
}

if (!in_array($frequency, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
    $frequency = '';
}

// Validate dates
if (
    $startDate !== '' &&
    (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) ||
     !checkdate((int) substr($startDate, 5, 2), (int) substr($startDate, 8, 2), (int) substr($startDate, 0, 4)))
) {
    $startDate = '';
}

if (
    $endDate !== '' &&
    (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) ||
     !checkdate((int) substr($endDate, 5, 2), (int) substr($endDate, 8, 2), (int) substr($endDate, 0, 4)))
) {
    $endDate = '';
}

if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $endDate = '';
}

// Build query
$where = [
    't.user_id = ?',
    'r.user_id = t.user_id',
    't.recurring_transaction_id IS NOT NULL'
];

$params = [$userId];

if ($search !== '') {
    $where[] = 't.description LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($type !== '') {
    $where[] = 't.transaction_type = ?';
    $params[] = $type;
}

if ($frequency !== '') {
    $where[] = 'r.frequency = ?';
    $params[] = $frequency;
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

// Fetch all matching records
$stmt = $pdo->prepare("
    SELECT
        t.transaction_date,
        t.description,
        c.name AS category_name,
        t.transaction_type,
        t.amount,
        t.currency_code,
        r.frequency
    FROM transactions t
    INNER JOIN recurring_transactions r
        ON t.recurring_transaction_id = r.id
    LEFT JOIN categories c
        ON t.category_id = c.id
        AND c.user_id = t.user_id
    WHERE $whereSql
    ORDER BY t.transaction_date DESC, t.id DESC
");

$stmt->execute($params);

$records = $stmt->fetchAll();

// CSV formula injection protection
function csvSafe($value)
{
    $value = (string) $value;

    if (preg_match('/^[\s]*[=+\-@]/', $value)) {
        return "'" . $value;
    }

    return $value;
}

// Download CSV
$filename = 'recurring_history_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fwrite($output, "\xEF\xBB\xBF");

// CSV headings
fputcsv($output, [
    'Transaction Date',
    'Description',
    'Category',
    'Type',
    'Amount',
    'Currency',
    'Frequency'
]);

foreach ($records as $record) {

    fputcsv($output, [
        csvSafe($record['transaction_date']),
        csvSafe($record['description'] ?? ''),
        csvSafe($record['category_name'] ?? 'Uncategorized'),
        csvSafe($record['transaction_type']),
        $record['amount'],
        csvSafe($record['currency_code']),
        csvSafe($record['frequency'])
    ]);

}

fclose($output);
exit;
