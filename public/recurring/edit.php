<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    setFlashMessage('danger', 'Invalid recurring transaction.');
    redirect(BASE_URL . '/recurring/index.php');
}

// Get recurring transaction
$stmt = $pdo->prepare("
    SELECT *
    FROM recurring_transactions
    WHERE id = ? AND user_id = ?
    LIMIT 1
");

$stmt->execute([$id, $userId]);
$recurring = $stmt->fetch();

if (!$recurring) {
    setFlashMessage('danger', 'Recurring transaction not found.');
    redirect(BASE_URL . '/recurring/index.php');
}

// Get user's categories
$stmt = $pdo->prepare("
    SELECT id, name, category_type
    FROM categories
    WHERE user_id = ?
    ORDER BY name ASC
");

$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

// Get currencies
$stmt = $pdo->query("
    SELECT code, name
    FROM currencies
    ORDER BY code ASC
");

$currencies = $stmt->fetchAll();

$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Recurring Transaction - <?= e(APP_NAME) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .form-container {
        max-width: 750px;
        margin: 50px auto;
        background: #1c1e22;
        padding: 30px;
        border: 1px solid #34363b;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        transition: border-color 0.25s ease;
    }

    .form-container:hover {
        border-color: #d6b36a;
    }

    .form-container h4,
    .form-container h5 {
        color: #f5f2eb;
        font-weight: 600;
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

    .form-text {
        color: #aaa69d !important;
    }

    .form-container .btn-primary,
    .form-container .btn-warning {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        color: #17191d;
        border: none;
        border-radius: 9px;
        padding: 12px 20px;
        font-weight: 700;
    }

    .form-container .btn-primary:hover,
    .form-container .btn-warning:hover {
        background: #f5dfaa;
    }

    .form-container .btn-outline-light {
        color: #f5f2eb;
        border-color: #77736a;
    }

    .form-container .btn-outline-light:hover {
        background: #d6b36a;
        color: #17191d;
        border-color: #d6b36a;
    }

    .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .form-container {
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

    <div class="form-container">

        <h3 class="mb-4">Edit Recurring Transaction</h3>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/recurring/update.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(generateCsrfToken()) ?>">

            <input type="hidden"
                   name="id"
                   value="<?= (int) $recurring['id'] ?>">

            <div class="mb-3">
                <label class="form-label">Transaction Type</label>

                <select name="transaction_type"
                        id="transaction_type"
                        class="form-select"
                        required>

                    <option value="expense"
                        <?= $recurring['transaction_type'] === 'expense' ? 'selected' : '' ?>>
                        Expense
                    </option>

                    <option value="income"
                        <?= $recurring['transaction_type'] === 'income' ? 'selected' : '' ?>>
                        Income
                    </option>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Category</label>

                <select name="category_id"
                        id="category_id"
                        class="form-select">

                    <option value="">No category</option>

                    <?php foreach ($categories as $category): ?>

                        <option
                            value="<?= (int) $category['id'] ?>"
                            data-type="<?= e($category['category_type']) ?>"
                            <?= (int) $recurring['category_id'] === (int) $category['id'] ? 'selected' : '' ?>
                        >
                            <?= e($category['name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Amount</label>

                <input type="number"
                       name="amount"
                       class="form-control"
                       step="0.0001"
                       min="0.0001"
                       value="<?= e($recurring['amount']) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">Currency</label>

                <select name="currency_code"
                        class="form-select"
                        required>

                    <?php foreach ($currencies as $currency): ?>

                        <option value="<?= e($currency['code']) ?>"
                            <?= $recurring['currency_code'] === $currency['code'] ? 'selected' : '' ?>>

                            <?= e($currency['code']) ?> - <?= e($currency['name']) ?>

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
                       value="<?= e($recurring['description'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label">Frequency</label>

                <select name="frequency"
                        class="form-select"
                        required>

                    <?php
                    $frequencies = [
                        'daily' => 'Daily',
                        'weekly' => 'Weekly',
                        'monthly' => 'Monthly',
                        'yearly' => 'Yearly'
                    ];
                    ?>

                    <?php foreach ($frequencies as $value => $label): ?>

                        <option value="<?= e($value) ?>"
                            <?= $recurring['frequency'] === $value ? 'selected' : '' ?>>

                            <?= e($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Start Date</label>

                <input type="date"
                       name="start_date"
                       class="form-control"
                       value="<?= e($recurring['start_date']) ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">End Date</label>

                <input type="date"
                       name="end_date"
                       class="form-control"
                       value="<?= e($recurring['end_date'] ?? '') ?>">

                <div class="form-text">
                    Leave empty if this schedule has no end date.
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>

                <select name="is_active"
                        class="form-select">

                    <option value="1"
                        <?= (int) $recurring['is_active'] === 1 ? 'selected' : '' ?>>
                        Active
                    </option>

                    <option value="0"
                        <?= (int) $recurring['is_active'] === 0 ? 'selected' : '' ?>>
                        Inactive
                    </option>

                </select>
            </div>

            <button type="submit" class="btn btn-light">
                Update Recurring Transaction
            </button>

            <a href="<?= BASE_URL ?>/recurring/index.php"
               class="btn btn-outline-light">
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
        const options = categorySelect.querySelectorAll('option');

        options.forEach(option => {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            const matches = option.dataset.type === selectedType;
            option.hidden = !matches;

            if (!matches && option.selected) {
                categorySelect.value = '';
            }
        });
    }

    typeSelect.addEventListener('change', filterCategories);

    filterCategories();
</script>

</body>
</html>
