<?php
require 'config.php';
require_role('admin');

$roles = ['admin', 'doctor', 'receptionist'];
$id = (int)($_GET['id'] ?? 0);
$user = ['name' => '', 'username' => '', 'role' => 'receptionist'];

if ($id) {                                         // editing: load the existing user
    $stmt = $pdo->prepare('SELECT id, name, username, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) redirect('users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $user = ['name' => trim($_POST['name'] ?? ''), 'username' => trim($_POST['username'] ?? ''), 'role' => $_POST['role'] ?? ''];
    $password = $_POST['password'] ?? '';
    $errors = [];

    // ---- server-side validation ----
    if ($user['name'] === '') $errors[] = 'Name is required.';
    if (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $user['username'])) $errors[] = 'Username must be 3-50 letters, numbers, dots or underscores.';
    if (!in_array($user['role'], $roles, true)) $errors[] = 'Choose a valid role.';
    if (!$id && strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($id && $password !== '' && strlen($password) < 6) $errors[] = 'New password must be at least 6 characters.';

    // username must be unique (ignore this same user when editing)
    $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id != ?');
    $check->execute([$user['username'], $id]);
    if ($check->fetchColumn() > 0) $errors[] = 'That username is already taken.';

    // do not let the admin remove their own admin role
    if ($id === (int)$_SESSION['user']['id'] && $user['role'] !== 'admin') $errors[] = 'You cannot remove your own admin role.';

    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE users SET name = ?, username = ?, role = ? WHERE id = ?')
                ->execute([$user['name'], $user['username'], $user['role'], $id]);
            if ($password !== '') {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
        } else {
            $pdo->prepare('INSERT INTO users (name, username, password_hash, role) VALUES (?, ?, ?, ?)')
                ->execute([$user['name'], $user['username'], password_hash($password, PASSWORD_DEFAULT), $user['role']]);
        }
        flash('success', 'User saved.');
        redirect('users.php');
    }
    foreach ($errors as $err) flash('danger', $err);
}
include 'includes/header.php';
?>
<h3><?= $id ? 'Edit' : 'Add' ?> User</h3>
<form method="post" class="card p-3 shadow-sm" style="max-width:500px">
  <?= csrf_field() ?>
  <label>Full name</label><input class="form-control mb-2" name="name" value="<?= e($user['name']) ?>" required>
  <label>Username</label><input class="form-control mb-2" name="username" value="<?= e($user['username']) ?>" required>
  <label>Role</label>
  <select class="form-select mb-2" name="role">
    <?php foreach ($roles as $r): ?><option value="<?= $r ?>" <?= $user['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
  </select>
  <label>Password <?= $id ? '<small class="text-muted">(leave blank to keep current)</small>' : '' ?></label>
  <input class="form-control mb-3" type="password" name="password" <?= $id ? '' : 'required' ?>>
  <div><button class="btn btn-primary">Save</button> <a class="btn btn-secondary" href="users.php">Cancel</a></div>
</form>
<?php include 'includes/footer.php'; ?>
