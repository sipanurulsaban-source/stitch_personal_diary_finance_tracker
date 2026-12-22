<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/../komponen/auth.php';
requireLoginJson();

$currentUser = userLogin();
$userId = (int) $currentUser['id'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$defaultPrompts = [
    'Hal kecil apa hari ini yang membuatmu tersenyum tanpa sadar?',
    'Apa satu hal yang paling kamu syukuri sebelum hari ini berakhir?',
    'Pelajaran berharga apa yang kamu dapatkan dari obrolan hari ini?',
    'Kalau hari ini adalah satu bab buku, judul apa yang cocok untuknya?',
    'Pencapaian kecil apa yang layak kamu rayakan malam ini?',
    'Apa keputusan hari ini yang paling kamu banggakan?',
    'Siapa yang berhasil membuat harimu terasa lebih ringan?',
    'Apa yang ingin kamu lakukan lebih baik besok?',
    'Momen apa yang paling ingin kamu ingat dari hari ini?',
    'Apa kekhawatiran hari ini yang ternyata tidak sebesar yang kamu bayangkan?',
    'Hal baru apa yang kamu pelajari tentang dirimu sendiri?',
    'Apa satu langkah kecil yang akan kamu ambil menuju tujuanmu?',
];

function readJsonBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

try {
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_tags (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            nama_tag VARCHAR(50) NOT NULL,
            UNIQUE KEY uq_user_tag (user_id, nama_tag),
            INDEX idx_user_tags_user_id (user_id),
            CONSTRAINT fk_user_tags_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS user_prompts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            pertanyaan VARCHAR(255) NOT NULL,
            INDEX idx_user_prompts_user_id (user_id),
            CONSTRAINT fk_user_prompts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $tagCount = $pdo->prepare('SELECT COUNT(*) AS total FROM user_tags WHERE user_id = ?');
    $tagCount->execute([$userId]);
    if ((int) $tagCount->fetch()['total'] === 0) {
        $seed = $pdo->prepare('INSERT INTO user_tags (user_id, nama_tag) VALUES (?, ?)');
        foreach (['#kerja', '#liburan', '#keluarga', '#syukur', '#kesehatan'] as $tag) {
            $seed->execute([$userId, $tag]);
        }
    }

    $body = readJsonBody();
    $type = trim((string) ($body['type'] ?? $_GET['type'] ?? ''));

    if ($method === 'GET') {
        $tagsStatement = $pdo->prepare('SELECT id, nama_tag FROM user_tags WHERE user_id = ? ORDER BY id ASC');
        $tagsStatement->execute([$userId]);
        $tags = $tagsStatement->fetchAll();

        $promptsStatement = $pdo->prepare('SELECT id, pertanyaan FROM user_prompts WHERE user_id = ? ORDER BY id ASC');
        $promptsStatement->execute([$userId]);
        $customPrompts = $promptsStatement->fetchAll();
        $prompts = [];
        foreach ($defaultPrompts as $index => $prompt) {
            $prompts[] = ['id' => 'default-' . ($index + 1), 'pertanyaan' => $prompt, 'is_custom' => false];
        }
        foreach ($customPrompts as $prompt) {
            $prompts[] = [
                'id' => (int) $prompt['id'],
                'pertanyaan' => $prompt['pertanyaan'],
                'is_custom' => true,
            ];
        }

        echo json_encode(['success' => true, 'tags' => $tags, 'prompts' => $prompts], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $type === 'tag') {
        $tag = trim((string) ($body['nama_tag'] ?? ''));
        $tag = ltrim($tag);
        if ($tag !== '' && $tag[0] !== '#') {
            $tag = '#' . $tag;
        }
        $tag = preg_replace('/\s+/', '-', trim($tag));
        if (!preg_match('/^#[^\s,]{1,49}$/u', (string) $tag)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Format label tagar tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        try {
            $statement = $pdo->prepare('INSERT INTO user_tags (user_id, nama_tag) VALUES (?, ?)');
            $statement->execute([$userId, $tag]);
        } catch (PDOException $error) {
            if ((int) $error->errorInfo[1] === 1062) {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Label tagar sudah ada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            throw $error;
        }
        echo json_encode(['success' => true, 'id' => (int) $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $type === 'prompt') {
        $prompt = trim((string) ($body['pertanyaan'] ?? ''));
        if ($prompt === '' || strlen($prompt) > 255) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Pertanyaan pemantik wajib diisi dan maksimal 255 karakter.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement = $pdo->prepare('INSERT INTO user_prompts (user_id, pertanyaan) VALUES (?, ?)');
        $statement->execute([$userId, $prompt]);
        echo json_encode(['success' => true, 'id' => (int) $pdo->lastInsertId()], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int) ($body['id'] ?? 0);
        if ($type === 'tag') {
            $statement = $pdo->prepare('DELETE FROM user_tags WHERE id = ? AND user_id = ?');
        } elseif ($type === 'prompt') {
            $statement = $pdo->prepare('DELETE FROM user_prompts WHERE id = ? AND user_id = ?');
        } else {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Jenis koleksi tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $statement->execute([$id, $userId]);
        echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode atau jenis koleksi tidak didukung.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
