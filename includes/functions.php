<?php
// Shared helpers used by every page and API file.
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/photos/');
const MAX_FILE_BYTES = 5 * 1024 * 1024;   // 5 MB per image
const MAX_FILES_PER_UPLOAD = 10;          // per upload batch
const MAX_PHOTOS_PER_VISITOR_DAY = 100;   // simple abuse limit
const ALLOWED_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

require_once ROOT_PATH . '/config/database.php';

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    session_name('vps_session');
    session_start();
}
start_session();

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function base_url(): string {
    $doc = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $root = str_replace('\\', '/', ROOT_PATH);
    return ($doc !== '' && strncasecmp($root, $doc, strlen($doc)) === 0) ? substr($root, strlen($doc)) : '';
}
function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }
function full_url(string $path = ''): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}
function redirect(string $path): never { header('Location: ' . url($path)); exit; }

// ---- CSRF ----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function csrf_valid(): bool {
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

// ---- JSON + flash ----
function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function take_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

// ---- Settings ----
function get_settings(): array {
    $defaults = ['slideshow_duration' => '7', 'slideshow_enabled' => '1', 'auto_approve' => '1', 'poll_interval' => '10'];
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $r) $defaults[$r['setting_key']] = $r['setting_value'];
    } catch (Throwable $e) { /* use defaults */ }
    return $defaults;
}
function save_setting(string $key, string $value): void {
    $st = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $st->execute([$key, $value]);
}

// ---- Files ----
function delete_photo_file(string $filename): void {
    $path = UPLOAD_DIR . basename($filename);   // basename() blocks ../ tricks
    if (is_file($path)) @unlink($path);
}
function photo_url(string $filename): string { return url('uploads/photos/' . rawurlencode($filename)); }

function render_photo_card(array $p, bool $showVisitor = true): string {
    $badge = ['approved' => 'success', 'pending' => 'warning text-dark', 'rejected' => 'danger'][$p['status']] ?? 'secondary';
    $h = '<div class="col-6 col-md-4 col-xl-3" id="photo-' . (int)$p['id'] . '"><div class="card photo-card h-100">';
    $h .= '<img src="' . e(photo_url($p['filename'])) . '" class="card-img-top" loading="lazy" alt="Photo by ' . e($p['visitor_name'] ?? '') . '">';
    $h .= '<div class="card-body p-2"><span class="badge bg-' . $badge . ' status-badge">' . e(ucfirst($p['status'])) . '</span>';
    if ($showVisitor) $h .= '<div class="small fw-semibold mt-1 text-truncate">' . e($p['visitor_name'] ?? '') . '</div>';
    $h .= '<div class="small text-muted">' . e(date('d M Y H:i', strtotime($p['created_at']))) . '</div></div>';
    $h .= '<div class="card-footer bg-transparent d-flex gap-1 p-2">'
        . '<button class="btn btn-sm btn-success flex-fill" data-photo-action="approve" data-id="' . (int)$p['id'] . '" title="Approve"><i class="bi bi-check-lg"></i></button>'
        . '<button class="btn btn-sm btn-warning flex-fill" data-photo-action="reject" data-id="' . (int)$p['id'] . '" title="Reject"><i class="bi bi-x-lg"></i></button>'
        . '<button class="btn btn-sm btn-outline-danger flex-fill" data-photo-action="delete" data-id="' . (int)$p['id'] . '" title="Delete"><i class="bi bi-trash"></i></button>'
        . '</div></div></div>';
    return $h;
}
