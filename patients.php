<?php
require 'config.php';
require_role('admin', 'receptionist', 'doctor');      // everyone can view; only some can change

// Delete a patient (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('admin');
    csrf_check();
    $pdo->prepare('DELETE FROM patients WHERE id = ?')->execute([(int)$_POST['delete_id']]);
    flash('success', 'Patient deleted (their appointments were removed too).');
    redirect('patients.php');
}

// Search + pagination
$q = trim($_GET['q'] ?? '');
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

$count = $pdo->prepare('SELECT COUNT(*) FROM patients WHERE name LIKE ? OR phone LIKE ?');
$count->execute(["%$q%", "%$q%"]);
$total = (int)$count->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);

$stmt = $pdo->prepare('SELECT * FROM patients WHERE name LIKE :q OR phone LIKE :q ORDER BY id DESC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':q', "%$q%");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
$stmt->execute();
$patients = $stmt->fetchAll();

include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
  <h3>Patients <small class="text-muted fs-6">(<?= $total ?>)</small></h3>
  <?php if (has_role('admin', 'receptionist')): ?><a class="btn btn-success" href="patient_form.php">+ Add Patient</a><?php endif; ?>
</div>

<form class="input-group mb-3" method="get">
  <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search by name or phone">
  <button class="btn btn-primary">Search</button>
  <?php if ($q !== ''): ?><a class="btn btn-outline-secondary" href="patients.php">Clear</a><?php endif; ?>
</form>

<table class="table table-striped bg-white">
  <tr><th>Name</th><th>Gender</th><th>DOB</th><th>Phone</th><th></th></tr>
  <?php foreach ($patients as $p): ?>
  <tr>
    <td><?= e($p['name']) ?></td><td><?= e($p['gender']) ?></td><td><?= e($p['dob']) ?></td><td><?= e($p['phone']) ?></td>
    <td class="text-end">
      <a class="btn btn-sm btn-outline-secondary" href="patient_view.php?id=<?= $p['id'] ?>">View</a>
      <?php if (has_role('admin', 'receptionist')): ?>
        <a class="btn btn-sm btn-outline-primary" href="patient_form.php?id=<?= $p['id'] ?>">Edit</a>
      <?php endif; ?>
      <?php if (has_role('admin')): ?>
      <form method="post" class="d-inline" onsubmit="return confirm('Delete this patient and their appointments?')">
        <?= csrf_field() ?><input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
        <button class="btn btn-sm btn-outline-danger">Delete</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$patients): ?><tr><td colspan="5" class="text-center text-muted">No patients found.</td></tr><?php endif; ?>
</table>

<?php if ($pages > 1): ?>
<nav><ul class="pagination">
  <?php for ($i = 1; $i <= $pages; $i++): ?>
    <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?q=<?= urlencode($q) ?>&page=<?= $i ?>"><?= $i ?></a></li>
  <?php endfor; ?>
</ul></nav>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
