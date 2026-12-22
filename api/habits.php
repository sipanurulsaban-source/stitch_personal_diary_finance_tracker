<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/../komponen/auth.php';
requireLoginJson();

$currentUser = userLogin();
$userId = (int) $currentUser['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function readJsonBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

try {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS habits (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            nama VARCHAR(100) NOT NULL,
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_habits_user_id (user_id),
            CONSTRAINT fk_habits_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS habit_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            habit_id INT UNSIGNED NOT NULL,
            tanggal DATE NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_habit_day (habit_id, tanggal),
            INDEX idx_habit_logs_user_date (user_id, tanggal),
            CONSTRAINT fk_habit_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_habit_logs_habit FOREIGN KEY (habit_id) REFERENCES habits(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $count = $pdo->prepare('SELECT COUNT(*) FROM habits WHERE user_id = ?');
    $count->execute([$userId]);
    if ((int) $count->fetchColumn() === 0) {
        $seed = $pdo->prepare('INSERT INTO habits (user_id, nama) VALUES (?, ?)');
        $seed->execute([$userId, 'Minum air']);
        $seed->execute([$userId, 'Membaca']);
    }

    if ($method === 'GET') {
        $tanggal = trim((string) ($_GET['tanggal'] ?? date('Y-m-d')));
        $statement = $pdo->prepare(
            'SELECT h.id, h.nama, h.aktif,
                    EXISTS(
                        SELECT 1 FROM habit_logs hl
                        WHERE hl.habit_id = h.id AND hl.user_id = ? AND hl.tanggal = ?
                    ) AS completed
             FROM habits h
             WHERE h.user_id = ?
             ORDER BY h.id ASC'
        );
        $statement->execute([$userId, $tanggal, $userId]);
        echo json_encode(['success' => true, 'data' => $statement->fetchAll()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $body = readJsonBody();

    if ($method === 'POST') {
        if (isset($body['tanggal']) && isset($body['habit_id'])) {
            $habitId = (int) $body['habit_id'];
            $tanggal = (string) $body['tanggal'];
            $completed = (bool) ($body['completed'] ?? false);
            $owner = $pdo->prepare('SELECT id FROM habits WHERE id = ? AND user_id = ?');
            $owner->execute([$habitId, $userId]);
            if (!$owner->fetch()) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Habit tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if ($completed) {
                $log = $pdo->prepare(
                    'INSERT IGNORE INTO habit_logs (user_id, habit_id, tanggal) VALUES (?, ?, ?)'
                );
                $log->execute([$userId, $habitId, $tanggal]);
            } else {
                $log = $pdo->prepare(
                    'DELETE FROM habit_logs WHERE user_id = ? AND habit_id = ? AND tanggal = ?'
                );
                $log->execute([$userId, $habitId, $tanggal]);
            }
            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $nama = trim((string) ($body['nama'] ?? ''));
        if ($nama === '' || strlen($nama) > 100) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Nama habit tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare('INSERT INTO habits (user_id, nama) VALUES (?, ?)');
        $statement->execute([$userId, $nama]);
        echo json_encode(['success' => true, 'id' => (int) $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT') {
        $id = (int) ($body['id'] ?? 0);
        $nama = trim((string) ($body['nama'] ?? ''));
        if ($id < 1 || $nama === '' || strlen($nama) > 100) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Nama habit tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare('UPDATE habits SET nama = ? WHERE id = ? AND user_id = ?');
        $statement->execute([$nama, $id, $userId]);
        if ($statement->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Habit tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int) ($body['id'] ?? 0);
        $statement = $pdo->prepare('DELETE FROM habits WHERE id = ? AND user_id = ?');
        $statement->execute([$id, $userId]);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak didukung.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
