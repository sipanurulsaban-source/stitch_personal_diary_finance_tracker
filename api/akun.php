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
    if ($method === 'GET') {
        $statement = $pdo->prepare('SELECT id, name, username, email FROM users WHERE id = ?');
        $statement->execute([$userId]);
        $user = $statement->fetch();
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Akun tidak ditemukan.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode(['success' => true, 'data' => $user], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'PUT') {
        $body = readJsonBody();
        $name = trim((string) ($body['name'] ?? ''));
        $username = strtolower(trim((string) ($body['username'] ?? '')));
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $oldPassword = (string) ($body['old_password'] ?? '');
        $newPassword = (string) ($body['new_password'] ?? '');
        $confirmPassword = (string) ($body['confirm_password'] ?? '');

        if ($name === '' || $username === '' || $email === '') {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Nama, username, dan email wajib diisi.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Username tidak valid. Gunakan 3–50 karakter huruf kecil, angka, titik, garis bawah, atau strip.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Format email tidak valid.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $duplicate = $pdo->prepare(
            'SELECT id FROM users WHERE (email = ? OR username = ?) AND id != ? LIMIT 1'
        );
        $duplicate->execute([$email, $username, $userId]);
        if ($duplicate->fetch()) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Email atau username sudah digunakan.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $newPasswordHash = null;
        if ($oldPassword !== '' || $newPassword !== '' || $confirmPassword !== '') {
            if ($oldPassword === '' || $newPassword === '' || $confirmPassword === '') {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Lengkapi semua kolom untuk ganti password.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if (strlen($newPassword) < 6) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Password baru minimal 6 karakter.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if ($newPassword !== $confirmPassword) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Konfirmasi password baru tidak sama.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $passwordRow = $pdo->prepare('SELECT password FROM users WHERE id = ?');
            $passwordRow->execute([$userId]);
            $passwordData = $passwordRow->fetch();
            if (!$passwordData || !password_verify($oldPassword, (string) $passwordData['password'])) {
                http_response_code(422);
                echo json_encode(['success' => false, 'message' => 'Password lama tidak sesuai.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        if ($newPasswordHash === null) {
            $statement = $pdo->prepare('UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?');
            $statement->execute([$name, $username, $email, $userId]);
        } else {
            $statement = $pdo->prepare('UPDATE users SET name = ?, username = ?, email = ?, password = ? WHERE id = ?');
            $statement->execute([$name, $username, $email, $newPasswordHash, $userId]);
        }

        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['username'] = $username;
        $_SESSION['user']['email'] = $email;

        echo json_encode(['success' => true, 'message' => 'Profil akun berhasil diperbarui.', 'data' => [
            'id' => $userId,
            'name' => $name,
            'username' => $username,
            'email' => $email,
        ]], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak didukung.'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $error->getMessage()], JSON_UNESCAPED_UNICODE);
}
