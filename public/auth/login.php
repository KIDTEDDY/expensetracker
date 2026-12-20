<?php

require_once __DIR__ . '/../../app/config/config.php';
require_once __DIR__ . '/../../app/middleware/auth_check.php';
require_once __DIR__ . '/../../app/models/User.php';

guestOnly();

$userModel = new User($pdo);

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid request. Please refresh the page.';
    } else {

        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email and password.';
        } else {

            $user = $userModel->login($email, $password);

            if ($user) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_currency'] = $user['preferred_currency'];

                redirect(BASE_URL . '/dashboard/index.php');

            } else {
                $error = 'Incorrect email or password.';
            }
        }
    }
}

$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sign In | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    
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
        padding: 20px;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .login-card {
        width: 100%;
        max-width: 440px;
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

    .form-control {
        background: #151619;
        color: #f5f2eb;
        border: 1px solid #41434a;
        border-radius: 10px;
        padding: 13px;
        transition: all 0.2s ease;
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

    .btn-login {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        color: #17191d;
        border: none;
        padding: 13px;
        font-weight: 800;
        width: 100%;
        border-radius: 10px;
        transition: all 0.25s ease;
    }

    .btn-login:hover {
        background: #f5dfaa;
        color: #17191d;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(214,179,106,0.18);
    }

    .register-link {
        color: #d6b36a;
        text-decoration: none;
        font-weight: 700;
    }

    .register-link:hover {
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
        .login-card {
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

<div class="login-card">

    <div class="brand">Expense Tracker</div>

    <p class="subtitle">
        Welcome back! Sign in to manage your finances.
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

        <input type="hidden"
               name="csrf_token"
               value="<?= e(generateCsrfToken()) ?>">

        <div class="mb-3">
            <label class="form-label">Email Address</label>

            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="example@email.com"
                value="<?= e($email) ?>"
                autocomplete="email"
                required>
        </div>

        <div class="mb-4">
            <label class="form-label">Password</label>

            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Enter your password"
                autocomplete="current-password"
                required>
        </div>

        <button type="submit" class="btn-login">
            Sign In
        </button>

    </form>

    <p class="footer-text">
        Don't have an account?
        <a href="<?= e(BASE_URL) ?>/auth/register.php"
           class="register-link">Create Account</a>
    </p>

</div>

</body>
</html>
