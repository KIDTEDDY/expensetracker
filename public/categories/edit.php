<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = $_SESSION['user_id'];

$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId <= 0) {
    setFlashMessage('danger', 'Invalid category ID.');
    redirect(BASE_URL . '/categories/index.php');
}

$stmt = $pdo->prepare("
    SELECT id, name, category_type, color, icon
    FROM categories
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$categoryId, $userId]);

$category = $stmt->fetch();

if (!$category) {
    setFlashMessage('danger', 'Category not found.');
    redirect(BASE_URL . '/categories/index.php');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Category | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">


<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .category-form {
        max-width: 550px;
        margin: 60px auto;
        padding: 30px;
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        transition: border-color 0.25s ease;
    }

    .category-form:hover {
        border-color: #d6b36a;
    }

    .category-form h3,
    .category-form h4,
    .category-form h5 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .category-form label {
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

    .category-form input[type="color"] {
        min-height: 48px;
        padding: 5px;
        cursor: pointer;
    }

    .form-text {
        color: #aaa69d;
    }

    .category-form .btn-primary,
    .category-form .btn-warning {
        background: linear-gradient(135deg, #d6b36a, #f0d99d);
        color: #17191d;
        border: none;
        border-radius: 9px;
        padding: 11px 20px;
        font-weight: 700;
    }

    .category-form .btn-primary:hover,
    .category-form .btn-warning:hover {
        background: #f5dfaa;
        color: #17191d;
    }

    .category-form .btn-outline-light {
        color: #f5f2eb;
        border-color: #77736a;
        border-radius: 9px;
    }

    .category-form .btn-outline-light:hover {
        background: #d6b36a;
        color: #17191d;
        border-color: #d6b36a;
    }

    .alert {
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .category-form {
            margin: 25px 12px;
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

    <div class="category-form">

        <h2 class="mb-2">Edit Category</h2>

        <p class="text-secondary mb-4">
            Update your category information.
        </p>

        <form action="<?= BASE_URL ?>/categories/update.php"
              method="POST">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= e(generateCsrfToken()) ?>">

            <input type="hidden"
                   name="category_id"
                   value="<?= (int) $category['id'] ?>">

            <div class="mb-3">

                <label class="form-label">Category Name</label>

                <input type="text"
                       name="name"
                       class="form-control"
                       maxlength="100"
                       value="<?= e($category['name']) ?>"
                       required>

            </div>

            <div class="mb-3">

                <label class="form-label">Category Type</label>

                <select name="category_type"
                        class="form-select"
                        required>

                    <option value="expense"
                        <?= $category['category_type'] === 'expense' ? 'selected' : '' ?>>
                        Expense
                    </option>

                    <option value="income"
                        <?= $category['category_type'] === 'income' ? 'selected' : '' ?>>
                        Income
                    </option>

                </select>

            </div>

            <div class="mb-3">

                <label class="form-label">Category Color</label>

                <input type="color"
                       name="color"
                       class="form-control form-control-color"
                       value="<?= e($category['color']) ?>">

            </div>

            <div class="mb-4">

                <label class="form-label">Icon Name</label>

                <input type="text"
                       name="icon"
                       class="form-control"
                       maxlength="50"
                       value="<?= e($category['icon']) ?>">

            </div>

            <button type="submit" class="btn btn-light w-100">
                Update Category
            </button>

            <a href="<?= BASE_URL ?>/categories/index.php"
               class="btn btn-outline-secondary w-100 mt-2">
                Cancel
            </a>

        </form>

    </div>

</div>

</body>
</html>
