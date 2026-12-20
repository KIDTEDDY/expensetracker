<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT id, full_name, email, preferred_currency
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    redirect(BASE_URL . '/auth/login.php');
}

$currencies = $pdo->query("
    SELECT code, name, symbol
    FROM currencies
    ORDER BY code
")->fetchAll();

$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profile Settings - Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .settings-card {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 28px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        transition: border-color 0.25s ease;
    }

    .settings-card:hover {
        border-color: #d6b36a;
    }

    .settings-card h4,
    .settings-card h5 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .settings-card p {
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

    .settings-card .btn-primary,
    .settings-card .btn-warning {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        border: none;
        color: #17191d;
        font-weight: 700;
        border-radius: 9px;
        padding: 11px 20px;
    }

    .settings-card .btn-primary:hover,
    .settings-card .btn-warning:hover {
        background: #f5dfaa;
        color: #17191d;
    }

    .settings-card .text-secondary {
        color: #aaa69d !important;
    }

    .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .settings-card {
            padding: 20px;
        }
    }
    .settings-card .btn-outline-warning {
    background: transparent;
    color: #d6b36a;
    border: 1px solid #d6b36a;
}

.settings-card .btn-outline-warning:hover {
    background: #d6b36a;
    color: #17191d;
}
</style>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2>Profile Settings</h2>
            <p class="text-secondary">
                Manage your personal account information.
            </p>
        </div>

        <a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php">
            ← Back to Dashboard
        </a>

    </div>

    <?php if ($flash): ?>

        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>

    <?php endif; ?>

    <div class="settings-card">

        <h5 class="mb-4">Personal Information</h5>

        <form action="<?= BASE_URL ?>/settings/update-profile.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(generateCsrfToken()) ?>">

            <div class="mb-3">

                <label class="form-label">Full Name</label>

                <input type="text"
                       name="full_name"
                       class="form-control"
                       value="<?= e($user['full_name']) ?>"
                       maxlength="150"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Email Address</label>

                <input type="email"
                       name="email"
                       class="form-control"
                       value="<?= e($user['email']) ?>"
                       maxlength="190"
                       required>

            </div>

            <div class="mb-4">

                <label class="form-label">Preferred Currency</label>

                <select name="preferred_currency"
                        class="form-select"
                        required>

                    <?php foreach ($currencies as $currency): ?>

                        <option value="<?= e($currency['code']) ?>"
                            <?= $user['preferred_currency'] === $currency['code']
                                ? 'selected'
                                : '' ?>>

                            <?= e($currency['code']) ?> -
                            <?= e($currency['name']) ?>
                            (<?= e($currency['symbol']) ?>)

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit" class="btn btn-warning">
    Save Changes
</button>

        </form>

    </div>

</div>

</body>
</html>
