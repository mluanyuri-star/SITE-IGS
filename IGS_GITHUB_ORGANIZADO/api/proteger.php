<?php
declare(strict_types=1);

ini_set('display_errors', '0');

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure', '1');
ini_set('session.cookie_samesite', 'Lax');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

if (empty($_SESSION['usuario_id'])) {
    header('Location: /api/login.php', true, 302);
    exit;
}
