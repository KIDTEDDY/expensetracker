
<?php

// Redirect to another page
function redirect($url)
{
    header("Location: " . $url);
    exit;
}

// Escape output against XSS
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Generate CSRF token
function generateCsrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verifyCsrfToken($token)
{
    return isset($_SESSION['csrf_token']) &&
        is_string($token) &&
        hash_equals($_SESSION['csrf_token'], $token);
}

// Display flash message
function setFlashMessage($type, $message)
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Retrieve flash message
function getFlashMessage()
{
    if (!isset($_SESSION['flash_message'])) {
        return null;
    }

    $message = $_SESSION['flash_message'];

    unset($_SESSION['flash_message']);

    return $message;
}
/**
 * Create an in-app notification.
 */
function createNotification(
    PDO $pdo,
    int $userId,
    string $title,
    string $message,
    string $type = 'info',
    ?int $relatedId = null
): bool {

    $allowedTypes = ['info', 'success', 'warning', 'danger'];

    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    $stmt = $pdo->prepare("
        INSERT INTO notifications (
            user_id,
            title,
            message,
            notification_type,
            related_id
        ) VALUES (?, ?, ?, ?, ?)
    ");

    return $stmt->execute([
        $userId,
        $title,
        $message,
        $type,
        $relatedId
    ]);
}


/**
 * Count unread notifications for a user.
 */
function getUnreadNotificationCount(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM notifications
        WHERE user_id = ?
          AND is_read = 0
    ");

    $stmt->execute([$userId]);

    return (int) $stmt->fetchColumn();
}
