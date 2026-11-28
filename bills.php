<?php
require 'config.php';
require_role('admin', 'receptionist');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'status' && in_array($_POST['status'] ?? '', ['Paid', 'Unpaid'], true)) {
        $pdo->prepare('UPDATE bills SET status = ? WHERE id = ?')->execute([$_POST['status'], $id]);
        flash('success', 'Bill marked ' . $_POST['status'] . '.');
    } elseif ($action === 'delete' && has_role('admin')) {
        $pdo->prepare('DELETE FROM bills WHERE id = ?')->execute([$id]);
        flash('success', 'Bill deleted.');
    }
    redirect('bills.php');
}

$status = $_GET['status'] ?? '';
$where = in_array($status, ['Paid', 'Unpaid'], true) ? 'WHERE b.status = ?' : '';
$stmt = $pdo->prepare("SELECT b.*, (b.consultation_fee + b.extra_charges) AS total, a.appointment_date, p.name AS patient, d.name AS doctor
                       FROM bills b JOIN appointments a ON a.id = b.appointment_id
                       JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id
                       $where ORDER BY b.id DESC LIMIT 200");
$stmt->execute($where ? [$status] : []);
$bills = $stmt->fetchAll();
include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
  <h3>Bills</h3>
  <div>
    <a class="btn btn-outline-secondary btn-sm" href="bills.php">All</a>
    <a class="btn btn-outline-danger btn-sm" href="bills.php?status=Unpaid">Unpaid</a>
    <a class="btn btn-outline-success btn-sm" href="bills.php?status=Paid">Paid</a>
  </div>
</div>
<p class="text-muted">Create a bill from the <strong>Bill</strong> button on a completed appointment.</p>
<table class="table table-striped bg-white">
  <tr><th>Invoice</th><th>Date</th><th>Patient</th><th>Doctor</th><th class="text-end">Total</th><th>Status</th><th></th></tr>
  <?php foreach ($bills as $b): ?>
  <tr>
    <td>INV-<?= str_pad($b['id'], 5, '0', STR_PAD_LEFT) ?></td><td><?= e($b['appointment_date']) ?></td>
    <td><?= e($b['patient']) ?></td><td><?= e($b['doctor']) ?></td>
    <td class="text-end"><?= number_format($b['total'], 2) ?></td>
    <td><span class="badge bg-<?= $b['status'] === 'Paid' ? 'success' : 'danger' ?>"><?= e($b['status']) ?></span></td>
    <td class="text-end">
      <a class="btn btn-sm btn-outline-secondary" href="invoice.php?id=<?= $b['id'] ?>">Invoice</a>
      <a class="btn btn-sm btn-outline-primary" href="bill_form.php?id=<?= $b['id'] ?>">Edit</a>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><input type="hidden" name="action" value="status">
        <input type="hidden" name="status" value="<?= $b['status'] === 'Paid' ? 'Unpaid' : 'Paid' ?>">
        <button class="btn btn-sm btn-outline-success"><?= $b['status'] === 'Paid' ? 'Mark Unpaid' : 'Mark Paid' ?></button></form>
      <?php if (has_role('admin')): ?>
      <form method="post" class="d-inline" onsubmit="return confirm('Delete this bill?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['id'] ?>"><input type="hidden" name="action" value="delete">
        <button class="btn btn-sm btn-outline-danger">Delete</button></form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$bills): ?><tr><td colspan="7" class="text-center text-muted">No bills yet.</td></tr><?php endif; ?>
</table>
<?php include 'includes/footer.php'; ?>
