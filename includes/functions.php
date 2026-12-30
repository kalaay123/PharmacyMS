<?php
/**
 * includes/functions.php
 * Shared helper functions: sessions, cookies, auth, flash messages, CSRF, uploads.
 */
require_once __DIR__ . '/../config/db.php';

// ---------- Session start (secure cookie settings) ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------- Small helpers ----------
function e($value): string            // escape output (prevents XSS)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function money($v): string
{
    return '$' . number_format((float)$v, 2);
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $f) {
            echo '<div class="alert alert-' . e($f['type']) . '" data-autohide>' . e($f['msg']) . '</div>';
        }
        unset($_SESSION['flash']);
    }
}

// ---------- CSRF protection ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(419);
            die('Invalid or expired form token. Please go back, refresh the page and try again.');
        }
    }
}

// ---------- Default admin (created once when users table is empty) ----------
function ensure_default_admin(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $st = $pdo->prepare(
            'INSERT INTO users (first_name,last_name,sex,username,password,phone,email,user_type,user_status)
             VALUES (?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            'System', 'Administrator', 'Male', 'admin',
            password_hash('Admin@123', PASSWORD_DEFAULT),
            '0612345678', 'admin@pharmacy.local', 'admin', 'active',
        ]);
    }
}

// ---------- Authentication / sessions / cookies ----------
function start_user_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int)$user['id'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['full_name']     = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_type']     = $user['user_type'];
    $_SESSION['profile']       = $user['profile_picture'];
    $_SESSION['last_activity'] = time();
}

/** Clear session + cookies completely. */
function end_session(bool $clearRememberUser = false): void
{
    global $pdo;
    if (!empty($_SESSION['user_id'])) {
        $pdo->prepare('UPDATE users SET remember_token = NULL WHERE id = ?')->execute([$_SESSION['user_id']]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    setcookie('remember_token', '', time() - 3600, '/');
    if ($clearRememberUser) {
        setcookie('remember_user', '', time() - 3600, '/');
    }
    session_destroy();
}

/** Auto-login from the "remember me" cookie (format: id:token). */
function attempt_cookie_login(): bool
{
    global $pdo;
    if (empty($_COOKIE['remember_token']) || strpos($_COOKIE['remember_token'], ':') === false) {
        return false;
    }
    [$id, $token] = explode(':', $_COOKIE['remember_token'], 2);
    $st = $pdo->prepare('SELECT * FROM users WHERE id = ? AND user_status = "active"');
    $st->execute([(int)$id]);
    $user = $st->fetch();
    if ($user && $user['remember_token'] && hash_equals($user['remember_token'], hash('sha256', $token))) {
        start_user_session($user);
        return true;
    }
    return false;
}

/** Protect a page: requires login + enforces automatic session expiry. */
function require_login(string $root = '../'): void
{
    global $pdo;

    if (empty($_SESSION['user_id']) && !attempt_cookie_login()) {
        redirect($root . 'login.php?need=1');
    }

    // Automatic session expiry (inactivity)
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        end_session();
        redirect($root . 'login.php?expired=1');
    }
    $_SESSION['last_activity'] = time();

    // User must still exist and be active
    $st = $pdo->prepare('SELECT id, first_name, last_name, user_type, user_status, profile_picture FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u || $u['user_status'] !== 'active') {
        end_session();
        redirect($root . 'login.php?disabled=1');
    }
    $_SESSION['user_type'] = $u['user_type'];
    $_SESSION['full_name'] = $u['first_name'] . ' ' . $u['last_name'];
    $_SESSION['profile']   = $u['profile_picture'];
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Role based access control. */
function require_role(array $roles): void
{
    if (!in_array($_SESSION['user_type'] ?? '', $roles, true)) {
        flash('danger', 'Access denied: you do not have permission to open that page.');
        redirect('index.php');
    }
}

function has_role(array $roles): bool
{
    return in_array($_SESSION['user_type'] ?? '', $roles, true);
}

// ---------- File upload ----------
/** Returns stored file name or null. $err is filled when something is wrong. */
function upload_image(array $file, string $folder, ?string &$err): ?string
{
    $err = null;
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err = 'Image upload failed.';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $err = 'Image must be smaller than 2 MB.';
        return null;
    }
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed, true) || @getimagesize($file['tmp_name']) === false) {
        $err = 'Only JPG, PNG, GIF or WEBP images are allowed.';
        return null;
    }
    $dir = __DIR__ . '/../uploads/' . $folder . '/';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $name = uniqid($folder . '_', true) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        $err = 'Could not save the uploaded image.';
        return null;
    }
    return $name;
}

function delete_upload(?string $name, string $folder): void
{
    if ($name) {
        $path = __DIR__ . '/../uploads/' . $folder . '/' . basename($name);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/** Avatar URL (falls back to initials placeholder handled in CSS). */
function avatar_url(?string $file, string $root): ?string
{
    return $file ? $root . 'uploads/profiles/' . rawurlencode($file) : null;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $i = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
    return $i ?: 'U';
}

// ---------- Inline SVG icons (line style, inherit colour) ----------
function icon(string $name, int $size = 18): string
{
    static $p = [
        'home'  => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'pill'  => '<path d="M10.5 20.5a5 5 0 0 1-7-7l10-10a5 5 0 0 1 7 7z"/><line x1="8.5" y1="8.5" x2="15.5" y2="15.5"/>',
        'grid'  => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'truck' => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'  => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
        'cart'  => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
        'logout'=> '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'bell'  => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'edit'  => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'menu'  => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'printer'=> '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'send'  => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'plus'  => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'zap'   => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'shield'=> '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>',
        'headphones' => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
        'lock'  => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'refresh'=> '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
        'chevron'=> '<polyline points="6 9 12 15 18 9"/>',
        'arrow' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
    ];
    return '<svg class="svg-ico" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}
