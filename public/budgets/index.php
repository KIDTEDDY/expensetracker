<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = $_SESSION['user_id'];


$stmt = $pdo->prepare("
    SELECT
        b.id,
        b.amount,
        b.currency_code,
        b.period_type,
        b.start_date,
        b.end_date,
        c.name AS category_name,
        c.color AS category_color,

        COALESCE((
            SELECT SUM(t.amount)
            FROM transactions t
            WHERE t.user_id = b.user_id
              AND t.transaction_type = 'expense'
              AND t.currency_code = b.currency_code
              AND t.transaction_date BETWEEN b.start_date AND b.end_date
              AND (
                  b.category_id IS NULL
                  OR t.category_id = b.category_id
              )
        ), 0) AS spent_amount

    FROM budgets b

    LEFT JOIN categories c
        ON b.category_id = c.id
       AND b.user_id = c.user_id

    WHERE b.user_id = ?

    ORDER BY b.created_at DESC
");

$stmt->execute([$userId]);
$budgets = $stmt->fetchAll();


$stmt->execute([$userId]);
$budgets = $stmt->fetchAll();

$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Budgets | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .budget-container {
        max-width: 1100px;
        margin: 40px auto;
        padding: 25px;
    }

    .budget-card {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 20px;
        transition: all 0.25s ease;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
    }

    .budget-card:hover {
        border-color: #d6b36a;
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.3);
    }

    .budget-amount {
        font-size: 28px;
        font-weight: 700;
        color: #d6b36a;
        margin: 12px 0;
    }

    .budget-period {
        color: #d6b36a;
        text-transform: capitalize;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1px;
    }

    .budget-category {
        color: #c9c5bb;
        font-size: 14px;
    }

    .budget-card h4,
    .budget-card h5 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .budget-card p {
        color: #aaa69d;
    }

    .budget-card .progress {
        height: 10px;
        background: #34363b;
        border-radius: 20px;
        overflow: hidden;
        margin: 15px 0;
    }

    .budget-card .progress-bar {
        background: linear-gradient(90deg, #b8954f, #f0d99d);
        border-radius: 20px;
    }

    .budget-card .btn-warning,
    .budget-card .btn-primary {
        background: #d6b36a;
        border-color: #d6b36a;
        color: #17191d;
        font-weight: 600;
    }

    .budget-card .btn-warning:hover,
    .budget-card .btn-primary:hover {
        background: #f0d99d;
        border-color: #f0d99d;
    }

    .budget-card .btn-outline-light {
        border-color: #77736a;
        color: #f5f2eb;
    }

    .budget-card .btn-outline-light:hover {
        background: #d6b36a;
        color: #17191d;
        border-color: #d6b36a;
    }

    .budget-card .btn-outline-danger {
        border-color: #dc6868;
        color: #dc6868;
    }

    .budget-card .btn-outline-danger:hover {
        background: #dc6868;
        color: #fff;
    }

    .budget-container .btn-add {
        background: #d6b36a;
        color: #17191d;
        border: none;
        border-radius: 9px;
        padding: 11px 20px;
        font-weight: 700;
        text-decoration: none;
    }

    .budget-container .btn-add:hover {
        background: #f0d99d;
    }

    .budget-container .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .budget-container {
            margin: 15px auto;
            padding: 15px;
        }

        .budget-card {
            padding: 18px;
        }

        .budget-amount {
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

<div class="container budget-container">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>My Budgets</h2>

            <p class="text-secondary">
                Manage your spending limits.
            </p>
        </div>

        <a href="<?= BASE_URL ?>/budgets/create.php"
           class="btn btn-light">
            + Create Budget
        </a>

    </div>

    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>

    <?php if (empty($budgets)): ?>

        <div class="budget-card text-center">

            <h5>No budgets created yet.</h5>

            <p class="text-secondary">
                Create your first budget to manage your spending.
            </p>

        </div>

    <?php else: ?>

        <div class="row">

            <?php foreach ($budgets as $budget): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="budget-card">

                        <h5 class="budget-category">

                            <?= e($budget['category_name'] ?? 'General Budget') ?>

                        </h5>


<?php

$budgetAmount = (float) $budget['amount'];
$spentAmount = (float) $budget['spent_amount'];

$percentage = $budgetAmount > 0
    ? min(100, ($spentAmount / $budgetAmount) * 100)
    : 0;

$remaining = max(0, $budgetAmount - $spentAmount);

$progressColor = $percentage >= 100
    ? '#dc3545'
    : ($percentage >= 80 ? '#f59e0b' : '#16a34a');

?>

<div class="budget-amount mt-3">
    <?= e($budget['currency_code']) ?>
    <?= number_format($budgetAmount, 2) ?>
</div>

<div class="mt-3">

    <div class="d-flex justify-content-between mb-2">
        <small class="text-secondary">Spent</small>
        <small>
            <?= number_format($spentAmount, 2) ?>
            <?= e($budget['currency_code']) ?>
        </small>
    </div>

    <div class="progress" style="height: 10px; background: #383c44;">
        <div class="progress-bar"
             role="progressbar"
             style="width: <?= number_format($percentage, 2, '.', '') ?>%; background: <?= $progressColor ?>;">
        </div>
    </div>

    <div class="d-flex justify-content-between mt-2">
        <small class="text-secondary">
            <?= number_format($percentage, 1) ?>% used
        </small>

        <small style="color: <?= $percentage >= 100 ? '#dc3545' : '#16a34a' ?>;">
            <?= number_format($remaining, 2) ?> remaining
        </small>
    </div>

</div>

<p class="budget-period mt-3 mb-1">
    <?= e($budget['period_type']) ?> budget
</p>

<p class="text-secondary small">
    <?= e($budget['start_date']) ?>
    to
    <?= e($budget['end_date']) ?>
</p>


                        <p class="budget-period mt-2 mb-1">

                            <?= e($budget['period_type']) ?> budget

                        </p>

                        <p class="text-secondary small">

                            <?= e($budget['start_date']) ?>
                            to
                            <?= e($budget['end_date']) ?>

                        </p>

                        <div class="mt-3">

                            <a href="<?= BASE_URL ?>/budgets/edit.php?id=<?= (int) $budget['id'] ?>"
                               class="btn btn-sm btn-outline-light">
                                Edit
                            </a>

                            <form action="<?= BASE_URL ?>/budgets/delete.php"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this budget?');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e(generateCsrfToken()) ?>">

                                <input type="hidden"
                                       name="budget_id"
                                       value="<?= (int) $budget['id'] ?>">

                                <button type="submit"
                                        class="btn btn-sm btn-outline-danger">
                                    Delete
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
