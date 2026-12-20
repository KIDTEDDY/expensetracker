<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT
        id,
        name,
        category_type,
        color,
        icon,
        created_at
    FROM categories
    WHERE user_id = ?
    ORDER BY category_type ASC, name ASC
");

$stmt->execute([$userId]);
$categories = $stmt->fetchAll();

$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Categories | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= BASE_URL ?>/assets/css/dashboard.css">

  
<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .category-container {
        max-width: 1100px;
        margin: 40px auto;
        padding: 25px;
    }

    .category-card {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 18px;
        transition: all 0.25s ease;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.18);
    }

    .category-card:hover {
        border-color: #d6b36a;
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.3);
    }

    .category-color {
        display: inline-block;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        margin-right: 10px;
        border: 2px solid rgba(255,255,255,0.2);
        vertical-align: middle;
    }

    .category-type {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        color: #d6b36a;
    }

    .category-card h5,
    .category-card h4 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .category-card p {
        color: #aaa69d;
    }

    .category-card .btn-warning,
    .category-card .btn-primary {
        background: #d6b36a;
        border-color: #d6b36a;
        color: #17191d;
        font-weight: 600;
    }

    .category-card .btn-warning:hover,
    .category-card .btn-primary:hover {
        background: #f0d99d;
        border-color: #f0d99d;
    }

    .category-card .btn-outline-light {
        border-color: #77736a;
        color: #f5f2eb;
    }

    .category-card .btn-outline-light:hover {
        background: #d6b36a;
        border-color: #d6b36a;
        color: #17191d;
    }

    .category-card .btn-outline-danger {
        border-color: #dc6868;
        color: #dc6868;
    }

    .category-card .btn-outline-danger:hover {
        background: #dc6868;
        color: #fff;
    }

    .category-container .btn-add {
        background: #d6b36a;
        color: #17191d;
        border: none;
        border-radius: 9px;
        padding: 11px 20px;
        font-weight: 700;
        text-decoration: none;
    }

    .category-container .btn-add:hover {
        background: #f0d99d;
    }

    .category-container .table,
    .category-container table {
        color: #f5f2eb;
    }

    .category-container .table th {
        color: #d6b36a;
        border-bottom-color: #44464b;
    }

    .category-container .table td {
        border-color: #34363b;
    }

    @media (max-width: 768px) {
        .category-container {
            margin: 15px auto;
            padding: 15px;
        }

        .category-card {
            padding: 17px;
        }
    }
</style>

    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="container category-container">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2>My Categories</h2>
            <p class="text-secondary">
                Manage your income and expense categories.
            </p>
        </div>

        <a href="<?= BASE_URL ?>/categories/create.php"
           class="btn btn-light">
            + Add Category
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($categories)): ?>

        <div class="category-card text-center">
            <h5>No categories found</h5>
            <p class="text-secondary">
                Create your first category.
            </p>
        </div>

    <?php else: ?>

        <div class="row">

            <?php foreach ($categories as $category): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="category-card">

                        <div class="d-flex justify-content-between">

                            <h5>
                                <span class="category-color"
                                      style="background-color: <?= e($category['color']) ?>"></span>

                                <?= e($category['name']) ?>
                            </h5>

                            <span class="category-type">
                                <?= e($category['category_type']) ?>
                            </span>

                        </div>

                        <div class="mt-3">

                            <a href="<?= BASE_URL ?>/categories/edit.php?id=<?= (int) $category['id'] ?>"
                               class="btn btn-sm btn-outline-light">
                                Edit
                            </a>

                            <form action="<?= BASE_URL ?>/categories/delete.php"
                                  method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Delete this category?');">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e(generateCsrfToken()) ?>">

                                <input type="hidden"
                                       name="category_id"
                                       value="<?= (int) $category['id'] ?>">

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

    <a class="back-link" href="<?= BASE_URL ?>/dashboard/index.php"
       class="btn btn-outline-secondary mt-3">
        Back to Dashboard
    </a>

</div>

</body>
</html>
