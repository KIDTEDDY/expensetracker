<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';
require_once __DIR__ . '/../../app/models/User.php';

requireLogin();

$userModel = new User($pdo);

$user = $userModel->findById((int) $_SESSION['user_id']);

if (!$user) {
    session_unset();
    session_destroy();

    redirect(BASE_URL . '/auth/login.php');
}

$userName = $user['full_name'];
$currency = $user['preferred_currency'];
// Get total income
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = ?
      AND transaction_type = 'income'
      AND currency_code = ?
");

$stmt->execute([
    $user['id'],
    $user['preferred_currency']
]);

$totalIncome = (float) $stmt->fetchColumn();
// Get total expenses
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = ?
      AND transaction_type = 'expense'
      AND currency_code = ?
");

$stmt->execute([
    $user['id'],
    $user['preferred_currency']
]);

$totalExpenses = (float) $stmt->fetchColumn();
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
       AND t.user_id = c.user_id
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 5
");

$stmt->execute([$user['id']]);
$recentTransactions = $stmt->fetchAll();

// Monthly income vs expenses for the last 6 months
$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(transaction_date, '%Y-%m') AS month,
        SUM(CASE
            WHEN transaction_type = 'income' THEN amount
            ELSE 0
        END) AS income,
        SUM(CASE
            WHEN transaction_type = 'expense' THEN amount
            ELSE 0
        END) AS expenses
    FROM transactions
    WHERE user_id = ?
      AND currency_code = ?
      AND transaction_date >= DATE_FORMAT(
          DATE_SUB(CURDATE(), INTERVAL 5 MONTH),
          '%Y-%m-01'
      )
      AND transaction_date <= CURDATE()
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
    ORDER BY month ASC
");

$stmt->execute([
    $user['id'],
    $user['preferred_currency']
]);

$monthlyAnalytics = $stmt->fetchAll();


// Expense breakdown by category
$stmt = $pdo->prepare("
    SELECT
        COALESCE(c.name, 'Uncategorized') AS category_name,
        SUM(t.amount) AS total
    FROM transactions t
    LEFT JOIN categories c
        ON t.category_id = c.id
       AND c.user_id = t.user_id
    WHERE t.user_id = ?
      AND t.transaction_type = 'expense'
      AND t.currency_code = ?
      AND t.transaction_date <= CURDATE()
    GROUP BY t.category_id, c.name
    ORDER BY total DESC
");

$stmt->execute([
    $user['id'],
    $user['preferred_currency']
]);

$expenseAnalytics = $stmt->fetchAll();



// Calculate balance
$totalBalance = $totalIncome - $totalExpenses;

// Get transaction count
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM transactions
    WHERE user_id = ?
");
// Count active recurring transactions
$userId = (int) $_SESSION['user_id'];
// Get unread notification count
$unreadNotificationCount = getUnreadNotificationCount($pdo, $userId);
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM recurring_transactions
    WHERE user_id = ?
      AND is_active = 1
");

$stmt->execute([$userId]);
$activeRecurringCount = (int) $stmt->fetchColumn();
$stmt->execute([$user['id']]);
$totalTransactions = (int) $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet"
      href="<?= BASE_URL ?>/assets/css/dashboard.css?v=2">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <h3 class="brand">Expense Tracker</h3>

        <nav>
            <a href="index.php" class="active">Dashboard</a>
            <a href="<?= BASE_URL ?>/transactions/">Transactions</a>
            <a href="<?= BASE_URL ?>/recurring/index.php" class="sidebar-link"> <i class="bi bi-arrow-repeat"></i>Recurring Transactions</a>
            <a href="<?= BASE_URL ?>/notifications.php" class="sidebar-link">
    <i class="bi bi-bell"></i>Notifications<?php if ($unreadNotificationCount > 0): ?><span class="badge bg-danger"><?= number_format($unreadNotificationCount) ?></span><?php endif; ?></a>

            <a href="<?= BASE_URL ?>/categories/index.php">Categories</a>
            <a href="<?= BASE_URL ?>/budgets/index.php">Budgets</a>
            <a href="<?= BASE_URL ?>/reports/index.php">Reports</a>
	    <a href="<?= BASE_URL ?>/settings/profile.php">
    <i class="bi bi-person-circle"></i>Profile Settings</a>

            <a href="<?= BASE_URL ?>/settings/change-password.php"><i class="bi bi-shield-lock"></i>Change Password</a>
        </nav>

        <div class="sidebar-bottom">
            <form action="<?= BASE_URL ?>/auth/logout.php" method="POST">

    <input type="hidden"
           name="csrf_token"
           value="<?= e(generateCsrfToken()) ?>">

    <button type="submit" class="btn btn-outline-danger w-100">
        Logout
    </button>

</form>
        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h2>Dashboard</h2>
                <p>Welcome back, <?= e($userName) ?>!</p>
            </div>

            <div class="user-info">
                <span><?= e($currency) ?></span>
                <div class="avatar">
                    <?= e(strtoupper(substr($userName, 0, 1))) ?>
                </div>
            </div>
        </header>

        <section class="welcome-section">
            <h2>Financial Overview</h2>
            <p>Track your income and expenses in one place.</p>
        </section>

	
<section class="summary-grid">

    <div class="summary-card">
        <p>Total Balance</p>
        <h3><?= e($currency) ?> <?= number_format($totalBalance, 2) ?></h3>
        <span>Available balance</span>
    </div>

    <div class="summary-card">
        <p>Total Income</p>
        <h3><?= e($currency) ?> <?= number_format($totalIncome, 2) ?></h3>
        <span>Money received</span>
    </div>

    <div class="summary-card">
        <p>Total Expenses</p>
        <h3><?= e($currency) ?> <?= number_format($totalExpenses, 2) ?></h3>
        <span>Money spent</span>
    </div>

    <div class="summary-card">
        <p>Total Transactions</p>
        <h3><?= number_format($totalTransactions) ?></h3>
        <span>Recorded transactions</span>
    </div>
   <div class="summary-card">
    <p>Active Recurring</p>
    <h3><?= number_format($activeRecurringCount) ?></h3>
    <span>Active recurring schedules</span>
</div>
</section>


<section class="content-grid">

    <!-- Income vs Expenses Chart -->
    <div class="content-card">

        <h4>Income vs Expenses</h4>

        <?php if (!empty($monthlyAnalytics)): ?>

            <div style="position: relative; height: 300px;">
                <canvas id="incomeExpenseChart"></canvas>
            </div>

        <?php else: ?>

            <div class="empty-state">
                No financial data available yet.
            </div>

        <?php endif; ?>

    </div>


    <!-- Expense Categories Chart -->
    <div class="content-card">

        <h4>Expense Categories</h4>

        <?php if (!empty($expenseAnalytics)): ?>

            <div style="position: relative; height: 300px;">
                <canvas id="expenseCategoryChart"></canvas>
            </div>

        <?php else: ?>

            <div class="empty-state">
                No expense data available yet.
            </div>

        <?php endif; ?>

    </div>

</section>


<section class="content-card recent-transactions">

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Recent Transactions</h4>

        <a href="<?= BASE_URL ?>/transactions/index.php">
            View All
        </a>
    </div>

    <?php if (empty($recentTransactions)): ?>

        <div class="empty-state">
            No transactions recorded yet.
        </div>

    <?php else: ?>

        <?php foreach ($recentTransactions as $transaction): ?>

            <div class="d-flex justify-content-between align-items-center py-3"
                 style="border-bottom: 1px solid #383c44;">

                <div>
                    <strong>
                        <?= e($transaction['description'] ?: $transaction['category_name'] ?: 'Transaction') ?>
                    </strong>

                    <div class="text-secondary small mt-1">
                        <?= e($transaction['category_name'] ?? 'Uncategorized') ?>
                        &bull;
                        <?= e(date('M d, Y', strtotime($transaction['transaction_date']))) ?>
                    </div>
                </div>

                <div class="text-end">

                    <strong style="color: <?= $transaction['transaction_type'] === 'income' ? '#22c55e' : '#ef4444' ?>;">

                        <?= $transaction['transaction_type'] === 'income' ? '+' : '-' ?>

                        <?= e($transaction['currency_code']) ?>

                        <?= number_format((float) $transaction['amount'], 2) ?>

                    </strong>

                    <div class="small text-secondary">
                        <?= e(ucfirst($transaction['transaction_type'])) ?>
                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

    </main>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // Monthly income vs expenses data
    const monthlyData = <?= json_encode($monthlyAnalytics) ?>;

    const monthLabels = monthlyData.map(item => {
        const [year, month] = item.month.split('-');
        return new Date(Number(year), Number(month) - 1)
            .toLocaleDateString('en-US', {
                month: 'short',
                year: 'numeric'
            });
    });

    const incomeData = monthlyData.map(item => Number(item.income));
    const expenseData = monthlyData.map(item => Number(item.expenses));

    const incomeExpenseCanvas = document.getElementById('incomeExpenseChart');

    if (incomeExpenseCanvas) {
        new Chart(incomeExpenseCanvas, {
            type: 'bar',

            data: {
                labels: monthLabels,

                datasets: [
                    {
                        label: 'Income',
                        data: incomeData,
                        backgroundColor: '#22c55e',
                        borderRadius: 6
                    },
                    {
                        label: 'Expenses',
                        data: expenseData,
                        backgroundColor: '#ef4444',
                        borderRadius: 6
                    }
                ]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        labels: {
                            color: '#f8fafc'
                        }
                    }
                },

                scales: {
                    x: {
                        ticks: {
                            color: '#cbd5e1'
                        },
                        grid: {
                            display: false
                        }
                    },

                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: '#cbd5e1'
                        },
                        grid: {
                            color: '#374151'
                        }
                    }
                }
            }
        });
    }


    // Expense category data
    const categoryData = <?= json_encode($expenseAnalytics) ?>;

    const categoryCanvas = document.getElementById('expenseCategoryChart');

    if (categoryCanvas) {
        new Chart(categoryCanvas, {
            type: 'doughnut',

            data: {
                labels: categoryData.map(item => item.category_name),

                datasets: [{
                    data: categoryData.map(item => Number(item.total)),
                    backgroundColor: [
                        '#38bdf8',
                        '#22c55e',
                        '#f59e0b',
                        '#ef4444',
                        '#a78bfa',
                        '#ec4899',
                        '#14b8a6',
                        '#64748b'
                    ],
                    borderWidth: 2,
                    borderColor: '#1f2937'
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#f8fafc',
                            padding: 15
                        }
                    }
                }
            }
        });
    }
</script>
</body>
</html>
