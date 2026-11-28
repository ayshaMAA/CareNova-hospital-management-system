<?php
// Small helper functions used on every page.

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }   // escape output (stops XSS)
function redirect($url) { header("Location: $url"); exit; }

// ---- CSRF protection: every POST form carries a secret token ----
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        die('Invalid or missing security token. Go back and refresh the page.');
    }
}

// ---- Flash messages: show once after a redirect ----
function flash($type, $msg) { $_SESSION['flash'][] = [$type, $msg]; }   // type: success, danger, warning
function show_flash() {
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) {
        echo '<div class="alert alert-' . e($type) . '">' . e($msg) . '</div>';
    }
    unset($_SESSION['flash']);
}

// ---- Login and role checks (enforced on the server) ----
function require_login() { if (empty($_SESSION['user'])) redirect('login.php'); }
function has_role(...$roles) { return in_array($_SESSION['user']['role'] ?? '', $roles, true); }
function require_role(...$roles) {
    require_login();
    if (!has_role(...$roles)) {
        http_response_code(403);
        include __DIR__ . '/header.php';
        echo '<div class="alert alert-danger">Access denied. You do not have permission to view this page.</div>';
        include __DIR__ . '/footer.php';
        exit;
    }
}

// ---- Doctor profile of the logged-in doctor (0 if none is linked) ----
function current_doctor_id($pdo) {
    $s = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
    $s->execute([$_SESSION['user']['id'] ?? 0]);
    return (int)$s->fetchColumn();
}

// ---- CSV export: stop spreadsheet formula injection (cells starting with = + - @) ----
function csv_safe($v) {
    $v = (string)$v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}
