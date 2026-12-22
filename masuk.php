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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $remember = isset($_POST['remember']);

        if ($identity === '' || $password === '') {
            $error = 'Email/username dan kata sandi wajib diisi.';
        } else {
            try {
                $statement = $pdo->prepare(
                    'SELECT id, name, username, email, password
                     FROM users
                     WHERE email = ? OR username = ?
                     LIMIT 1'
                );
                $statement->execute([$identity, $identity]);
                $user = $statement->fetch();

                if (!$user || !password_verify($password, (string) $user['password'])) {
                    $error = 'Email/username atau kata sandi salah.';
                } else {
                    loginUser($user, $remember);
                    header('Location: /stitch_personal_diary_finance_tracker/index.php');
                    exit;
                }
            } catch (Throwable $errorException) {
                $error = 'Gagal masuk. Pastikan tabel users sudah tersedia.';
            }
        }
    }
}

$judulHalaman = 'Craft — Masuk ke Akun';
require_once __DIR__ . '/komponen/kepala.php';
require __DIR__ . '/template/autentikasi-masuk.html';
