<?php
require 'config.php';
require_role('admin');                 // only admins can manage users

// Delete a user (POST + CSRF token)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['delete_id'] ?? 0);
    if ($id === (int)$_SESSION['user']['id']) {
        flash('danger', 'You cannot delete your own account.');
    } else {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        flash('success', 'User deleted.');
    }
    redirect('users.php');
}

$users = $pdo->query('SELECT id, name, username, role, created_at FROM users ORDER BY id')->fetchAll();
include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
  <h3>Users</h3><a class="btn btn-success" href="user_form.php">+ Add User</a>
</div>
<table class="table table-striped bg-white">
  <tr><th>Name</th><th>Username</th><th>Role</th><th>Created</th><th></th></tr>
  <?php foreach ($users as $u): ?>
  <tr>
    <td><?= e($u['name']) ?></td><td><?= e($u['username']) ?></td>
    <td><span class="badge bg-secondary"><?= e($u['role']) ?></span></td><td><?= e($u['created_at']) ?></td>
    <td class="text-end">
      <a class="btn btn-sm btn-outline-primary" href="user_form.php?id=<?= $u['id'] ?>">Edit</a>
      <form method="post" class="d-inline" onsubmit="return confirm('Delete this user?')">
        <?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= $u['id'] ?>">
        <button class="btn btn-sm btn-outline-danger">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include 'includes/footer.php'; ?>
