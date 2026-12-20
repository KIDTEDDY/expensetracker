
<?php

// Allow execution only through CLI.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../app/config/config.php';

$today = date('Y-m-d');

$generated = 0;

$thresholds = [80, 100, 101];

try {

    // Find budgets that are currently active.
    $stmt = $pdo->prepare("
        SELECT
            id,
            user_id,
            category_id,
            amount,
            currency_code,
            start_date,
            end_date
        FROM budgets
        WHERE start_date <= ?
          AND end_date >= ?
        ORDER BY id ASC
    ");

    $stmt->execute([$today, $today]);

    $budgets = $stmt->fetchAll();

    foreach ($budgets as $budget) {

        $pdo->beginTransaction();

        try {

            // Lock the budget while processing its notifications.
            $lock = $pdo->prepare("
                SELECT id
                FROM budgets
                WHERE id = ?
                  AND user_id = ?
                FOR UPDATE
            ");

            $lock->execute([
                $budget['id'],
                $budget['user_id']
            ]);

            if (!$lock->fetch()) {
                $pdo->commit();
                continue;
            }

            // Calculate total expenses for this budget.
            $expenseQuery = $pdo->prepare("
                SELECT COALESCE(SUM(amount), 0)
                FROM transactions
                WHERE user_id = ?
                  AND transaction_type = 'expense'
                  AND currency_code = ?
                  AND transaction_date BETWEEN ? AND ?
                  AND (
                      ? IS NULL
                      OR category_id = ?
                  )
            ");

            $expenseQuery->execute([
                $budget['user_id'],
                $budget['currency_code'],
                $budget['start_date'],
                $today,
                $budget['category_id'],
                $budget['category_id']
            ]);

            $totalSpent = (float) $expenseQuery->fetchColumn();

            $budgetAmount = (float) $budget['amount'];

            if ($budgetAmount <= 0) {
                $pdo->commit();
                continue;
            }

            $percentage = ($totalSpent / $budgetAmount) * 100;

            // Check each notification threshold.
            foreach ($thresholds as $threshold) {

                if ($percentage < $threshold) {
                    continue;
                }

                // Prevent duplicate alerts.
                $check = $pdo->prepare("
                    SELECT id
                    FROM budget_notification_logs
                    WHERE budget_id = ?
                      AND threshold_percent = ?
                ");

                $check->execute([
                    $budget['id'],
                    $threshold
                ]);

                if ($check->fetch()) {
                    continue;
                }

                // Prepare notification content.
                if ($threshold === 80) {

                    $title = 'Budget Alert: 80% Used';

                    $message = 'You have used '
                        . number_format($percentage, 1)
                        . '% of your '
                        . $budget['currency_code']
                        . ' '
                        . number_format($budgetAmount, 2)
                        . ' budget. Consider reducing your spending.';

                    $type = 'warning';

                } elseif ($threshold === 100) {

                    $title = 'Budget Limit Reached';

                    $message = 'You have reached or exceeded your '
                        . $budget['currency_code']
                        . ' '
                        . number_format($budgetAmount, 2)
                        . ' budget.';

                    $type = 'danger';

                } else {

                    $title = 'Budget Exceeded';

                    $message = 'Your spending has exceeded your budget. '
                        . 'You have spent '
                        . $budget['currency_code']
                        . ' '
                        . number_format($totalSpent, 2)
                        . ' against a budget of '
                        . $budget['currency_code']
                        . ' '
                        . number_format($budgetAmount, 2)
                        . '.';

                    $type = 'danger';
                }

                // Create notification.
                $notification = $pdo->prepare("
                    INSERT INTO notifications (
                        user_id,
                        title,
                        message,
                        notification_type
                    ) VALUES (?, ?, ?, ?)
                ");

                $notification->execute([
                    $budget['user_id'],
                    $title,
                    $message,
                    $type
                ]);

                $notificationId = (int) $pdo->lastInsertId();

                // Save notification tracking record.
                $log = $pdo->prepare("
                    INSERT INTO budget_notification_logs (
                        budget_id,
                        threshold_percent,
                        notification_id
                    ) VALUES (?, ?, ?)
                ");

                $log->execute([
                    $budget['id'],
                    $threshold,
                    $notificationId
                ]);

                $generated++;
            }

            $pdo->commit();

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Budget notification error for budget '
                . $budget['id']
                . ': '
                . $e->getMessage()
            );
        }
    }

    echo "Budget notification processing completed.\n";
    echo "Notifications generated: " . $generated . "\n";

} catch (Throwable $e) {

    error_log('Budget notification processor error: ' . $e->getMessage());

    echo "Budget notification processing failed.\n";

    exit(1);
}
