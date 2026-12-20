<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = $_SESSION['user_id'];

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

function validReportDate($date)
{
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

if (!validReportDate($startDate) || !validReportDate($endDate) || $startDate > $endDate) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-t');
}

$currencies = $pdo->query("
    SELECT code, name, symbol
    FROM currencies
    ORDER BY code
")->fetchAll();

$selectedCurrency = $_GET['currency'] ?? $_SESSION['user_currency'] ?? 'ETB';

$currencyExists = false;

foreach ($currencies as $currency) {
    if ($currency['code'] === $selectedCurrency) {
        $currencyExists = true;
        break;
    }
}

if (!$currencyExists) {
    $selectedCurrency = $_SESSION['user_currency'] ?? 'ETB';
}

$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
        COALESCE(SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END), 0) AS total_expenses
    FROM transactions
    WHERE user_id = ?
      AND currency_code = ?
      AND transaction_date BETWEEN ? AND ?
");

$stmt->execute([
    $userId,
    $selectedCurrency,
    $startDate,
    $endDate
]);

$summary = $stmt->fetch();

$totalIncome = (float) $summary['total_income'];
$totalExpenses = (float) $summary['total_expenses'];
$netSavings = $totalIncome - $totalExpenses;

$stmt = $pdo->prepare("
    SELECT
        c.name,
        c.color,
        COALESCE(SUM(t.amount), 0) AS total
    FROM transactions t
    INNER JOIN categories c
        ON t.category_id = c.id
       AND t.user_id = c.user_id
    WHERE t.user_id = ?
      AND t.transaction_type = 'expense'
      AND t.currency_code = ?
      AND t.transaction_date BETWEEN ? AND ?
    GROUP BY c.id, c.name, c.color
    ORDER BY total DESC
");

$stmt->execute([
    $userId,
    $selectedCurrency,
    $startDate,
    $endDate
]);

$categoryReports = $stmt->fetchAll();
$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS month,
        SUM(CASE WHEN transaction_type = 'income' THEN amount ELSE 0 END) AS income,
        SUM(CASE WHEN transaction_type = 'expense' THEN amount ELSE 0 END) AS expenses
    FROM transactions
    WHERE user_id = ?
      AND currency_code = ?
      AND transaction_date BETWEEN ? AND ?
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
    ORDER BY month ASC
");

$stmt->execute([
    $userId,
    $selectedCurrency,
    $startDate,
    $endDate
]);

$monthlyReports = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">


<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .report-card {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 25px;
        height: 100%;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
        transition: all 0.25s ease;
    }

    .report-card:hover {
        border-color: #d6b36a;
        transform: translateY(-3px);
    }

    .report-label {
        color: #aaa69d;
        font-size: 14px;
        letter-spacing: 0.3px;
    }

    .report-value {
        font-size: 28px;
        font-weight: 700;
        margin-top: 12px;
        color: #d6b36a;
    }

    .income {
        color: #45c58a !important;
    }

    .expense {
        color: #ed7777 !important;
    }

    .savings {
        color: #d6b36a !important;
    }

    .report-form {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .report-form label {
        color: #d6b36a;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .form-control,
    .form-select {
        background: #151619;
        color: #f5f2eb;
        border: 1px solid #41434a;
        border-radius: 9px;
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

    .category-row {
        border-bottom: 1px solid #34363b;
        padding: 16px 0;
        color: #f5f2eb;
        transition: background 0.2s ease;
    }

    .category-row:hover {
        background: rgba(214, 179, 106, 0.04);
    }

    .report-card h4,
    .report-card h5,
    .report-form h4,
    .report-form h5 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .report-card canvas {
        max-width: 100%;
    }

    .btn-warning,
    .btn-primary {
        background: #d6b36a;
        border-color: #d6b36a;
        color: #17191d;
        font-weight: 700;
    }

    .btn-warning:hover,
    .btn-primary:hover {
        background: #f0d99d;
        border-color: #f0d99d;
        color: #17191d;
    }

    @media (max-width: 768px) {
        .report-card,
        .report-form {
            padding: 18px;
        }

        .report-value {
            font-size: 23px;
        }
    }

    /* Keep reports readable when printing or saving as PDF */
    @media print {
        body {
            background: white !important;
            color: black !important;
        }

        .report-card,
        .report-form {
            background: white !important;
            color: black !important;
            border: 1px solid #ddd !important;
            box-shadow: none !important;
            break-inside: avoid;
        }

        .report-label,
        .text-secondary {
            color: #555 !important;
        }

        button,
        a,
        form {
            display: none !important;
        }

        .report-value,
        .income,
        .expense,
        .savings {
            color: black !important;
        }

        canvas {
            max-width: 100%;
        }
    }
    
/* Luxury Gold Button Theme */
.btn-info,
.btn-primary,
.btn-success {
    background: linear-gradient(135deg, #d6b36a, #f0d99d) !important;
    color: #17191d !important;
    border: 1px solid #d6b36a !important;
    border-radius: 9px;
    font-weight: 700;
    box-shadow: 0 4px 12px rgba(214, 179, 106, 0.12);
    transition: all 0.25s ease;
}

.btn-info:hover,
.btn-primary:hover,
.btn-success:hover {
    background: #f5dfaa !important;
    color: #17191d !important;
    border-color: #f5dfaa !important;
    transform: translateY(-2px);
}

.btn-info:focus,
.btn-primary:focus,
.btn-success:focus {
    box-shadow: 0 0 0 0.2rem rgba(214, 179, 106, 0.2) !important;
}

/* Gold outline buttons */
.btn-outline-info {
    color: #d6b36a !important;
    border-color: #d6b36a !important;
}

.btn-outline-info:hover {
    background: #d6b36a !important;
    color: #17191d !important;
}

</style>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="container-fluid p-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
<h2 class="fw-bold">Financial Overview</h2>
<p class="text-secondary">
    Track your financial performance and spending habits.
</p>
        </div>

        <button onclick="window.print()"
        class="btn btn-info me-2">
    Print / Save PDF
</button>

<a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php">
    ← Back to Dashboard
</a>
    </div>

    <div class="report-form mb-4">

        <form method="GET" class="row g-3">

            <div class="col-md-3">
                <label class="form-label">Start Date</label>
                <input type="date"
                       name="start_date"
                       class="form-control"
                       value="<?= e($startDate) ?>"
                       required>
            </div>

            <div class="col-md-3">
                <label class="form-label">End Date</label>
                <input type="date"
                       name="end_date"
                       class="form-control"
                       value="<?= e($endDate) ?>"
                       required>
            </div>

            <div class="col-md-3">
                <label class="form-label">Currency</label>

                <select name="currency" class="form-select">

                    <?php foreach ($currencies as $currency): ?>

                        <option value="<?= e($currency['code']) ?>"
                            <?= $selectedCurrency === $currency['code'] ? 'selected' : '' ?>>

                            <?= e($currency['code']) ?> -
                            <?= e($currency['name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-info w-100">
                    Generate Report
                </button>
            </div>

        </form>

    </div>

    <div class="row g-4 mb-4">

        <div class="col-md-4">
            <div class="report-card">
                <div class="report-label">Total Income</div>

                <div class="report-value income">
                    <?= e($selectedCurrency) ?>
                    <?= number_format($totalIncome, 2) ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="report-card">
                <div class="report-label">Total Expenses</div>

                <div class="report-value expense">
                    <?= e($selectedCurrency) ?>
                    <?= number_format($totalExpenses, 2) ?>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="report-card">
                <div class="report-label">Net Savings</div>

                <div class="report-value savings">
                    <?= e($selectedCurrency) ?>
                    <?= number_format($netSavings, 2) ?>
                </div>
            </div>
        </div>

    </div>
    <div class="row g-4 mb-4">

    <div class="col-lg-7">
        <div class="report-card">
            <h5 class="mb-3">Monthly Income vs Expenses</h5>
            <canvas id="monthlyChart"></canvas>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="report-card">
            <h5 class="mb-3">Expense Distribution</h5>
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

</div>

    <div class="report-card">

        <h5 class="mb-3">Expenses by Category</h5>

        <?php if (empty($categoryReports)): ?>

            <p class="text-secondary">
                No expense records found for this period and currency.
            </p>

        <?php else: ?>

            <?php foreach ($categoryReports as $category): ?>

                <div class="category-row d-flex justify-content-between align-items-center">

                    <div>
                        <span style="
                            display:inline-block;
                            width:10px;
                            height:10px;
                            border-radius:50%;
                            background:<?= e($category['color']) ?>;
                            margin-right:8px;
                        "></span>

                        <?= e($category['name']) ?>
                    </div>

                    <strong>
                        <?= e($selectedCurrency) ?>
                        <?= number_format((float) $category['total'], 2) ?>
                    </strong>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const monthlyLabels = <?= json_encode(array_column($monthlyReports, 'month')) ?>;

const monthlyIncome = <?= json_encode(array_map('floatval', array_column($monthlyReports, 'income'))) ?>;

const monthlyExpenses = <?= json_encode(array_map('floatval', array_column($monthlyReports, 'expenses'))) ?>;

new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
        labels: monthlyLabels,
        datasets: [
            {
                label: 'Income',
                data: monthlyIncome,
                backgroundColor: '#22c55e'
            },
            {
                label: 'Expenses',
                data: monthlyExpenses,
                backgroundColor: '#ef4444'
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                labels: {
                    color: '#ffffff'
                }
            }
        },
        scales: {
            x: {
                ticks: { color: '#ffffff' },
                grid: { color: '#383c44' }
            },
            y: {
                beginAtZero: true,
                ticks: { color: '#ffffff' },
                grid: { color: '#383c44' }
            }
        }
    }
});

new Chart(document.getElementById('categoryChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($categoryReports, 'name')) ?>,
        datasets: [{
            data: <?= json_encode(array_map('floatval', array_column($categoryReports, 'total'))) ?>,
            backgroundColor: <?= json_encode(array_column($categoryReports, 'color')) ?>,
            borderWidth: 2,
            borderColor: '#252830'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: '#ffffff'
                }
            }
        }
    }
});
</script>

</body>
</html>
