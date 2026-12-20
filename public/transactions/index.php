<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

// Read filter values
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
function validTransactionDate($date)
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if ($startDate !== '' && !validTransactionDate($startDate)) {
    $startDate = '';
}

if ($endDate !== '' && !validTransactionDate($endDate)) {
    $endDate = '';
}

if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    $startDate = '';
    $endDate = '';
}

// Load user's categories and available currencies
$stmt = $pdo->prepare("
    SELECT id, name
    FROM categories
    WHERE user_id = ?
    ORDER BY name
");
$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

$currencies = $pdo->query("
    SELECT code, name
    FROM currencies
    ORDER BY code
")->fetchAll();

// Validate category filter
$validCategoryIds = array_map(
    'strval',
    array_column($categories, 'id')
);

if ($categoryId !== '' && !in_array((string) $categoryId, $validCategoryIds, true)) {
    $categoryId = '';
}

// Validate currency filter
$validCurrencyCodes = array_column($currencies, 'code');

if ($currencyCode !== '' && !in_array($currencyCode, $validCurrencyCodes, true)) {
    $currencyCode = '';
}

// Build dynamic SQL filters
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

// Count matching transactions
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM transactions t
    WHERE $whereSql
");

$stmt->execute($params);
$totalTransactions = (int) $stmt->fetchColumn();

// Pagination
$perPage = 10;
$totalPages = max(1, (int) ceil($totalTransactions / $perPage));

$page = max(1, (int) ($_GET['page'] ?? 1));
$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Fetch filtered transactions
$stmt = $pdo->prepare("
    SELECT
        t.id,
        t.transaction_type,
        t.amount,
        t.currency_code,
        t.description,
        t.transaction_date,
        c.name AS category_name,
        c.color AS category_color
    FROM transactions t
    LEFT JOIN categories c
        ON t.category_id = c.id
       AND c.user_id = t.user_id
    WHERE $whereSql
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT $perPage OFFSET $offset
");

$stmt->execute($params);
$transactions = $stmt->fetchAll();

$flash = getFlashMessage();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Transactions | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
	<link rel="stylesheet"
      href="<?= BASE_URL ?>/assets/css/dashboard.css?v=2">
<style>
/* =====================================
   LUXURY TRANSACTIONS PAGE
===================================== */

body {
    background: #101114;
    color: #f5f2eb;
    font-family: "Inter", "Segoe UI", Arial, sans-serif;
    padding: 35px;
    min-height: 100vh;
}

.container-box {
    max-width: 1350px;
    margin: auto;
}

.back-link {
    display: inline-block;
    color: #d6b36a;
    text-decoration: none;
    margin-bottom: 25px;
    font-size: 14px;
    transition: 0.3s;
}

.back-link:hover {
    color: #f0d99d;
    transform: translateX(-3px);
}

.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
    flex-wrap: wrap;
    padding-bottom: 22px;
    border-bottom: 1px solid rgba(214,179,106,0.16);
}

.page-header h2 {
    color: #f5f2eb;
    font-size: 28px;
    font-weight: 750;
    margin-bottom: 8px;
}

.page-header p {
    color: #aaa9a3;
    margin-top: 8px;
}

.btn-add {
    background: linear-gradient(135deg, #f0d99d, #a98743);
    color: #171717;
    padding: 12px 21px;
    border-radius: 10px;
    text-decoration: none;
    font-weight: 700;
    transition: 0.3s;
    display: inline-block;
}

.btn-add:hover {
    background: #f0d99d;
    color: #171717;
    transform: translateY(-3px);
    box-shadow: 0 7px 20px rgba(214,179,106,0.2);
}

/* FILTER PANEL */

.report-form {
    background: #1c1e22;
    border: 1px solid rgba(214,179,106,0.16);
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 12px 35px rgba(0,0,0,0.2);
}

.form-label {
    color: #d6b36a !important;
    font-size: 13px;
    font-weight: 600;
}

.form-control,
.form-select {
    background-color: #15171a !important;
    color: #f5f2eb !important;
    border: 1px solid rgba(214,179,106,0.2) !important;
    border-radius: 9px !important;
    padding: 11px 13px !important;
}

.form-control:focus,
.form-select:focus {
    border-color: #d6b36a !important;
    box-shadow: 0 0 0 3px rgba(214,179,106,0.12) !important;
}

.form-control::placeholder {
    color: #777873 !important;
}

.form-select option {
    background: #1c1e22;
    color: #f5f2eb;
}

/* FILTER BUTTONS */

.btn-info {
    background: linear-gradient(135deg, #f0d99d, #a98743) !important;
    color: #171717 !important;
    border: none !important;
    font-weight: 700 !important;
}

.btn-info:hover {
    background: #f0d99d !important;
    transform: translateY(-2px);
}

.btn-outline-light {
    border-color: rgba(214,179,106,0.4) !important;
    color: #d6b36a !important;
}

.btn-outline-light:hover {
    background: #d6b36a !important;
    color: #171717 !important;
}

.btn-outline-danger {
    border-color: #a94d4d !important;
    color: #e58b8b !important;
}

.btn-outline-danger:hover {
    background: #a94d4d !important;
    color: white !important;
}

.btn-success {
    background: #243b30 !important;
    border: 1px solid #47785c !important;
    color: #a8e0b9 !important;
}

.btn-success:hover {
    background: #31543e !important;
}

/* RESULT INFORMATION */

.text-secondary {
    color: #aaa9a3 !important;
}

/* TRANSACTION TABLE */

.table-card {
    background: #1c1e22;
    border: 1px solid rgba(214,179,106,0.16);
    border-radius: 16px;
    padding: 22px;
    overflow-x: auto;
    box-shadow: 0 12px 35px rgba(0,0,0,0.2);
}

table {
    width: 100%;
    min-width: 760px;
    border-collapse: collapse;
}

th,
td {
    padding: 17px 15px;
    border-bottom: 1px solid rgba(255,255,255,0.07);
    text-align: left;
}

th {
    color: #d6b36a;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    white-space: nowrap;
}

td {
    color: #d8d6cf;
    font-size: 14px;
}

tbody tr {
    transition: 0.25s;
}

tbody tr:hover {
    background: rgba(214,179,106,0.045);
}

tbody tr:last-child td {
    border-bottom: none;
}

/* INCOME AND EXPENSE */

.income {
    color: #70d6a0 !important;
    font-weight: 700;
}

.expense {
    color: #ed9292 !important;
    font-weight: 700;
}

/* CATEGORY BADGES */

.category-badge {
    display: inline-block;
    background: rgba(214,179,106,0.1);
    border: 1px solid rgba(214,179,106,0.2);
    color: #e5ca8d;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

/* EMPTY STATE */

.empty-state {
    text-align: center;
    padding: 65px 15px;
    color: #aaa9a3;
}

.empty-state h4 {
    color: #f0d99d;
    margin-bottom: 12px;
}

/* ALERTS */

.alert {
    margin-bottom: 22px;
    border-radius: 10px;
}

/* PAGINATION */

.pagination {
    gap: 6px;
    flex-wrap: wrap;
}

.pagination .page-link {
    background: #15171a;
    border: 1px solid rgba(214,179,106,0.2);
    color: #d6b36a;
    border-radius: 8px;
    padding: 9px 14px;
}

.pagination .page-link:hover {
    background: rgba(214,179,106,0.15);
    color: #f0d99d;
}

.pagination .active .page-link {
    background: linear-gradient(135deg, #f0d99d, #a98743);
    border-color: #d6b36a;
    color: #171717;
}

.pagination .disabled .page-link {
    background: #1c1e22;
    color: #777873;
}

/* RESPONSIVE */

@media (max-width: 768px) {
    body {
        padding: 20px 14px;
    }

    .page-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .page-header h2 {
        font-size: 23px;
    }

    .report-form,
    .table-card {
        padding: 17px;
    }

    .btn-add {
        width: 100%;
        text-align: center;
    }
}

@media (max-width: 480px) {
    body {
        padding: 15px 10px;
    }

    .report-form {
        padding: 13px;
    }

    .table-card {
        padding: 12px;
    }
}
</style>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="container-box">

    <a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php">
        ← Back to Dashboard
    </a>

    <div class="page-header">

        <div>
            <h2>Transactions</h2>
            
<div class="report-form mb-4">

    <form method="GET" class="row g-3">

        <div class="col-md-4">
            <label class="form-label">Search Description</label>
            <input type="text"
                   name="search"
                   class="form-control"
                   placeholder="Search transactions..."
                   value="<?= e($search) ?>">
        </div>

        <div class="col-md-2">
            <label class="form-label">Type</label>
            <select name="type" class="form-select">
                <option value="">All Types</option>
                <option value="income" <?= $type === 'income' ? 'selected' : '' ?>>Income</option>
                <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>Expense</option>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Category</label>
            <select name="category" class="form-select">
                <option value="">All Categories</option>

                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['id']) ?>"
                        <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Currency</label>
            <select name="currency" class="form-select">
                <option value="">All Currencies</option>

                <?php foreach ($currencies as $currency): ?>
                    <option value="<?= e($currency['code']) ?>"
                        <?= $currencyCode === $currency['code'] ? 'selected' : '' ?>>
                        <?= e($currency['code']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label">Start Date</label>
            <input type="date"
                   name="start_date"
                   class="form-control"
                   value="<?= e($startDate) ?>">
        </div>

        <div class="col-md-3">
            <label class="form-label">End Date</label>
            <input type="date"
                   name="end_date"
                   class="form-control"
                   value="<?= e($endDate) ?>">
        </div>

        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-info w-100">
                <i class="bi bi-search"></i> Filter
            </button>
        </div>

        <div class="col-md-3 d-flex align-items-end">
            <a href="<?= BASE_URL ?>/transactions/index.php"
               class="btn btn-outline-light w-100">
                Clear Filters
            </a>
        </div>

    </form>

</div>

<p class="text-secondary mb-3">
    Showing <?= count($transactions) ?> of <?= $totalTransactions ?> transactions.
</p>

            <p>Manage your income and expenses.</p>
        </div>

        <a href="<?= BASE_URL ?>/transactions/create.php" class="btn-add">
            + Add Transaction
        </a>

    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="table-card">

        <?php if (empty($transactions)): ?>

            <div class="empty-state">
                <h4>No transactions yet</h4>
                <p>Start by recording your first income or expense.</p>
            </div>

        <?php else: ?>

            <table>

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Amount</th>
			<th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($transactions as $transaction): ?>

                        <tr>

                            <td>
                                <?= e($transaction['transaction_date']) ?>
                            </td>

                            <td>
                                <?= e($transaction['description'] ?: 'No description') ?>
                            </td>

                            <td>
                                <span class="category-badge">
                                    <?= e($transaction['category_name'] ?? 'Uncategorized') ?>
                                </span>
                            </td>

                            <td class="<?= e($transaction['transaction_type']) ?>">
                                <?= e(ucfirst($transaction['transaction_type'])) ?>
                            </td>
			   <td class="<?= e($transaction['transaction_type']) ?>">
    <?= e($transaction['currency_code']) ?>
    <?= number_format((float) $transaction['amount'], 2) ?>
</td>

<td>
    <div class="d-flex gap-2">

        <a href="<?= BASE_URL ?>/transactions/edit.php?id=<?= (int) $transaction['id'] ?>"
           class="btn btn-sm btn-outline-light">
            Edit
        </a>

        <form action="<?= BASE_URL ?>/transactions/delete.php"
              method="POST"
              onsubmit="return confirm('Are you sure you want to delete this transaction?');">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(generateCsrfToken()) ?>">

            <input type="hidden"
                   name="transaction_id"
                   value="<?= (int) $transaction['id'] ?>">

            <button type="submit" class="btn btn-sm btn-outline-danger">
                Delete
            </button>

        </form>
	<div class="mt-3">

    <a href="<?= BASE_URL ?>/transactions/export.php?<?= e(http_build_query($_GET)) ?>"
       class="btn btn-success">

        <i class="bi bi-file-earmark-spreadsheet"></i>
        Export CSV

    </a>

</div>
    </div>
</td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>
        <?php if ($totalPages > 1): ?>

    <nav class="mt-4" aria-label="Transaction pagination">

        <ul class="pagination justify-content-center">

            <!-- Previous -->
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                <a class="page-link"
                   href="?<?= e(http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)]))) ?>">
                    Previous
                </a>

            </li>

            <!-- Page Numbers -->
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                    <a class="page-link"
                       href="?<?= e(http_build_query(array_merge($_GET, ['page' => $i]))) ?>">
                        <?= $i ?>
                    </a>

                </li>

            <?php endfor; ?>

            <!-- Next -->
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                <a class="page-link"
                   href="?<?= e(http_build_query(array_merge($_GET, ['page' => min($totalPages, $page + 1)]))) ?>">
                    Next
                </a>

            </li>

        </ul>

    </nav>

<?php endif; ?>

    </div>

</div>

</body>
</html>
