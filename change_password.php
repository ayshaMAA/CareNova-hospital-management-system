<?php
require 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user']['id']]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($_POST['current'] ?? '', $hash)) {
        flash('danger', 'Current password is incorrect.');
    } elseif (strlen($_POST['new'] ?? '') < 6) {
        flash('danger', 'New password must be at least 6 characters.');
    } elseif ($_POST['new'] !== $_POST['confirm']) {
        flash('danger', 'New password and confirmation do not match.');
    } else {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $_SESSION['user']['id']]);
        flash('success', 'Password changed successfully.');
        redirect('index.php');
    }
    redirect('change_password.php');
}
include 'includes/header.php';
?>
<h3>Change Password</h3>
<form method="post" class="card p-3 shadow-sm" style="max-width:450px">
  <?= csrf_field() ?>
  <label>Current password</label><input class="form-control mb-2" type="password" name="current" required>
  <label>New password</label><input class="form-control mb-2" type="password" name="new" required>
  <label>Confirm new password</label><input class="form-control mb-3" type="password" name="confirm" required>
  <button class="btn btn-primary">Update password</button>
</form>
<?php include 'includes/footer.php'; ?>
