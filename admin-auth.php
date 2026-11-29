<?php
declare(strict_types=1);

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
    $_SESSION['pasccah_csrf_token'] ??= bin2hex(random_bytes(32));
}

function admin_is_authenticated(): bool
{
    return ($_SESSION['pasccah_admin_authenticated'] ?? false) === true;
}

function require_admin_write(): void
{
    admin_session_start();
    if (!admin_is_authenticated()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['error' => 'Admin sign-in is required.']);
        exit;
    }

    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['pasccah_csrf_token'], $csrfToken)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['error' => 'The security token is invalid. Reload the admin dashboard and try again.']);
        exit;
    }
}
