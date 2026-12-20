<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';
require_once __DIR__ . '/../../app/models/User.php';

guestOnly();

$userModel = new User($pdo);

$error = '';
$fullName = '';
$email = '';
$currency = 'ETB';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $currency = $_POST['currency'] ?? 'ETB';

        if (
            $fullName === '' ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($fullName) > 150 ||
            strlen($email) > 190
        ) {
            $error = 'Please enter valid registration details.';
        } elseif (
            strlen($password) < 8 ||
            strlen($password) > 4096
        ) {
            $error = 'Password must contain at least 8 characters.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {

            $stmt = $pdo->prepare(
                "SELECT code FROM currencies WHERE code = ?"
            );
            $stmt->execute([$currency]);

            if (!$stmt->fetch()) {
                $error = 'Please select a valid currency.';
            } elseif ($userModel->findByEmail($email)) {
                $error = 'This email is already registered.';
            } else {

                try {
                    $pdo->beginTransaction();

                    $userModel->register(
                        $fullName,
                        $email,
                        $password,
                        $currency
                    );

                    $userId = (int) $pdo->lastInsertId();

                    $userModel->createDefaultCategories($userId);

                    $pdo->commit();

                    setFlashMessage(
                        'success',
                        'Account created successfully. Please log in.'
                    );

                    redirect(BASE_URL . '/auth/login.php');

                } catch (PDOException $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    error_log($e->getMessage());

                    $error = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$currencyList = $pdo->query(
    "SELECT code, name, symbol FROM currencies ORDER BY name"
)->fetchAll();

$flash = getFlashMessage();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    
<style>
    * {
        box-sizing: border-box;
    }

    body {
        background:
            radial-gradient(circle at top left, rgba(214,179,106,0.10), transparent 35%),
            #101114;
        color: #f5f2eb;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 30px 15px;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .register-card {
        width: 100%;
        max-width: 490px;
        background: #1c1e22;
        border: 1px solid #3c3930;
        border-radius: 20px;
        padding: 38px;
        box-shadow: 0 20px 60px rgba(0,0,0,0.45);
    }

    .brand {
        font-size: 28px;
        font-weight: 800;
        text-align: center;
        margin-bottom: 10px;
        color: #d6b36a;
        letter-spacing: 0.5px;
    }

    .subtitle {
        color: #aaa69d;
        text-align: center;
        margin-bottom: 30px;
        font-size: 14px;
    }

    .form-label {
        color: #e8dfcb;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .form-control,
    .form-select {
        background: #151619;
        color: #f5f2eb;
        border: 1px solid #41434a;
        border-radius: 10px;
        padding: 13px;
        transition: all 0.2s ease;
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

    .btn-register {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        color: #17191d;
        border: none;
        padding: 13px;
        font-weight: 800;
        width: 100%;
        border-radius: 10px;
        transition: all 0.25s ease;
    }

    .btn-register:hover {
        background: #f5dfaa;
        color: #17191d;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(214,179,106,0.18);
    }

    .login-link {
        color: #d6b36a;
        text-decoration: none;
        font-weight: 700;
    }

    .login-link:hover {
        color: #f0d99d;
        text-decoration: underline;
    }

    .footer-text {
        color: #aaa69d;
        text-align: center;
        margin-top: 24px;
        font-size: 13px;
    }

    .alert {
        border-radius: 10px;
    }

    @media (max-width: 480px) {
        .register-card {
            padding: 27px 22px;
        }

        .brand {
            font-size: 24px;
        }
    }
</style>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>
<body>

<div class="register-card">

    <div class="brand">Expense Tracker</div>

    <p class="subtitle">
        Create your account and manage your money.
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($flash): ?>
        <div class="alert alert-success">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= e(generateCsrfToken()) ?>"
        >

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input
                type="text"
                name="full_name"
                class="form-control"
                placeholder="Enter your full name"
                value="<?= e($fullName) ?>"
                maxlength="150"
                autocomplete="name"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="example@email.com"
                value="<?= e($email) ?>"
                maxlength="190"
                autocomplete="email"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Preferred Currency</label>

            <select name="currency" class="form-select" required>
                <?php foreach ($currencyList as $item): ?>
                    <option
                        value="<?= e($item['code']) ?>"
                        <?= $currency === $item['code'] ? 'selected' : '' ?>
                    >
                        <?= e($item['code']) ?> -
                        <?= e($item['name']) ?>
                        (<?= e($item['symbol']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Minimum 8 characters"
                autocomplete="new-password"
                required
            >
        </div>

        <div class="mb-4">
            <label class="form-label">Confirm Password</label>
            <input
                type="password"
                name="confirm_password"
                class="form-control"
                placeholder="Confirm your password"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit" class="btn-register">
            Create Account
        </button>

    </form>

    <p class="footer-text">
        Already have an account?
        <a href="<?= e(BASE_URL) ?>/auth/login.php" class="login-link">
            Sign In
        </a>
    </p>

</div>

</body>
</html>
