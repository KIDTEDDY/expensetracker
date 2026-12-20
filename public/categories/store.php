
<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/categories/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('danger', 'Invalid security token. Please try again.');
    redirect(BASE_URL . '/categories/create.php');
}

$userId = $_SESSION['user_id'];

$name = trim($_POST['name'] ?? '');
$type = $_POST['category_type'] ?? '';
$color = $_POST['color'] ?? '#64748b';
$icon = trim($_POST['icon'] ?? 'circle');

$errors = [];

if ($name === '' || mb_strlen($name) > 100) {
    $errors[] = 'Category name is required and must not exceed 100 characters.';
}

if (!in_array($type, ['income', 'expense'], true)) {
    $errors[] = 'Please select a valid category type.';
}

if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
    $errors[] = 'Please select a valid color.';
}

if ($icon === '' || mb_strlen($icon) > 50) {
    $icon = 'circle';
}

if (!empty($errors)) {
    setFlashMessage('danger', implode(' ', $errors));
    redirect(BASE_URL . '/categories/create.php');
}

try {

    $stmt = $pdo->prepare("
        INSERT INTO categories
            (user_id, name, category_type, color, icon)
        VALUES
            (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $userId,
        $name,
        $type,
        $color,
        $icon
    ]);

    setFlashMessage('success', 'Category created successfully!');

    redirect(BASE_URL . '/categories/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    if ($e->getCode() === '23000') {
        setFlashMessage('danger', 'A category with this name and type already exists.');
    } else {
        setFlashMessage('danger', 'Unable to create category. Please try again.');
    }

    redirect(BASE_URL . '/categories/create.php');
}
