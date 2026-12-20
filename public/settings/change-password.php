<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];
$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Change Password - Expense Tracker</title>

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
        padding: 30px;
        max-width: 600px;
        margin: auto;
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

    .form-control {
        background: #151619;
        color: #f5f2eb;
        border: 1px solid #41434a;
        border-radius: 9px;
        padding: 13px;
    }

    .form-control:focus {
        background: #151619;
        color: #f5f2eb;
        border-color: #d6b36a;
        box-shadow: 0 0 0 0.2rem rgba(214,179,106,0.12);
    }

    .form-control::placeholder {
        color: #77736a;
    }

    label {
        color: #e8dfcb;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .settings-card .btn-primary,
    .settings-card .btn-warning {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        border: none;
        color: #17191d;
        font-weight: 700;
        border-radius: 9px;
        padding: 12px 20px;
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

    @media (max-width: 600px) {
        .settings-card {
            padding: 22px 18px;
            margin: 10px;
        }
    }
    .settings-card .btn-outline-warning {
    background: transparent;
    color: #d6b36a;
    border: 1px solid #d6b36a;
    font-weight: 600;
    border-radius: 9px;
    padding: 12px 20px;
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

    <div class="settings-card">

        <h3 class="mb-2">Change Password</h3>

        <p class="text-secondary mb-4">
            Update your account password securely.
        </p>

        <?php if ($flash): ?>

            <div class="alert alert-<?= e($flash['type']) ?>">
                <?= e($flash['message']) ?>
            </div>

        <?php endif; ?>

        <form action="<?= BASE_URL ?>/settings/update-password.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(generateCsrfToken()) ?>">

            <div class="mb-3">
                <label class="form-label">Current Password</label>

                <input type="password"
                       name="current_password"
                       class="form-control"
                       autocomplete="current-password"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">New Password</label>

                <input type="password"
                       name="new_password"
                       class="form-control"
                       minlength="8"
                       maxlength="4096"
                       autocomplete="new-password"
                       required>
            </div>

            <div class="mb-4">
                <label class="form-label">Confirm New Password</label>

                <input type="password"
                       name="confirm_password"
                       class="form-control"
                       minlength="8"
                       maxlength="4096"
                       autocomplete="new-password"
                       required>
            </div>

            <button type="submit" class="btn btn-warning w-100">
  	     Update Password
	    </button>

            <a href="<?= BASE_URL ?>/settings/profile.php"
   class="btn btn-outline-warning w-100 mt-3">
    Back to Profile
</a>

        </form>

        <a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php">
            ← Back to Dashboard
        </a>

    </div>

</div>

</body>
</html>
