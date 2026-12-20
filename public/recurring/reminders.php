
<?php

// This script must only run from the command line.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../app/config/config.php';

$today = new DateTimeImmutable(date('Y-m-d'));
$reminderLimit = $today->modify('+3 days')->format('Y-m-d');

$generated = 0;

try {

    // Find active schedules due within the next 3 days.
    $stmt = $pdo->prepare("
        SELECT
            id,
            user_id,
            transaction_type,
            amount,
            currency_code,
            description,
            frequency,
            next_due_date,
            end_date
        FROM recurring_transactions
        WHERE is_active = 1
          AND next_due_date >= ?
          AND next_due_date <= ?
          AND (end_date IS NULL OR end_date >= ?)
        ORDER BY next_due_date ASC
    ");

    $stmt->execute([
        $today->format('Y-m-d'),
        $reminderLimit,
        $today->format('Y-m-d')
    ]);

    $schedules = $stmt->fetchAll();

    foreach ($schedules as $schedule) {

        $pdo->beginTransaction();

        try {

            // Lock the schedule while creating its reminder.
            $lock = $pdo->prepare("
                SELECT id
                FROM recurring_transactions
                WHERE id = ?
                  AND user_id = ?
                  AND is_active = 1
                FOR UPDATE
            ");

            $lock->execute([
                $schedule['id'],
                $schedule['user_id']
            ]);

            if (!$lock->fetch()) {
                $pdo->commit();
                continue;
            }

            // Check whether this reminder already exists.
            $check = $pdo->prepare("
                SELECT id
                FROM recurring_reminder_logs
                WHERE recurring_transaction_id = ?
                  AND reminder_date = ?
            ");

            $check->execute([
                $schedule['id'],
                $schedule['next_due_date']
            ]);

            if ($check->fetch()) {
                $pdo->commit();
                continue;
            }

            $type = ucfirst($schedule['transaction_type']);

            $title = 'Upcoming recurring ' . $schedule['transaction_type'];

            $description = !empty($schedule['description'])
                ? $schedule['description']
                : 'Recurring ' . strtolower($type);

            $dueDate = date(
                'M d, Y',
                strtotime($schedule['next_due_date'])
            );

            $message = $description
                . ' of '
                . $schedule['currency_code']
                . ' '
                . number_format((float) $schedule['amount'], 2)
                . ' is scheduled for '
                . $dueDate
                . '.';

            $daysRemaining = (int) $today->diff(
                new DateTimeImmutable($schedule['next_due_date'])
            )->format('%r%a');

            $notificationType = $daysRemaining === 0
                ? 'warning'
                : 'info';

            // Create the notification.
            $notification = $pdo->prepare("
                INSERT INTO notifications (
                    user_id,
                    title,
                    message,
                    notification_type
                ) VALUES (?, ?, ?, ?)
            ");

            $notification->execute([
                $schedule['user_id'],
                $title,
                $message,
                $notificationType
            ]);

            $notificationId = (int) $pdo->lastInsertId();

            // Record that this reminder was generated.
            $log = $pdo->prepare("
                INSERT INTO recurring_reminder_logs (
                    recurring_transaction_id,
                    reminder_date,
                    notification_id
                ) VALUES (?, ?, ?)
            ");

            $log->execute([
                $schedule['id'],
                $schedule['next_due_date'],
                $notificationId
            ]);

            $pdo->commit();

            $generated++;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'Recurring reminder error for schedule '
                . $schedule['id']
                . ': '
                . $e->getMessage()
            );
        }
    }

    echo "Reminder processing completed.\n";
    echo "Notifications generated: " . $generated . "\n";

} catch (Throwable $e) {

    error_log('Recurring reminder processor error: ' . $e->getMessage());

    echo "Reminder processing failed. Check the application error log.\n";

    exit(1);
}
