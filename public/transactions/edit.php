<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

$transactionId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$transactionId || $transactionId < 1) {
    setFlashMessage('error', 'Invalid transaction.');
    redirect(BASE_URL . '/transactions/index.php');
}

$stmt = $pdo->prepare("
    SELECT *
    FROM transactions
    WHERE id = ? AND user_id = ?
    LIMIT 1
");

$stmt->execute([$transactionId, $userId]);
$transaction = $stmt->fetch();

if (!$transaction) {
    setFlashMessage('error', 'Transaction not found.');
    redirect(BASE_URL . '/transactions/index.php');
}

$stmt = $pdo->prepare("
    SELECT id, name, category_type
    FROM categories
    WHERE user_id = ?
    ORDER BY name
");

$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

$currencies = $pdo->query("
    SELECT code, name, symbol
    FROM currencies
    ORDER BY name
")->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Transaction | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

   
<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
        padding: 40px 15px;
    }

    .form-card {
        max-width: 650px;
        margin: auto;
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 30px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        transition: border-color 0.25s ease;
    }

    .form-card:hover {
        border-color: #d6b36a;
    }

    .form-card h3,
    .form-card h4,
    .form-card h5 {
        color: #f5f2eb;
        font-weight: 700;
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

    .form-label {
        color: #e8dfcb;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .form-text {
        color: #aaa69d;
    }

    .btn-save {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        color: #17191d;
        border: none;
        padding: 12px;
        font-weight: 700;
        border-radius: 9px;
        width: 100%;
        transition: background 0.2s ease, transform 0.2s ease;
    }

    .btn-save:hover {
        background: #f5dfaa;
        color: #17191d;
        transform: translateY(-2px);
    }

    .back-link {
        color: #d6b36a;
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .back-link:hover {
        color: #f0d99d;
    }

    .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        body {
            padding: 20px 12px;
        }

        .form-card {
            padding: 20px;
            border-radius: 12px;
        }
    }
</style>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="form-card">

    <a href="<?= BASE_URL ?>/transactions/index.php" class="back-link">
        ← Back to Transactions
    </a>

    <h2 class="mt-4 mb-4">Edit Transaction</h2>

    <form action="<?= BASE_URL ?>/transactions/update.php" method="POST">

        <input type="hidden" name="csrf_token"
               value="<?= e(generateCsrfToken()) ?>">

        <input type="hidden" name="transaction_id"
               value="<?= (int) $transaction['id'] ?>">

        <div class="mb-3">
            <label class="form-label">Transaction Type</label>

            <select name="transaction_type" id="transactionType"
                    class="form-select" required>

                <option value="expense"
                    <?= $transaction['transaction_type'] === 'expense' ? 'selected' : '' ?>>
                    Expense
                </option>

                <option value="income"
                    <?= $transaction['transaction_type'] === 'income' ? 'selected' : '' ?>>
                    Income
                </option>

            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Category</label>

            <select name="category_id" id="categorySelect"
                    class="form-select" required>

                <?php foreach ($categories as $category): ?>

                    <option
                        value="<?= (int) $category['id'] ?>"
                        data-type="<?= e($category['category_type']) ?>"
                        <?= (int) $transaction['category_id'] === (int) $category['id'] ? 'selected' : '' ?>>

                        <?= e($category['name']) ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Amount</label>

            <input type="number" name="amount"
                   class="form-control"
                   min="0.0001" step="0.0001"
                   value="<?= e($transaction['amount']) ?>"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Currency</label>

            <select name="currency_code" class="form-select" required>

                <?php foreach ($currencies as $currency): ?>

                    <option value="<?= e($currency['code']) ?>"
                        <?= $transaction['currency_code'] === $currency['code'] ? 'selected' : '' ?>>

                        <?= e($currency['code']) ?> -
                        <?= e($currency['name']) ?>

                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Description</label>

            <input type="text" name="description"
                   class="form-control"
                   maxlength="255"
                   value="<?= e($transaction['description'] ?? '') ?>">
        </div>

        <div class="mb-4">
            <label class="form-label">Transaction Date</label>

            <input type="date" name="transaction_date"
                   class="form-control"
                   value="<?= e($transaction['transaction_date']) ?>"
                   required>
        </div>

        <button type="submit" class="btn-save">
            Update Transaction
        </button>

    </form>

    <a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php">
        ← Back to Dashboard
    </a>

</div>

<script>
const typeSelect = document.getElementById('transactionType');
const categorySelect = document.getElementById('categorySelect');

function updateCategories() {
    const selectedType = typeSelect.value;
    let selectedAvailable = false;
    let firstAvailable = null;

    Array.from(categorySelect.options).forEach(option => {
        const matches = option.dataset.type === selectedType;

        option.hidden = !matches;
        option.disabled = !matches;

        if (matches && firstAvailable === null) {
            firstAvailable = option;
        }

        if (matches && option.selected) {
            selectedAvailable = true;
        }
    });

    if (!selectedAvailable && firstAvailable) {
        firstAvailable.selected = true;
    }
}

typeSelect.addEventListener('change', updateCategories);
updateCategories();
</script>

</body>
</html>
