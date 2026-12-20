<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

// Get active recurring schedules
$stmt = $pdo->prepare("
    SELECT
        r.id,
        r.category_id,
        r.transaction_type,
        r.amount,
        r.currency_code,
        r.description,
        r.frequency,
        c.name AS category_name
    FROM recurring_transactions r
    LEFT JOIN categories c
        ON r.category_id = c.id
        AND c.user_id = r.user_id
    WHERE r.user_id = ?
      AND r.is_active = 1
    ORDER BY r.currency_code, r.transaction_type
");

$stmt->execute([$userId]);
$schedules = $stmt->fetchAll();

// Initialize analytics
$totals = [];
$categoryExpenses = [];
$frequencyCounts = [
    'daily' => 0,
    'weekly' => 0,
    'monthly' => 0,
    'yearly' => 0
];

$totalSchedules = count($schedules);

// Monthly conversion factors
$monthlyFactors = [
    'daily' => 365.2425 / 12,
    'weekly' => 52.1775 / 12,
    'monthly' => 1,
    'yearly' => 1 / 12
];

// Process schedules
foreach ($schedules as $schedule) {

    $currency = $schedule['currency_code'];
    $type = $schedule['transaction_type'];
    $frequency = $schedule['frequency'];

    $amount = (float) $schedule['amount'];

    $monthlyAmount = $amount * $monthlyFactors[$frequency];

    if (!isset($totals[$currency])) {
        $totals[$currency] = [
            'income' => 0,
            'expense' => 0,
            'monthly_income' => 0,
            'monthly_expense' => 0
        ];
    }

    if ($type === 'income') {

        $totals[$currency]['income'] += $amount;
        $totals[$currency]['monthly_income'] += $monthlyAmount;

    } else {

        $totals[$currency]['expense'] += $amount;
        $totals[$currency]['monthly_expense'] += $monthlyAmount;

        $category = $schedule['category_name'] ?: 'Uncategorized';

        if (!isset($categoryExpenses[$currency][$category])) {
            $categoryExpenses[$currency][$category] = 0;
        }

        $categoryExpenses[$currency][$category] += $monthlyAmount;
    }

    $frequencyCounts[$frequency]++;
}

// Chart data: frequency counts
$frequencyLabels = array_map(
    'ucfirst',
    array_keys($frequencyCounts)
);

$frequencyValues = array_values($frequencyCounts);

// Safe JSON encoding
$jsonFlags = JSON_HEX_TAG |
             JSON_HEX_AMP |
             JSON_HEX_APOS |
             JSON_HEX_QUOT;

$frequencyLabelsJson = json_encode($frequencyLabels, $jsonFlags);
$frequencyValuesJson = json_encode($frequencyValues, $jsonFlags);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Recurring Analytics | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    
<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .container {
        margin-top: 40px;
        margin-bottom: 40px;
    }

    .analytics-card,
    .summary-card {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 22px;
        height: 100%;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
        transition: border-color 0.25s ease, transform 0.25s ease;
    }

    .analytics-card:hover,
    .summary-card:hover {
        border-color: #d6b36a;
        transform: translateY(-3px);
    }

    .analytics-card h4,
    .analytics-card h5,
    .summary-card h4,
    .summary-card h5 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .summary-card p {
        color: #aaa69d;
        margin-bottom: 8px;
        font-size: 14px;
    }

    .summary-card h3 {
        color: #d6b36a;
        font-size: 25px;
        font-weight: 700;
        margin-bottom: 5px;
    }

    .summary-card span {
        color: #99958c;
        font-size: 13px;
    }

    .section-title {
        color: #f5f2eb;
        margin-bottom: 20px;
        font-weight: 700;
    }

    .table {
        color: #f5f2eb;
        margin-bottom: 0;
        border-color: #34363b;
    }

    .table th {
        color: #d6b36a;
        background: #25272c;
        white-space: nowrap;
        font-weight: 600;
        border-color: #41434a;
    }

    .table td {
        background: #1c1e22;
        color: #f5f2eb;
        vertical-align: middle;
        border-color: #34363b;
    }

    .table td,
    .table th {
        padding: 13px;
    }

    .table tbody tr:hover td {
        background: #25272c;
    }

    .chart-container {
        position: relative;
        height: 300px;
        width: 100%;
    }

    .empty-state {
        color: #aaa69d;
        text-align: center;
        padding: 30px;
    }

    .btn-primary,
    .btn-warning {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        color: #17191d;
        border: none;
        border-radius: 9px;
        font-weight: 700;
    }

    .btn-primary:hover,
    .btn-warning:hover {
        background: #f5dfaa;
        color: #17191d;
    }

    .btn-outline-light {
        color: #f5f2eb;
        border-color: #77736a;
        border-radius: 9px;
    }

    .btn-outline-light:hover {
        background: #d6b36a;
        color: #17191d;
        border-color: #d6b36a;
    }

    @media (max-width: 768px) {
        .container {
            margin-top: 20px;
            margin-bottom: 20px;
        }

        .analytics-card,
        .summary-card {
            padding: 17px;
            border-radius: 12px;
        }

        .summary-card h3 {
            font-size: 22px;
        }

        .chart-container {
            height: 250px;
        }

        .table td,
        .table th {
            padding: 10px;
            font-size: 13px;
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

    <!-- Header -->

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>

            <h2>Recurring Transaction Analytics</h2>

            <p class="text-secondary mb-0">
                Overview of your active recurring income and expenses.
            </p>

        </div>

        <a href="<?= BASE_URL ?>/recurring/index.php"
           class="btn btn-outline-light">

            Back to Recurring

        </a>

    </div>


    <!-- Summary Cards -->

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-lg-4">

            <div class="summary-card">

                <p>Active Schedules</p>

                <h3><?= number_format($totalSchedules) ?></h3>

                <span>Currently active recurring schedules</span>

            </div>

        </div>

        <div class="col-md-6 col-lg-4">

            <div class="summary-card">

                <p>Recurring Income</p>

                <h3>
                    <?= number_format(
                        array_sum(array_column($totals, 'monthly_income')),
                        2
                    ) ?>
                </h3>

                <span>Estimated monthly amount across all currencies</span>

            </div>

        </div>

        <div class="col-md-6 col-lg-4">

            <div class="summary-card">

                <p>Recurring Expenses</p>

                <h3>
                    <?= number_format(
                        array_sum(array_column($totals, 'monthly_expense')),
                        2
                    ) ?>
                </h3>

                <span>Estimated monthly amount across all currencies</span>

            </div>

        </div>

    </div>


    <!-- Monthly Totals by Currency -->

    <div class="analytics-card mb-4">

        <h5 class="section-title">
            Estimated Monthly Totals by Currency
        </h5>

        <?php if (empty($totals)): ?>

            <div class="empty-state">
                No active recurring schedules available.
            </div>

        <?php else: ?>

            <div class="table-responsive">

                <table class="table table-bordered mb-0">

                    <thead>

                        <tr>
                            <th>Currency</th>
                            <th>Monthly Income</th>
                            <th>Monthly Expenses</th>
                            <th>Estimated Monthly Difference</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($totals as $currency => $data): ?>

                            <tr>

                                <td>
                                    <strong><?= e($currency) ?></strong>
                                </td>

                                <td class="text-success">
                                    <?= e($currency) ?>
                                    <?= number_format($data['monthly_income'], 2) ?>
                                </td>

                                <td class="text-danger">
                                    <?= e($currency) ?>
                                    <?= number_format($data['monthly_expense'], 2) ?>
                                </td>

                                <td>
                                    <?= e($currency) ?>
                                    <?= number_format(
                                        $data['monthly_income'] - $data['monthly_expense'],
                                        2
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>


    <!-- Category Expenses -->

    <div class="analytics-card mb-4">

        <h5 class="section-title">
            Estimated Monthly Expenses by Category
        </h5>

        <?php if (empty($categoryExpenses)): ?>

            <div class="empty-state">
                No recurring expense schedules available.
            </div>

        <?php else: ?>

            <?php foreach ($categoryExpenses as $currency => $categories): ?>

                <h6 class="mb-3 mt-3">
                    Currency: <?= e($currency) ?>
                </h6>

                <div class="table-responsive mb-4">

                    <table class="table table-bordered mb-0">

                        <thead>

                            <tr>
                                <th>Category</th>
                                <th>Estimated Monthly Expense</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($categories as $category => $amount): ?>

                                <tr>

                                    <td><?= e($category) ?></td>

                                    <td>
                                        <?= e($currency) ?>
                                        <?= number_format($amount, 2) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>


    <!-- Frequency Chart -->

    <div class="analytics-card mb-4">

        <h5 class="section-title">
            Recurring Schedule Frequency
        </h5>

        <?php if ($totalSchedules > 0): ?>

            <div class="chart-container">

                <canvas id="frequencyChart"></canvas>

            </div>

        <?php else: ?>

            <div class="empty-state">
                No recurring schedules available to display.
            </div>

        <?php endif; ?>

    </div>


    <!-- Frequency Summary -->

    <div class="analytics-card">

        <h5 class="section-title">
            Schedule Frequency Breakdown
        </h5>

        <div class="table-responsive">

            <table class="table table-bordered mb-0">

                <thead>

                    <tr>
                        <th>Frequency</th>
                        <th>Number of Schedules</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($frequencyCounts as $frequency => $count): ?>

                        <tr>

                            <td><?= e(ucfirst($frequency)) ?></td>

                            <td><?= number_format($count) ?></td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<script>

const frequencyLabels = <?= $frequencyLabelsJson ?>;
const frequencyValues = <?= $frequencyValuesJson ?>;

const frequencyCanvas = document.getElementById('frequencyChart');

if (frequencyCanvas) {

    new Chart(frequencyCanvas, {

        type: 'doughnut',

        data: {

            labels: frequencyLabels,

            datasets: [{

                data: frequencyValues,

                backgroundColor: [
                    '#0dcaf0',
                    '#198754',
                    '#ffc107',
                    '#dc3545'
                ],

                borderWidth: 1

            }]

        },

        options: {

            responsive: true,

            maintainAspectRatio: false,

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

}

</script>

</body>
</html>
