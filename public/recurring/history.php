<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

// Pagination settings
$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

// Filter values
$search = trim($_GET['search'] ?? '');
$type = $_GET['type'] ?? '';
$frequency = $_GET['frequency'] ?? '';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

// Validate filter options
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

// Build filters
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

// Count matching records
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM transactions t
    INNER JOIN recurring_transactions r
        ON t.recurring_transaction_id = r.id
    WHERE $whereSql
");

$countStmt->execute($params);

$totalRecords = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;

// Fetch history
$stmt = $pdo->prepare("
    SELECT
        t.id,
        t.transaction_type,
        t.amount,
        t.currency_code,
        t.description,
        t.transaction_date,
        c.name AS category_name,
        r.frequency
    FROM transactions t
    INNER JOIN recurring_transactions r
        ON t.recurring_transaction_id = r.id
    LEFT JOIN categories c
        ON t.category_id = c.id
        AND c.user_id = t.user_id
    WHERE $whereSql
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT $perPage OFFSET $offset
");

$stmt->execute($params);

$history = $stmt->fetchAll();

// Preserve filters in pagination links
$paginationParams = $_GET;
unset($paginationParams['page']);

$paginationQuery = http_build_query($paginationParams);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Recurring History | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
      rel="stylesheet">
   
<style>

/* =========================================
   LUXURY RECURRING HISTORY DESIGN
========================================= */

body {
    background:
        radial-gradient(ellipse at top left, rgba(214, 179, 106, 0.08), transparent 35%),
        #101114;
    color: #f5f2eb;
    font-family: 'Inter', 'Segoe UI', sans-serif;
    min-height: 100vh;
}

.container {
    max-width: 1450px;
    margin-top: 40px;
    margin-bottom: 40px;
}

/* PAGE HEADER */

h2 {
    color: #f5f2eb;
    font-size: 29px;
    font-weight: 750;
    letter-spacing: -0.7px;
}

.text-secondary {
    color: #aaa69d !important;
}

/* FILTER AND HISTORY CARDS */

.history-card,
.filter-card {
    background: linear-gradient(145deg, #202126, #191a1e);
    border: 1px solid rgba(214, 179, 106, 0.18);
    border-radius: 17px;
    padding: 27px;
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.25);
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

.history-card:hover,
.filter-card:hover {
    border-color: rgba(214, 179, 106, 0.4);
}

.filter-card {
    margin-bottom: 25px;
}

.history-card h4,
.history-card h5,
.filter-card h4,
.filter-card h5 {
    color: #f5f2eb;
    font-weight: 700;
}

/* FORM INPUTS */

.form-label {
    color: #e8dfcb;
    font-weight: 650;
    margin-bottom: 9px;
    font-size: 13px;
}

.form-control,
.form-select {
    background: #151619;
    color: #f5f2eb;
    border: 1px solid #41434a;
    border-radius: 9px;
    padding: 12px;
}

.form-control:focus,
.form-select:focus {
    background: #151619;
    color: #f5f2eb;
    border-color: #d6b36a;
    box-shadow: 0 0 0 0.2rem rgba(214, 179, 106, 0.12);
}

.form-control::placeholder {
    color: #77736a;
}

.form-select option {
    background: #1c1e22;
    color: #f5f2eb;
}

/* TABLE */

.table {
    color: #f5f2eb;
    margin-bottom: 0;
    border-color: #34363b;

    --bs-table-color: #f5f2eb;
    --bs-table-bg: transparent;
    --bs-table-border-color: #34363b;
    --bs-table-hover-color: #ffffff;
    --bs-table-hover-bg: rgba(214, 179, 106, 0.05);
}

.table thead th {
    color: #d6b36a;
    background: #25272c;
    white-space: nowrap;
    font-size: 12px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    border-color: #41434a;
    padding: 17px 15px;
}

.table tbody td {
    background: #1c1e22;
    color: #e8e4dc;
    vertical-align: middle;
    border-color: #34363b;
    padding: 17px 15px;
    font-size: 14px;
}

.table tbody tr:hover td {
    background: #25272c;
}

.table tbody td:nth-child(5) {
    color: #f0d99d;
    font-weight: 700;
    white-space: nowrap;
}

/* TRANSACTION BADGES */

.table .badge {
    padding: 7px 12px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.4px;
}

.table .bg-success {
    background: rgba(63, 160, 112, 0.15) !important;
    color: #70d6a0 !important;
    border: 1px solid rgba(112, 214, 160, 0.25);
}

.table .bg-danger {
    background: rgba(220, 104, 104, 0.13) !important;
    color: #ff9999 !important;
    border: 1px solid rgba(255, 153, 153, 0.22);
}

/* BUTTONS */

.btn {
    border-radius: 9px;
    font-weight: 650;
    transition: all 0.25s ease;
}

/* Gold primary buttons */

.btn-primary,
.btn-warning,
.btn-info,
.btn-success {
    background: linear-gradient(135deg, #d6b36a, #f0d99d);
    color: #17191d;
    border: 1px solid #d6b36a;
    font-weight: 750;
}

.btn-primary:hover,
.btn-warning:hover,
.btn-info:hover,
.btn-success:hover {
    background: #f5dfaa;
    color: #17191d;
    border-color: #f5dfaa;
    transform: translateY(-2px);
}

/* Outline buttons */

.btn-outline-light {
    color: #d6b36a;
    background: transparent;
    border: 1px solid #9e824c;
    border-radius: 9px;
}

.btn-outline-light:hover {
    background: #d6b36a;
    color: #17191d;
    border-color: #d6b36a;
}

/* RESULTS INFORMATION */

.results-info {
    color: #aaa69d;
    font-size: 13px;
}

/* EMPTY STATE */

.empty-state {
    color: #aaa69d;
    padding: 50px 25px;
    text-align: center;
}

.empty-state h5 {
    color: #f0d99d;
    margin-bottom: 12px;
}

/* PAGINATION */

.pagination {
    gap: 5px;
}

.pagination .page-link {
    background: #25272c;
    color: #f5f2eb;
    border: 1px solid #41434a;
    border-radius: 7px;
    padding: 9px 14px;
    transition: all 0.2s ease;
}

.pagination .page-link:hover {
    background: #d6b36a;
    color: #17191d;
    border-color: #d6b36a;
}

.pagination .page-item.active .page-link {
    background: linear-gradient(135deg, #d6b36a, #f0d99d);
    color: #17191d;
    border-color: #d6b36a;
    font-weight: 750;
}

.pagination .page-item.disabled .page-link {
    background: #1c1e22;
    color: #77736a;
    border-color: #34363b;
}

/* RESPONSIVE */

@media (max-width: 768px) {
    .container {
        margin-top: 20px;
        margin-bottom: 20px;
    }

    .history-card,
    .filter-card {
        padding: 17px;
        border-radius: 13px;
    }

    .table {
        min-width: 800px;
    }

    .table td,
    .table th {
        padding: 11px;
        font-size: 13px;
    }

    h2 {
        font-size: 24px;
    }
}

/* =========================================
   PROFESSIONAL TYPOGRAPHY
========================================= */

body {
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    font-weight: 400;
    line-height: 1.6;
    letter-spacing: -0.1px;
    -webkit-font-smoothing: antialiased;
}

/* Main page heading */
h2 {
    font-size: 28px;
    font-weight: 700;
    letter-spacing: -1px;
    line-height: 1.3;
}

/* Card headings */
h4 {
    font-size: 19px;
    font-weight: 700;
}

h5 {
    font-size: 16px;
    font-weight: 650;
}

/* Description text */
p,
.text-secondary {
    font-size: 13px;
    line-height: 1.7;
}

/* Form labels */
.form-label {
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.2px;
}

/* Input text */
.form-control,
.form-select {
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    font-weight: 500;
}

/* Table */
.table th {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.8px;
}

.table td {
    font-size: 13px;
    font-weight: 450;
    line-height: 1.6;
}

/* Buttons */
.btn {
    font-family: 'Inter', sans-serif;
    font-size: 12px;
    font-weight: 650;
    letter-spacing: 0.1px;
}

/* Results and pagination */
.results-info,
.pagination .page-link {
    font-size: 12px;
    font-weight: 500;
}

/* Responsive heading */
@media (max-width: 768px) {
    h2 {
        font-size: 23px;
    }
}

</style>


    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="container">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>

            <h2>Recurring Transaction History</h2>

            <p class="text-secondary mb-0">
                Automatically generated transactions from your recurring schedules.
            </p>

        </div>

<a href="<?= BASE_URL ?>/recurring/index.php"
   class="back-link">
    ← Back to Dashboard
</a>
    </div>


    <!-- Filters -->

    <div class="filter-card">

        <form method="GET" action="">

            <div class="row g-3">

                <div class="col-md-4">

                    <label class="form-label">Search Description</label>

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search transactions..."
                        value="<?= e($search) ?>"
                    >

                </div>


                <div class="col-md-2">

                    <label class="form-label">Transaction Type</label>

                    <select name="type" class="form-select">

                        <option value="">All Types</option>

                        <option value="income" <?= $type === 'income' ? 'selected' : '' ?>>
                            Income
                        </option>

                        <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>
                            Expense
                        </option>

                    </select>

                </div>


                <div class="col-md-2">

                    <label class="form-label">Frequency</label>

                    <select name="frequency" class="form-select">

                        <option value="">All Frequencies</option>

                        <option value="daily" <?= $frequency === 'daily' ? 'selected' : '' ?>>
                            Daily
                        </option>

                        <option value="weekly" <?= $frequency === 'weekly' ? 'selected' : '' ?>>
                            Weekly
                        </option>

                        <option value="monthly" <?= $frequency === 'monthly' ? 'selected' : '' ?>>
                            Monthly
                        </option>

                        <option value="yearly" <?= $frequency === 'yearly' ? 'selected' : '' ?>>
                            Yearly
                        </option>

                    </select>

                </div>


                <div class="col-md-2">

                    <label class="form-label">Start Date</label>

                    <input
                        type="date"
                        name="start_date"
                        class="form-control"
                        value="<?= e($startDate) ?>"
                    >

                </div>


                <div class="col-md-2">

                    <label class="form-label">End Date</label>

                    <input
                        type="date"
                        name="end_date"
                        class="form-control"
                        value="<?= e($endDate) ?>"
                    >

                </div>


                <div class="col-12 d-flex gap-2 flex-wrap">

                   <button type="submit" class="btn btn-warning">
    Apply Filters
</button>

                    <a href="<?= BASE_URL ?>/recurring/history.php"
                       class="btn btn-outline-light">
                        Clear Filters
                    </a>

                </div>

            </div>

        </form>

    </div>


    <!-- History Table -->

    <div class="history-card">

	<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

    <h5 class="mb-0">Generated Transactions</h5>

    <div class="d-flex align-items-center gap-3 flex-wrap">

        <span class="results-info">
            <?= number_format($totalRecords) ?> matching records
        </span>

        <a href="<?= BASE_URL ?>/recurring/export.php?<?= e(http_build_query($_GET)) ?>"
           class="btn btn-success btn-sm">

            <i class="bi bi-file-earmark-spreadsheet"></i>
            Export CSV

        </a>

    </div>

</div>

        <?php if (empty($history)): ?>

            <div class="empty-state">

                <h5>No recurring transaction history found.</h5>

                <p class="mb-0">
                    Try changing your filters or wait for a recurring transaction to be generated.
                </p>

            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-bordered table-hover mb-0">

                    <thead>

                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Frequency</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($history as $item): ?>

                            <tr>

                                <td>
                                    <?= e($item['transaction_date']) ?>
                                </td>

                                <td>
                                    <?= e($item['description'] ?: 'Recurring transaction') ?>
                                </td>

                                <td>
                                    <?= e($item['category_name'] ?: 'Uncategorized') ?>
                                </td>

                                <td>

                                    <?php if ($item['transaction_type'] === 'income'): ?>

                                        <span class="badge bg-success">Income</span>

                                    <?php else: ?>

                                        <span class="badge bg-danger">Expense</span>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= e($item['currency_code']) ?>
                                    <?= number_format((float) $item['amount'], 2) ?>
                                </td>

                                <td>
                                    <?= e(ucfirst($item['frequency'])) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


            <!-- Pagination -->

            <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-3">

                <span class="results-info">

                    Showing
                    <?= number_format($offset + 1) ?> -
                    <?= number_format($offset + count($history)) ?>
                    of
                    <?= number_format($totalRecords) ?>

                </span>


                <?php if ($totalPages > 1): ?>

                    <nav aria-label="History pagination">

                        <ul class="pagination mb-0">

                            <?php
                            $previousUrl = '?' . http_build_query(
                                array_merge($paginationParams, ['page' => max(1, $page - 1)])
                            );

                            $nextUrl = '?' . http_build_query(
                                array_merge($paginationParams, ['page' => min($totalPages, $page + 1)])
                            );
                            ?>

                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">

                                <a class="page-link" href="<?= e($previousUrl) ?>">
                                    Previous
                                </a>

                            </li>


                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>

                                <?php
                                $pageUrl = '?' . http_build_query(
                                    array_merge($paginationParams, ['page' => $i])
                                );
                                ?>

                                <li class="page-item <?= $page === $i ? 'active' : '' ?>">

                                    <a class="page-link" href="<?= e($pageUrl) ?>">
                                        <?= $i ?>
                                    </a>

                                </li>

                            <?php endfor; ?>


                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">

                                <a class="page-link" href="<?= e($nextUrl) ?>">
                                    Next
                                </a>

                            </li>

                        </ul>

                    </nav>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
