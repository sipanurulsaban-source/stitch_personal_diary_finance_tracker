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
    $diaryColumns = $pdo->query("SHOW COLUMNS FROM diary");
    $existingDiaryColumns = [];
    foreach ($diaryColumns->fetchAll() as $column) {
        $existingDiaryColumns[strtolower((string) $column['Field'])] = true;
    }

    if (!isset($existingDiaryColumns['tags'])) {
        $pdo->exec(
            "ALTER TABLE diary
             ADD COLUMN tags VARCHAR(500) NOT NULL DEFAULT '' AFTER isi"
        );
    }
    if (!isset($existingDiaryColumns['pemantik'])) {
        $pdo->exec(
            "ALTER TABLE diary
             ADD COLUMN pemantik VARCHAR(255) NOT NULL DEFAULT '' AFTER tags"
        );
    }

    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($id > 0) {
            $statement = $pdo->prepare('SELECT * FROM diary WHERE id = ? AND user_id = ?');
            $statement->execute([$id, $userId]);
            $row = $statement->fetch();
            if (!$row) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'Cerita tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            echo json_encode(['success' => true, 'data' => $row], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $statement = $pdo->prepare('SELECT * FROM diary WHERE user_id = ? ORDER BY tanggal DESC, id DESC');
        $statement->execute([$userId]);
        echo json_encode(['success' => true, 'data' => $statement->fetchAll()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $body = readJsonBody();

    if ($method === 'POST') {
        $judul = trim((string) ($body['judul'] ?? ''));
        $tanggal = (string) ($body['tanggal'] ?? '');
        $isi = trim((string) ($body['isi'] ?? ''));
        $tags = trim((string) ($body['tags'] ?? ''));
        $pemantik = trim((string) ($body['pemantik'] ?? ''));
        if ($judul === '' || $tanggal === '' || $isi === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Judul, tanggal, dan isi wajib diisi.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare(
            'INSERT INTO diary (user_id, judul, tanggal, isi, tags, pemantik) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $judul, $tanggal, $isi, $tags, $pemantik]);
        echo json_encode(['success' => true, 'id' => (int) $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT') {
        $id = (int) ($body['id'] ?? 0);
        $judul = trim((string) ($body['judul'] ?? ''));
        $tanggal = (string) ($body['tanggal'] ?? '');
        $isi = trim((string) ($body['isi'] ?? ''));
        $tags = trim((string) ($body['tags'] ?? ''));
        if ($id < 1 || $judul === '' || $tanggal === '' || $isi === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Data cerita tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare(
            'UPDATE diary SET judul = ?, tanggal = ?, isi = ?, tags = ? WHERE id = ? AND user_id = ?'
        );
        $statement->execute([$judul, $tanggal, $isi, $tags, $id, $userId]);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int) ($body['id'] ?? 0);
        if ($id < 1) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'ID cerita tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare('DELETE FROM diary WHERE id = ? AND user_id = ?');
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
