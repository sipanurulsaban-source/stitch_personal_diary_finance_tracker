<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/../komponen/auth.php';
requireLoginJson();

$currentUser = userLogin();
$userId = (int) $currentUser['id'];
$month = trim((string) ($_GET['bulan'] ?? date('Y-m')));

function streakFromDates(array $dates): int
{
    $dates = array_values(array_unique(array_filter($dates)));
    sort($dates);
    $highest = 0;
    $current = 0;
    $previous = null;
    foreach ($dates as $date) {
        $timestamp = strtotime($date . ' 00:00:00');
        if ($previous !== null && $timestamp - $previous === 86400) {
            $current++;
        } else {
            $current = 1;
        }
        if ($current > $highest) {
            $highest = $current;
        }
        $previous = $timestamp;
    }
    return $highest;
}

function currentStreak(array $dates): int
{
    $set = array_fill_keys(array_values(array_unique($dates)), true);
    $cursor = new DateTimeImmutable('today');
    $streak = 0;
    while (isset($set[$cursor->format('Y-m-d')])) {
        $streak++;
        $cursor = $cursor->modify('-1 day');
    }
    return $streak;
}

try {
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Format bulan tidak valid.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $habits = $pdo->prepare(
        'SELECT id, nama, aktif FROM habits WHERE user_id = ? ORDER BY id ASC'
    );
    $habits->execute([$userId]);
    $habitRows = $habits->fetchAll();

    $monthStart = $month . '-01';
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    $today = date('Y-m-d');
    $daysInMonth = (int) date('t', strtotime($monthStart));
    $consistencyDays = $monthEnd >= $today && $monthStart <= $today
        ? (int) date('j', strtotime($today))
        : $daysInMonth;
    if ($consistencyDays < 1) {
        $consistencyDays = $daysInMonth;
    }

    $habitDetails = [];
    $highestOverall = 0;
    $totalCompletions = 0;
    foreach ($habitRows as $habit) {
        $logs = $pdo->prepare(
            'SELECT tanggal FROM habit_logs
             WHERE user_id = ? AND habit_id = ? AND tanggal >= ? AND tanggal <= ?
             ORDER BY tanggal ASC'
        );
        $logs->execute([$userId, (int) $habit['id'], $monthStart, $monthEnd]);
        $dates = array_column($logs->fetchAll(), 'tanggal');
        $monthHighest = streakFromDates($dates);
        $highestOverall = max($highestOverall, $monthHighest);
        $totalCompletions += count($dates);

        $allLogs = $pdo->prepare(
            'SELECT tanggal FROM habit_logs
             WHERE user_id = ? AND habit_id = ? ORDER BY tanggal ASC'
        );
        $allLogs->execute([$userId, (int) $habit['id']]);
        $allDates = array_column($allLogs->fetchAll(), 'tanggal');

        $habitDetails[] = [
            'id' => (int) $habit['id'],
            'nama' => $habit['nama'],
            'aktif' => (int) $habit['aktif'],
            'completed_count' => count($dates),
            'streak_highest' => $monthHighest,
            'streak_current' => currentStreak($allDates),
            'dates' => $dates,
        ];
    }

    $activeHabits = count(array_filter($habitRows, function (array $habit): bool {
        return (int) $habit['aktif'] === 1;
    }));
    $consistencyDenominator = $activeHabits * $consistencyDays;
    $consistency = $consistencyDenominator > 0
        ? round($totalCompletions / $consistencyDenominator * 100)
        : 0;

    $todoStatement = $pdo->prepare(
        'SELECT id, tugas, status, tanggal, created_at
         FROM todos
         WHERE user_id = ? AND tanggal >= ? AND tanggal <= ?
         ORDER BY tanggal DESC, id DESC'
    );
    $todoStatement->execute([$userId, $monthStart, $monthEnd]);
    $todos = $todoStatement->fetchAll();
    $todoCompleted = count(array_filter($todos, function (array $todo): bool {
        return (int) $todo['status'] === 1;
    }));

    echo json_encode([
        'success' => true,
        'summary' => [
            'active_habits' => $activeHabits,
            'highest_streak' => $highestOverall,
            'consistency' => $consistency,
            'todo_completed' => $todoCompleted,
        ],
        'habits' => $habitDetails,
        'todos' => $todos,
        'month' => [
            'value' => $month,
            'start' => $monthStart,
            'end' => $monthEnd,
            'days' => $daysInMonth,
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
