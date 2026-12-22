<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

$sessionLifetime = 60 * 60 * 24 * 30;

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => $sessionLifetime,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.gc_maxlifetime', (string) $sessionLifetime);
    session_start();
}

function userLogin(): ?array
{
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return null;
    }
    return $_SESSION['user'];
}

function requireLogin(): void
{
    if (userLogin() === null) {
        $loginUrl = '/stitch_personal_diary_finance_tracker/masuk.php';
        header('Location: ' . $loginUrl);
        exit;
    }
}

function requireLoginJson(): void
{
    if (userLogin() === null) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Silakan masuk terlebih dahulu.',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $token);
}

function loginUser(array $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => (string) $user['name'],
        'username' => (string) $user['username'],
        'email' => (string) $user['email'],
    ];

    $lifetime = 60 * 60 * 24 * 30;
    setcookie(session_name(), session_id(), [
        'expires' => time() + $lifetime,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
