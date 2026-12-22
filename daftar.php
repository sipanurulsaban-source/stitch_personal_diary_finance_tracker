<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/komponen/auth.php';
require_once __DIR__ . '/api/koneksi.php';

if (userLogin() !== null) {
    header('Location: /stitch_personal_diary_finance_tracker/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($name === '' || $username === '' || $email === '' || $password === '') {
            $error = 'Semua kolom wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid.';
        } elseif (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $error = 'Username hanya boleh huruf kecil, angka, titik, garis bawah, atau strip (3–50 karakter).';
        } elseif (strlen($password) < 6) {
            $error = 'Kata sandi minimal 6 karakter.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Konfirmasi kata sandi tidak sama.';
        } else {
            try {
                $existing = $pdo->prepare(
                    'SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1'
                );
                $existing->execute([$email, $username]);
                if ($existing->fetch()) {
                    $error = 'Email atau username sudah digunakan.';
                } else {
                    $pdo->beginTransaction();
                    $statement = $pdo->prepare(
                        'INSERT INTO users (name, username, email, password)
                         VALUES (?, ?, ?, ?)'
                    );
                    $statement->execute([
                        $name,
                        $username,
                        $email,
                        password_hash($password, PASSWORD_DEFAULT),
                    ]);
                    $userId = (int) $pdo->lastInsertId();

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
                    $tagSeed = $pdo->prepare('INSERT IGNORE INTO user_tags (user_id, nama_tag) VALUES (?, ?)');
                    foreach (['#kerja', '#liburan', '#keluarga', '#syukur', '#kesehatan'] as $tag) {
                        $tagSeed->execute([$userId, $tag]);
                    }

                    $pdo->exec(
                        "UPDATE diary SET user_id = {$userId}
                         WHERE user_id IS NULL"
                    );
                    $pdo->exec(
                        "UPDATE transaksi SET user_id = {$userId}
                         WHERE user_id IS NULL"
                    );
                    $pdo->commit();

                    $newUser = [
                        'id' => $userId,
                        'name' => $name,
                        'username' => $username,
                        'email' => $email,
                    ];
                    loginUser($newUser);
                    header('Location: /stitch_personal_diary_finance_tracker/index.php');
                    exit;
                }
            } catch (Throwable $errorException) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'Gagal mendaftarkan akun. Pastikan database sudah dimigrasi.';
            }
        }
    }
}

$judulHalaman = 'Craft — Daftar Akun';
require_once __DIR__ . '/komponen/kepala.php';
require __DIR__ . '/template/autentikasi-daftar.html';
