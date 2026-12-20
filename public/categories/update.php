
<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/categories/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('danger', 'Invalid security token. Please try again.');
    redirect(BASE_URL . '/categories/index.php');
}

$userId = $_SESSION['user_id'];

$categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
$name = trim($_POST['name'] ?? '');
$type = $_POST['category_type'] ?? '';
$color = $_POST['color'] ?? '#64748b';
$icon = trim($_POST['icon'] ?? 'circle');

if (!$categoryId || $categoryId <= 0) {
    setFlashMessage('danger', 'Invalid category ID.');
    redirect(BASE_URL . '/categories/index.php');
}

if ($name === '' || mb_strlen($name) > 100) {
    setFlashMessage('danger', 'Category name is required and must not exceed 100 characters.');
    redirect(BASE_URL . '/categories/edit.php?id=' . $categoryId);
}

if (!in_array($type, ['income', 'expense'], true)) {
    setFlashMessage('danger', 'Invalid category type.');
    redirect(BASE_URL . '/categories/edit.php?id=' . $categoryId);
}

if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
    setFlashMessage('danger', 'Invalid category color.');
    redirect(BASE_URL . '/categories/edit.php?id=' . $categoryId);
}

if ($icon === '' || mb_strlen($icon) > 50) {
    $icon = 'circle';
}

try {

    $stmt = $pdo->prepare("
        UPDATE categories
        SET name = ?,
            category_type = ?,
            color = ?,
            icon = ?
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([
        $name,
        $type,
        $color,
        $icon,
        $categoryId,
        $userId
    ]);

    setFlashMessage('success', 'Category updated successfully!');

    redirect(BASE_URL . '/categories/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    if ($e->getCode() === '23000') {
        setFlashMessage('danger', 'A category with this name and type already exists.');
    } else {
        setFlashMessage('danger', 'Unable to update category.');
    }

    redirect(BASE_URL . '/categories/edit.php?id=' . $categoryId);
}
