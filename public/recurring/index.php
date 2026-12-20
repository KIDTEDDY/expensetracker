<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        r.id,
        r.transaction_type,
        r.amount,
        r.currency_code,
        r.description,
        r.frequency,
        r.start_date,
        r.next_due_date,
        r.end_date,
        r.is_active,
        c.name AS category_name
    FROM recurring_transactions r
    LEFT JOIN categories c
        ON r.category_id = c.id
       AND c.user_id = r.user_id
    WHERE r.user_id = ?
    ORDER BY r.is_active DESC, r.next_due_date ASC
");

$stmt->execute([$userId]);
$recurringTransactions = $stmt->fetchAll();

$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Recurring Transactions - Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


<style>
    
/* =========================================
   LUXURY RECURRING TRANSACTIONS DESIGN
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
}

/* PAGE HEADER */

h2 {
    color: #f5f2eb;
    font-size: 30px;
    font-weight: 750;
    letter-spacing: -0.8px;
    margin-bottom: 8px;
}

.text-secondary {
    color: #aaa69d !important;
}

/* MAIN CONTENT CARD */

.content-card {
    background: linear-gradient(145deg, #202126, #191a1e);
    border: 1px solid rgba(214, 179, 106, 0.18);
    border-radius: 18px;
    padding: 28px;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.28);
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
}

.content-card:hover {
    border-color: rgba(214, 179, 106, 0.42);
    box-shadow: 0 18px 50px rgba(0, 0, 0, 0.35);
}

/* TABLE */

.table-responsive {
    border-radius: 12px;
}

.table {
    color: #f5f2eb;
    margin-bottom: 0;

    --bs-table-color: #f5f2eb;
    --bs-table-bg: transparent;
    --bs-table-border-color: #34363b;
    --bs-table-hover-color: #ffffff;
    --bs-table-hover-bg: rgba(214, 179, 106, 0.055);
}

.table thead th {
    color: #d6b36a;
    font-size: 12px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 1px;
    white-space: nowrap;
    padding: 18px 15px;
    border-bottom: 1px solid rgba(214, 179, 106, 0.35);
}

.table tbody td {
    color: #e8e4dc;
    padding: 19px 15px;
    vertical-align: middle;
    border-color: #303137;
    font-size: 14px;
}

.table > :not(caption) > * > * {
    background-color: transparent;
}

.table tbody tr {
    transition: background 0.2s ease;
}

.table tbody tr:hover {
    background: rgba(214, 179, 106, 0.045);
}

/* AMOUNT */

.table tbody td:nth-child(4) {
    color: #f0d99d;
    font-weight: 700;
    white-space: nowrap;
}

/* BADGES */

.table .badge {
    padding: 7px 11px;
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

.table .bg-secondary {
    background: rgba(160, 160, 160, 0.12) !important;
    color: #c4c4c4 !important;
    border: 1px solid rgba(196, 196, 196, 0.2);
}

/* GENERAL BUTTONS */

.btn {
    border-radius: 9px;
    font-weight: 650;
    transition: all 0.25s ease;
}

.btn-info {
    background: linear-gradient(135deg, #d6b36a, #b9934f);
    border: 1px solid #d6b36a;
    color: #17191d;
}

.btn-info:hover {
    background: #f0d99d;
    border-color: #f0d99d;
    color: #17191d;
    transform: translateY(-2px);
}

.btn-outline-info {
    color: #d6b36a;
    border-color: rgba(214, 179, 106, 0.55);
    background: transparent;
}

.btn-outline-info:hover {
    background: rgba(214, 179, 106, 0.12);
    border-color: #d6b36a;
    color: #f0d99d;
    transform: translateY(-2px);
}

/* ACTION BUTTONS */

.table .btn {
    font-size: 12px;
    padding: 7px 11px;
    white-space: nowrap;
}

.table .btn-outline-info {
    color: #d6b36a;
    border-color: #9e824c;
}

.table .btn-outline-info:hover {
    background: #d6b36a;
    color: #17191d;
}

.table .btn-warning {
    background: rgba(214, 179, 106, 0.15);
    border: 1px solid #d6b36a;
    color: #f0d99d;
}

.table .btn-warning:hover {
    background: #d6b36a;
    color: #17191d;
}

.table .btn-success {
    background: rgba(63, 160, 112, 0.15);
    border: 1px solid #3fa070;
    color: #70d6a0;
}

.table .btn-success:hover {
    background: #3fa070;
    color: #ffffff;
}

.table .btn-outline-danger {
    background: transparent;
    border-color: #b95d5d;
    color: #ff9999;
}

.table .btn-outline-danger:hover {
    background: #dc6868;
    border-color: #dc6868;
    color: #ffffff;
}

/* EMPTY STATE */

.table tbody td[colspan="8"] {
    color: #aaa69d;
    padding: 45px 15px;
    font-size: 15px;
}

/* FLASH ALERT */

.alert {
    border-radius: 12px;
    border: 1px solid rgba(214, 179, 106, 0.2);
}

/* RESPONSIVE DESIGN */

@media (max-width: 768px) {
    .container {
        padding-top: 25px !important;
    }

    h2 {
        font-size: 24px;
    }

    .content-card {
        padding: 16px;
        border-radius: 13px;
    }

    .table {
        min-width: 950px;
    }

    .d-flex.gap-2 {
        flex-wrap: wrap;
    }
}

</style>


    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h2>Recurring Transactions</h2>

            <p class="text-secondary">
                Manage your scheduled income and expenses.
            </p>
        </div>

        <div class="d-flex gap-2">

           <a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php">
    ← Back to Dashboard
</a>

            <a href="<?= BASE_URL ?>/recurring/create.php"
               class="btn btn-info">
                + Add Recurring
            </a>
		<a href="<?= BASE_URL ?>/recurring/analytics.php"
   class="btn btn-outline-info">
    <i class="bi bi-bar-chart-line"></i>
    Analytics
</a>
	   <a href="<?= BASE_URL ?>/recurring/history.php"
   class="btn btn-outline-info">
    <i class="bi bi-clock-history"></i>
    History
</a>

        </div>

    </div>

    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>

    <div class="content-card">

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Frequency</th>
                        <th>Next Due</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($recurringTransactions)): ?>

                        <tr>
                            <td colspan="8" class="text-center py-4">
                                No recurring transactions found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recurringTransactions as $item): ?>

                            <tr>

                                <td>
                                    <?php if ($item['transaction_type'] === 'income'): ?>
                                        <span class="badge bg-success">Income</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Expense</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= e($item['description'] ?: 'No description') ?>
                                </td>

                                <td>
                                    <?= e($item['category_name'] ?: 'Uncategorized') ?>
                                </td>

                                <td>
                                    <?= e($item['currency_code']) ?>
                                    <?= number_format((float) $item['amount'], 2) ?>
                                </td>

                                <td>
                                    <?= e(ucfirst($item['frequency'])) ?>
                                </td>

                                <td>
                                    <?= e($item['next_due_date']) ?>
                                </td>

                                <td>
                                    <?php if ($item['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Paused</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="d-flex gap-2">

                                        <a href="<?= BASE_URL ?>/recurring/edit.php?id=<?= (int) $item['id'] ?>"
                                           class="btn btn-sm btn-outline-info">
                                            Edit
                                        </a>

<form action="<?= BASE_URL ?>/recurring/toggle.php"
      method="POST"
      class="d-inline">

    <input type="hidden"
           name="csrf_token"
           value="<?= e(generateCsrfToken()) ?>">

    <input type="hidden"
           name="id"
           value="<?= (int) $item['id'] ?>">

    <button type="submit"
            class="btn btn-sm <?= $item['is_active'] ? 'btn-warning' : 'btn-success' ?>">

        <?= $item['is_active'] ? 'Pause' : 'Resume' ?>

    </button>

</form>

                                        <form action="<?= BASE_URL ?>/recurring/delete.php"
                                              method="POST"
                                              onsubmit="return confirm('Delete this recurring transaction?');">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= e(generateCsrfToken()) ?>">

                                            <input type="hidden"
                                                   name="id"
                                                   value="<?= (int) $item['id'] ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger">
                                                Delete
                                            </button>

                                        </form>

                                    </div>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
