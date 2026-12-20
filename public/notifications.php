<?php

require_once __DIR__ . '/../app/middleware/auth_check.php';

requireLogin();

$userId = (int) $_SESSION['user_id'];

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));

// Get total notifications
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ?
");

$stmt->execute([$userId]);
$totalNotifications = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalNotifications / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Get notifications
$stmt = $pdo->prepare("
    SELECT *
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC, id DESC
    LIMIT $perPage OFFSET $offset
");

$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$unreadCount = getUnreadNotificationCount($pdo, $userId);

$flash = getFlashMessage();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifications | Expense Tracker</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">


<style>
    body {
        background: #101114;
        color: #f5f2eb;
        font-family: 'Inter', 'Segoe UI', sans-serif;
    }

    .container {
        margin-top: 40px;
        margin-bottom: 40px;
        max-width: 1000px;
    }

    .notification-card {
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 15px;
        padding: 23px;
        margin-bottom: 18px;
        transition: all 0.25s ease;
        box-shadow: 0 7px 22px rgba(0, 0, 0, 0.16);
    }

    .notification-card:hover {
        border-color: #d6b36a;
        transform: translateY(-2px);
    }

    .notification-card.unread {
        border-left: 4px solid #d6b36a;
        background: #22211d;
    }

    .notification-card h5,
    .notification-card h4 {
        color: #f5f2eb;
        font-weight: 600;
    }

    .notification-card p {
        color: #c5c0b6;
        margin-bottom: 10px;
        line-height: 1.6;
    }

    .notification-card small {
        color: #99948a;
    }

    .notification-card .badge {
        background: rgba(214, 179, 106, 0.15);
        color: #d6b36a;
        border: 1px solid rgba(214, 179, 106, 0.3);
        padding: 6px 10px;
    }

    .empty-state {
        text-align: center;
        padding: 55px 20px;
        color: #aaa69d;
        background: #1c1e22;
        border: 1px solid #34363b;
        border-radius: 15px;
    }

    .empty-state h4 {
        color: #d6b36a;
    }

    .pagination .page-link {
        background: #1c1e22;
        color: #f5f2eb;
        border-color: #34363b;
    }

    .pagination .page-link:hover {
        background: #d6b36a;
        color: #17191d;
        border-color: #d6b36a;
    }

    .pagination .active .page-link {
        background: #d6b36a;
        border-color: #d6b36a;
        color: #17191d;
        font-weight: 700;
    }

    .btn-outline-light {
        border-color: #77736a;
        color: #f5f2eb;
    }

    .btn-outline-light:hover {
        background: #d6b36a;
        border-color: #d6b36a;
        color: #17191d;
    }

    .btn-outline-danger {
        border-color: #dc6868;
        color: #dc6868;
    }

    .btn-outline-danger:hover {
        background: #dc6868;
        color: #fff;
    }

    @media (max-width: 768px) {
        .container {
            margin-top: 20px;
            padding-left: 15px;
            padding-right: 15px;
        }

        .notification-card {
            padding: 17px;
        }
    }
    .btn-outline-warning {
    background: transparent !important;
    color: #d6b36a !important;
    border: 1px solid #d6b36a !important;
}

.btn-outline-warning:hover {
    background: #d6b36a !important;
    color: #17191d !important;
}
</style>


    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/luxury-buttons.css?v=1">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/typography.css?v=1">
    <link rel="icon" type="image/x-icon" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.ico">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/expense-tracker-favicon.png">
</head>

<body>

<div class="container">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>

            <h2>Notifications</h2>

            <p class="text-secondary mb-0">
                You have <?= number_format($unreadCount) ?> unread notifications.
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


    <?php if (empty($notifications)): ?>

        <div class="empty-state">

            <h5>No notifications yet</h5>

            <p class="mb-0">
                Important updates will appear here.
            </p>

        </div>

    <?php else: ?>

        <?php foreach ($notifications as $notification): ?>

            <div class="notification-card <?= !$notification['is_read'] ? 'unread' : '' ?>">

                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                    <div>

                        <h5>

                            <?= e($notification['title']) ?>

                            <?php if (!$notification['is_read']): ?>

                                <span class="badge bg-info">
                                    New
                                </span>

                            <?php endif; ?>

                        </h5>

                        <p><?= e($notification['message']) ?></p>

                        <small>
                            <?= e(date('M d, Y h:i A', strtotime($notification['created_at']))) ?>
                        </small>

                    </div>


                    <div class="d-flex gap-2">

                        <?php if (!$notification['is_read']): ?>

                            <form action="<?= BASE_URL ?>/notifications/mark-read.php"
                                  method="POST">

                                <input type="hidden"
                                       name="csrf_token"
                                       value="<?= e(generateCsrfToken()) ?>">

                                <input type="hidden"
                                       name="id"
                                       value="<?= (int) $notification['id'] ?>">

                                <button type="submit"
                                        class="btn btn-sm btn-outline-warning">

                                    Mark Read

                                </button>

                            </form>

                        <?php endif; ?>


                        <form action="<?= BASE_URL ?>/notifications/delete.php"
                              method="POST"
                              onsubmit="return confirm('Delete this notification?');">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e(generateCsrfToken()) ?>">

                            <input type="hidden"
                                   name="id"
                                   value="<?= (int) $notification['id'] ?>">

                            <button type="submit"
                                    class="btn btn-sm btn-outline-danger">

                                Delete

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>


        <?php if ($totalPages > 1): ?>

            <nav class="mt-4">

                <ul class="pagination justify-content-center">

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>

                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">

                            <a class="page-link"
                               href="?page=<?= $i ?>">

                                <?= $i ?>

                            </a>

                        </li>

                    <?php endfor; ?>

                </ul>

            </nav>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
