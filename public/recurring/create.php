<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

// Load categories
$stmt = $pdo->prepare("
    SELECT id, name, category_type
    FROM categories
    WHERE user_id = ?
    ORDER BY category_type, name
");

$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

// Load currencies
$currencies = $pdo->query("
    SELECT code, name, symbol
    FROM currencies
    ORDER BY code
")->fetchAll();

$userCurrency = $_SESSION['user_currency'] ?? 'ETB';

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Recurring Transaction - Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

   
<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .form-card {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 30px;
        max-width: 750px;
        margin: auto;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        transition: border-color 0.25s ease;
    }

    .form-card:hover {
        border-color: #d6b36a;
    }

    .form-card h4,
    .form-card h5 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .form-card p {
        color: #aaa69d;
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
        box-shadow: 0 0 0 0.2rem rgba(214,179,106,0.12);
    }

    .form-control::placeholder {
        color: #77736a;
    }

    .form-select option {
        background: #1c1e22;
        color: #f5f2eb;
    }

    label {
        margin-bottom: 8px;
        color: #e8dfcb;
        font-weight: 600;
    }

    .form-card .btn-primary,
    .form-card .btn-warning {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        border: none;
        color: #17191d;
        font-weight: 700;
        border-radius: 9px;
        padding: 12px 20px;
    }

    .form-card .btn-primary:hover,
    .form-card .btn-warning:hover {
        background: #f5dfaa;
        color: #17191d;
    }

    .form-card .btn-outline-light {
        border-color: #77736a;
        color: #f5f2eb;
    }

    .form-card .btn-outline-light:hover {
        background: #d6b36a;
        color: #17191d;
        border-color: #d6b36a;
    }

    .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .form-card {
            padding: 20px;
            margin: 10px;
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

    <div class="form-card">

        <h3 class="mb-2">Create Recurring Transaction</h3>

        <p class="text-secondary mb-4">
            Schedule an income or expense to be generated automatically.
        </p>

        <form action="<?= BASE_URL ?>/recurring/store.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(generateCsrfToken()) ?>">

            <div class="mb-3">

                <label class="form-label">Transaction Type</label>

                <select name="transaction_type"
                        id="transaction_type"
                        class="form-select"
                        required>

                    <option value="expense">Expense</option>
                    <option value="income">Income</option>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Category</label>

                <select name="category_id"
                        id="category_id"
                        class="form-select">

                    <option value="">Uncategorized</option>

                    <?php foreach ($categories as $category): ?>

                        <option value="<?= (int) $category['id'] ?>"
                                data-type="<?= e($category['category_type']) ?>">

                            <?= e($category['name']) ?>
                            (<?= e(ucfirst($category['category_type'])) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Amount</label>

                <input type="number"
                       name="amount"
                       class="form-control"
                       min="0.0001"
                       step="0.0001"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Currency</label>

                <select name="currency_code"
                        class="form-select"
                        required>

                    <?php foreach ($currencies as $currency): ?>

                        <option value="<?= e($currency['code']) ?>"
                            <?= $userCurrency === $currency['code'] ? 'selected' : '' ?>>

                            <?= e($currency['code']) ?> -
                            <?= e($currency['name']) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Description</label>

                <input type="text"
                       name="description"
                       class="form-control"
                       maxlength="255"
                       placeholder="Example: Monthly house rent">

            </div>

            <div class="mb-3">

                <label class="form-label">Frequency</label>

                <select name="frequency"
                        class="form-select"
                        required>

                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly" selected>Monthly</option>
                    <option value="yearly">Yearly</option>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Start Date</label>

                <input type="date"
                       name="start_date"
                       class="form-control"
                       value="<?= date('Y-m-d') ?>"
                       required>

            </div>

            <div class="mb-4">

                <label class="form-label">End Date (Optional)</label>

                <input type="date"
                       name="end_date"
                       class="form-control">

                <small class="text-secondary">
                    Leave empty if this schedule has no end date.
                </small>

            </div>

            <button type="submit" class="btn btn-info w-100">
                Save Recurring Transaction
            </button>

            <a href="<?= BASE_URL ?>/recurring/index.php"
               class="btn btn-outline-light w-100 mt-3">
                Cancel
            </a>

        </form>

    </div>

</div>

<script>
    const typeSelect = document.getElementById('transaction_type');
    const categorySelect = document.getElementById('category_id');

    function filterCategories() {
        const selectedType = typeSelect.value;

        Array.from(categorySelect.options).forEach(option => {
            if (option.value === '') {
                option.hidden = false;
                return;
            }

            option.hidden = option.dataset.type !== selectedType;
        });

        if (
            categorySelect.selectedOptions.length &&
            categorySelect.selectedOptions[0].hidden
        ) {
            categorySelect.value = '';
        }
    }

    typeSelect.addEventListener('change', filterCategories);

    filterCategories();
</script>

</body>
</html>
