
<?php

// This script must only run from the command line.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Access denied.');
}

require_once __DIR__ . '/../../app/config/config.php';

$today = new DateTimeImmutable(date('Y-m-d'));

function calculateNextDueDate(
    string $startDate,
    string $currentDueDate,
    string $frequency
): string {
    $start = new DateTimeImmutable($startDate);
    $current = new DateTimeImmutable($currentDueDate);

    if ($frequency === 'daily') {
        return $current->modify('+1 day')->format('Y-m-d');
    }

    if ($frequency === 'weekly') {
        return $current->modify('+1 week')->format('Y-m-d');
    }

    if ($frequency === 'monthly') {
        $months = (
            ((int) $current->format('Y') - (int) $start->format('Y')) * 12
        ) + (
            (int) $current->format('n') - (int) $start->format('n')
        ) + 1;

        $targetMonth = $start->modify('first day of this month')
            ->modify('+' . $months . ' months');

        $day = min(
            (int) $start->format('d'),
            (int) $targetMonth->format('t')
        );

        return $targetMonth->setDate(
            (int) $targetMonth->format('Y'),
            (int) $targetMonth->format('n'),
            $day
        )->format('Y-m-d');
    }

    if ($frequency === 'yearly') {
        $year = (int) $current->format('Y') + 1;

        $month = (int) $start->format('n');
        $day = (int) $start->format('d');

        if (!checkdate($month, $day, $year)) {
            $day = 28;
        }

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    throw new InvalidArgumentException('Unsupported frequency.');
}

// Find active recurring schedules.
$stmt = $pdo->prepare("
    SELECT id
    FROM recurring_transactions
    WHERE is_active = 1
      AND next_due_date <= ?
    ORDER BY next_due_date ASC
");

$stmt->execute([$today->format('Y-m-d')]);

$recurringIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

$generatedCount = 0;

foreach ($recurringIds as $recurringId) {

    $pdo->beginTransaction();

    try {

        // Lock this schedule to prevent concurrent processing.
        $stmt = $pdo->prepare("
            SELECT *
            FROM recurring_transactions
            WHERE id = ?
              AND is_active = 1
            FOR UPDATE
        ");

        $stmt->execute([$recurringId]);
        $recurring = $stmt->fetch();

        if (!$recurring) {
            $pdo->commit();
            continue;
        }

        $dueDate = $recurring['next_due_date'];
        $endDate = $recurring['end_date'];

        while (
            $dueDate <= $today->format('Y-m-d') &&
            ($endDate === null || $dueDate <= $endDate)
        ) {

// Create the actual transaction.
$insert = $pdo->prepare("
    INSERT INTO transactions (
        user_id,
        recurring_transaction_id,
        category_id,
        transaction_type,
        amount,
        currency_code,
        description,
        transaction_date
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$insert->execute([
    $recurring['user_id'],
    $recurring['id'],
    $recurring['category_id'],
    $recurring['transaction_type'],
    $recurring['amount'],
    $recurring['currency_code'],
    $recurring['description'],
    $dueDate
]);
            $generatedCount++;

            // Calculate the next occurrence.
            $dueDate = calculateNextDueDate(
                $recurring['start_date'],
                $dueDate,
                $recurring['frequency']
            );
        }

        // Update schedule or deactivate it when its end date is passed.
        if (
            $endDate !== null &&
            $dueDate > $endDate
        ) {
            $update = $pdo->prepare("
                UPDATE recurring_transactions
                SET is_active = 0,
                    last_generated_at = NOW()
                WHERE id = ?
            ");

            $update->execute([$recurringId]);

        } else {

            $update = $pdo->prepare("
                UPDATE recurring_transactions
                SET next_due_date = ?,
                    last_generated_at = NOW()
                WHERE id = ?
            ");

            $update->execute([$dueDate, $recurringId]);
        }

        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Recurring transaction processing failed for ID '
            . $recurringId . ': ' . $e->getMessage()
        );
    }
}

echo "Recurring processing completed.\n";
echo "Transactions generated: " . $generatedCount . "\n";
