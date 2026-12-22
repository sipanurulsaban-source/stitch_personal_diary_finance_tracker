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
        "CREATE TABLE IF NOT EXISTS pengaturan_user (
            user_id INT UNSIGNED PRIMARY KEY,
            aktif TINYINT(1) NOT NULL DEFAULT 1,
            jam VARCHAR(5) NOT NULL DEFAULT '21:00',
            bunyi VARCHAR(30) NOT NULL DEFAULT 'lonceng lembut',
            pesan VARCHAR(255) NOT NULL DEFAULT 'Waktunya mengisi diary Craft hari ini!',
            diperbarui_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_pengaturan_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    if ($method === 'GET') {
        $statement = $pdo->prepare('SELECT user_id, aktif, jam, bunyi, pesan FROM pengaturan_user WHERE user_id = ?');
        $statement->execute([$userId]);
        $settings = $statement->fetch();
        if (!$settings) {
            $insert = $pdo->prepare(
                "INSERT INTO pengaturan_user (user_id, aktif, jam, bunyi, pesan)
                 VALUES (?, 1, '21:00', 'lonceng lembut', 'Waktunya mengisi diary Craft hari ini!')"
            );
            $insert->execute([$userId]);
            $settings = [
                'user_id' => $userId,
                'aktif' => 1,
                'jam' => '21:00',
                'bunyi' => 'lonceng lembut',
                'pesan' => 'Waktunya mengisi diary Craft hari ini!',
            ];
        }
        echo json_encode(['success' => true, 'data' => $settings], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT') {
        $body = readJsonBody();
        $aktif = !empty($body['aktif']) ? 1 : 0;
        $jam = trim((string) ($body['jam'] ?? ''));
        $bunyi = strtolower(trim((string) ($body['bunyi'] ?? 'lonceng lembut')));
        $pesan = trim((string) ($body['pesan'] ?? ''));

        if (!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $jam)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Format jam pengingat tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!in_array($bunyi, ['lonceng lembut', 'senyap'], true)) {
            $bunyi = 'lonceng lembut';
        }
        if ($pesan === '' || strlen($pesan) > 255) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Pesan pengingat wajib diisi dan maksimal 255 karakter.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $statement = $pdo->prepare(
            'INSERT INTO pengaturan_user (user_id, aktif, jam, bunyi, pesan)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE aktif = VALUES(aktif), jam = VALUES(jam),
             bunyi = VALUES(bunyi), pesan = VALUES(pesan)'
        );
        $statement->execute([$userId, $aktif, $jam, $bunyi, $pesan]);

        echo json_encode(['success' => true, 'message' => 'Pengaturan pengingat berhasil disimpan.', 'data' => [
            'user_id' => $userId,
            'aktif' => $aktif,
            'jam' => $jam,
            'bunyi' => $bunyi,
            'pesan' => $pesan,
        ]], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak didukung.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
