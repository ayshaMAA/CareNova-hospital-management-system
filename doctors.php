<?php
require 'config.php';
require_role('admin', 'receptionist', 'doctor');      // everyone can view; only admin can change

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin');
    csrf_check();
    $pdo->prepare('DELETE FROM doctors WHERE id = ?')->execute([(int)$_POST['delete_id']]);
    flash('success', 'Doctor deleted (their appointments were removed too).');
    redirect('doctors.php');
}

$doctors = $pdo->query('SELECT d.*, u.username FROM doctors d LEFT JOIN users u ON u.id = d.user_id ORDER BY d.name')->fetchAll();
include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
  <h3>Doctors</h3>
  <?php if (has_role('admin')): ?><a class="btn btn-success" href="doctor_form.php">+ Add Doctor</a><?php endif; ?>
</div>
<table class="table table-striped bg-white">
  <tr><th>Name</th><th>Specialty</th><th>Phone</th><th>Working days</th><th>Hours</th><th>Fee</th><th>Login</th><th></th></tr>
  <?php foreach ($doctors as $d): ?>
  <tr>
    <td><?= e($d['name']) ?></td><td><?= e($d['specialty']) ?></td><td><?= e($d['phone']) ?></td>
    <td><?= e(str_replace(',', ', ', $d['work_days'])) ?></td>
    <td><?= e(substr($d['start_time'], 0, 5)) ?> - <?= e(substr($d['end_time'], 0, 5)) ?></td>
    <td><?= number_format($d['consultation_fee'], 2) ?></td>
    <td><?= $d['username'] ? e($d['username']) : '<span class="text-muted">none</span>' ?></td>
    <td class="text-end">
      <?php if (has_role('admin')): ?>
        <a class="btn btn-sm btn-outline-primary" href="doctor_form.php?id=<?= $d['id'] ?>">Edit</a>
        <form method="post" class="d-inline" onsubmit="return confirm('Delete this doctor and their appointments?')">
          <?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= $d['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Delete</button>
        </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$doctors): ?><tr><td colspan="8" class="text-center text-muted">No doctors yet.</td></tr><?php endif; ?>
</table>
<?php include 'includes/footer.php'; ?>
