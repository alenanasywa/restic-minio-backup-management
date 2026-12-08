<?php

declare(strict_types=1);

session_start();

// Memastikan pengguna sudah login.
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Menghapus seluruh data session.
$_SESSION = [];

// Menghapus cookie session jika menggunakan cookie.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => (string) $params['path'],
            'domain' => (string) $params['domain'],
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => (string) ($params['samesite'] ?? 'Lax'),
        ]
    );
}

// Mengakhiri session dan mengarahkan ke halaman login.
session_destroy();

header('Location: login.php');
exit;
