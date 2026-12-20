<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = $_SESSION['user_id'];

$budgetId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$budgetId || $budgetId <= 0) {
    setFlashMessage('danger', 'Invalid budget ID.');
    redirect(BASE_URL . '/budgets/index.php');
}

$stmt = $pdo->prepare("
    SELECT *
    FROM budgets
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$budgetId, $userId]);

$budget = $stmt->fetch();

if (!$budget) {
    setFlashMessage('danger', 'Budget not found.');
    redirect(BASE_URL . '/budgets/index.php');
}

$stmt = $pdo->prepare("
    SELECT id, name
    FROM categories
    WHERE user_id = ? AND category_type = 'expense'
    ORDER BY name ASC
");

$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT code, name
    FROM currencies
    ORDER BY name ASC
");

$currencies = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Budget | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .budget-form {
        max-width: 600px;
        margin: 50px auto;
        padding: 30px;
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        transition: border-color 0.25s ease;
    }

    .budget-form:hover {
        border-color: #d6b36a;
    }

    .budget-form h3,
    .budget-form h4,
    .budget-form h5 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .budget-form label {
        color: #e8dfcb;
        font-weight: 600;
        margin-bottom: 8px;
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

    .form-text {
        color: #aaa69d;
    }

    .budget-form .btn-primary,
    .budget-form .btn-warning {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        color: #17191d;
        border: none;
        border-radius: 9px;
        padding: 11px 20px;
        font-weight: 700;
    }

    .budget-form .btn-primary:hover,
    .budget-form .btn-warning:hover {
        background: #f5dfaa;
        color: #17191d;
    }

    .budget-form .btn-outline-light {
        color: #f5f2eb;
        border-color: #77736a;
        border-radius: 9px;
    }

    .budget-form .btn-outline-light:hover {
        background: #d6b36a;
        color: #17191d;
        border-color: #d6b36a;
    }

    .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .budget-form {
            margin: 20px 12px;
            padding: 20px;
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

    <div class="budget-form">

        <h2 class="mb-2">Edit Budget</h2>

        <p class="text-secondary mb-4">
            Update your budget information.
        </p>

        <form action="<?= BASE_URL ?>/budgets/update.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(generateCsrfToken()) ?>">

            <input type="hidden"
                   name="budget_id"
                   value="<?= (int) $budget['id'] ?>">

            <div class="mb-3">

                <label class="form-label">Expense Category</label>

                <select name="category_id" class="form-select">

                    <option value="">General Budget (All Categories)</option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= (int) $category['id'] ?>"
                            <?= (int) $budget['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>

                            <?= e($category['name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Budget Amount</label>

                <input type="number"
                       name="amount"
                       class="form-control"
                       min="0.0001"
                       step="0.0001"
                       value="<?= e($budget['amount']) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Currency</label>

                <select name="currency_code"
                        class="form-select"
                        required>

                    <?php foreach ($currencies as $currency): ?>

                        <option value="<?= e($currency['code']) ?>"
                            <?= $budget['currency_code'] === $currency['code'] ? 'selected' : '' ?>>

                            <?= e($currency['code']) ?> - <?= e($currency['name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Budget Period</label>

                <select name="period_type" class="form-select" required>

                    <option value="weekly"
                        <?= $budget['period_type'] === 'weekly' ? 'selected' : '' ?>>
                        Weekly
                    </option>

                    <option value="monthly"
                        <?= $budget['period_type'] === 'monthly' ? 'selected' : '' ?>>
                        Monthly
                    </option>

                    <option value="yearly"
                        <?= $budget['period_type'] === 'yearly' ? 'selected' : '' ?>>
                        Yearly
                    </option>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Start Date</label>

                <input type="date"
                       name="start_date"
                       class="form-control"
                       value="<?= e($budget['start_date']) ?>"
                       required>

            </div>

            <div class="mb-4">

                <label class="form-label">End Date</label>

                <input type="date"
                       name="end_date"
                       class="form-control"
                       value="<?= e($budget['end_date']) ?>"
                       required>

            </div>

            <button type="submit" class="btn btn-light w-100">
                Update Budget
            </button>

            <a href="<?= BASE_URL ?>/budgets/index.php"
               class="btn btn-outline-secondary w-100 mt-2">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>
