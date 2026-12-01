<?php
// Admin authentication helpers.
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

function is_admin(): bool { return !empty($_SESSION['admin_id']); }

function require_admin(bool $json = false): void {
    if (is_admin()) return;
    if ($json) json_out(['ok' => false, 'error' => 'Not authorised. Please log in.'], 401);
    redirect('admin/login.php');
}

function admin_login(string $username, string $password): bool {
    $st = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = ?');
    $st->execute([$username]);
    $a = $st->fetch();
    if ($a && password_verify($password, $a['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int)$a['id'];
        $_SESSION['admin_name'] = $a['username'];
        return true;
    }
    return false;
}
function admin_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $c = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
    }
    session_destroy();
}
