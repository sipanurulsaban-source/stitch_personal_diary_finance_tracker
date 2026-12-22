<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/../komponen/auth.php';
requireLoginJson();

$currentUser = userLogin();
$userId = isset($_SESSION['user_id'])
    ? (int) $_SESSION['user_id']
    : (int) $currentUser['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function readJsonBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

function isValidDate(string $value): bool
{
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

try {
    if ($method === 'GET') {
        $tanggal = trim((string) ($_GET['tanggal'] ?? date('Y-m-d')));
        if (!isValidDate($tanggal)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Tanggal tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare(
            'SELECT id, user_id, tugas, status, tanggal, created_at
             FROM todos
             WHERE user_id = ? AND tanggal = ?
             ORDER BY status ASC, id ASC'
        );
        $statement->execute([$userId, $tanggal]);
        $data = $statement->fetchAll();
        $completed = count(array_filter($data, function (array $todo): bool {
            return (int) $todo['status'] === 1;
        }));

        echo json_encode([
            'success' => true,
            'data' => $data,
            'progress' => [
                'completed' => $completed,
                'total' => count($data),
            ],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $body = readJsonBody();

    if ($method === 'POST') {
        $tugas = trim((string) ($body['tugas'] ?? ''));
        $tanggal = trim((string) ($body['tanggal'] ?? date('Y-m-d')));
        if ($tugas === '' || strlen($tugas) > 255 || !isValidDate($tanggal)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Tugas atau tanggal tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare(
            'INSERT INTO todos (user_id, tugas, status, tanggal) VALUES (?, ?, 0, ?)'
        );
        $statement->execute([$userId, $tugas, $tanggal]);
        echo json_encode([
            'success' => true,
            'id' => (int) $pdo->lastInsertId(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT') {
        $id = (int) ($body['id'] ?? 0);
        $status = (int) ($body['status'] ?? -1);
        if ($id < 1 || !in_array($status, [0, 1], true)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Data status tugas tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $exists = $pdo->prepare('SELECT id FROM todos WHERE id = ? AND user_id = ?');
        $exists->execute([$id, $userId]);
        if (!$exists->fetch()) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Tugas tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare(
            'UPDATE todos SET status = ? WHERE id = ? AND user_id = ?'
        );
        $statement->execute([$status, $id, $userId]);
        echo json_encode([
            'success' => true,
            'id' => $id,
            'status' => $status,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int) ($body['id'] ?? 0);
        if ($id < 1) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID tugas tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare(
            'DELETE FROM todos WHERE id = ? AND user_id = ?'
        );
        $statement->execute([$id, $userId]);
        if ($statement->rowCount() === 0) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Tugas tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak didukung.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
