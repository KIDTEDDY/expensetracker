
<?php

require_once __DIR__ . '/../../app/middleware/auth_check.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/categories/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlashMessage('danger', 'Invalid security token.');
    redirect(BASE_URL . '/categories/index.php');
}

$userId = $_SESSION['user_id'];

$categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId <= 0) {
    setFlashMessage('danger', 'Invalid category ID.');
    redirect(BASE_URL . '/categories/index.php');
}

try {

    $stmt = $pdo->prepare("
        DELETE FROM categories
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$categoryId, $userId]);

    if ($stmt->rowCount() > 0) {
        setFlashMessage('success', 'Category deleted successfully!');
    } else {
        setFlashMessage('warning', 'Category not found.');
    }

    redirect(BASE_URL . '/categories/index.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    setFlashMessage(
        'danger',
        'This category cannot be deleted because it is being used by a transaction or budget.'
    );

    redirect(BASE_URL . '/categories/index.php');
}
