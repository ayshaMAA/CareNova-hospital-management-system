<?php
require 'config.php';
if (!empty($_SESSION['user'])) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    // Brute-force protection: forget old attempts, then count recent failures from this IP
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 15 MINUTE)');
    $c = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ?');
    $c->execute([$ip]);

    if ($c->fetchColumn() >= 5) {
        $error = 'Too many failed attempts. Please try again in 15 minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([trim($_POST['username'] ?? '')]);
        $user = $stmt->fetch();

        if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => $user['id'], 'name' => $user['name'], 'username' => $user['username'], 'role' => $user['role']];
            $_SESSION['last_activity'] = time();
            redirect('index.php');
        }
        $pdo->prepare('INSERT INTO login_attempts (ip, username) VALUES (?, ?)')->execute([$ip, substr(trim($_POST['username'] ?? ''), 0, 50)]);
        $error = 'Invalid username or password.';
    }
}
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Login | <?= e(HOSPITAL_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="css/style.css" rel="stylesheet">
</head><body>
<div class="login-wrap">
  <div class="login-left d-none d-lg-block">
    <div class="brand-mark"><i class="bi bi-heart-pulse-fill"></i> <?= e(HOSPITAL_SHORT) ?></div>
    <h1>Patients, appointments and billing in one place.</h1>
    <p>Secure access for admins, doctors and receptionists.</p>
  </div>
  <div class="login-card">
    <div class="logo"><i class="bi bi-heart-pulse-fill"></i></div>
    <h4 class="text-center mb-1"><?= e(HOSPITAL_NAME) ?></h4>
    <p class="text-center text-muted mb-4">Staff sign in</p>
    <?php show_flash(); ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="input-group mb-3"><span class="input-group-text"><i class="bi bi-person"></i></span>
        <input class="form-control" name="username" placeholder="Username" required autofocus></div>
      <div class="input-group mb-4"><span class="input-group-text"><i class="bi bi-lock"></i></span>
        <input class="form-control" type="password" name="password" placeholder="Password" required></div>
      <button class="btn btn-primary w-100 py-2">Login</button>
    </form>
  </div>
</div>
</body></html>
