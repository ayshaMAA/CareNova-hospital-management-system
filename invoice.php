<?php
require 'config.php';
require_role('admin', 'receptionist');

$s = $pdo->prepare('SELECT b.*, (b.consultation_fee + b.extra_charges) AS total, a.appointment_date, a.appointment_time,
                           p.name AS patient, p.phone, p.address, d.name AS doctor, d.specialty
                    FROM bills b JOIN appointments a ON a.id = b.appointment_id
                    JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id WHERE b.id = ?');
$s->execute([(int)($_GET['id'] ?? 0)]);
$b = $s->fetch();
if (!$b) { flash('danger', 'Invoice not found.'); redirect('bills.php'); }
include 'includes/header.php';
?>
<div class="no-print mb-3">
  <button class="btn btn-primary" onclick="window.print()">Print</button>
  <a class="btn btn-secondary" href="bills.php">Back</a>
</div>
<div class="card p-4 shadow-sm" style="max-width:700px">
  <div class="d-flex justify-content-between">
    <div><h4 class="mb-0"><?= e(HOSPITAL_NAME) ?></h4><small class="text-muted">Invoice</small></div>
    <div class="text-end"><strong>INV-<?= str_pad($b['id'], 5, '0', STR_PAD_LEFT) ?></strong><br><small>Issued: <?= e(substr($b['created_at'], 0, 10)) ?></small></div>
  </div>
  <hr>
  <p class="mb-1"><strong>Patient:</strong> <?= e($b['patient']) ?></p>
  <p class="mb-1"><strong>Phone:</strong> <?= e($b['phone'] ?: '-') ?> | <strong>Address:</strong> <?= e($b['address'] ?: '-') ?></p>
  <p><strong>Doctor:</strong> <?= e($b['doctor']) ?> (<?= e($b['specialty']) ?>) | <strong>Visit:</strong> <?= e($b['appointment_date']) ?> <?= e(substr($b['appointment_time'], 0, 5)) ?></p>
  <table class="table">
    <tr><th>Description</th><th class="text-end">Amount</th></tr>
    <tr><td>Consultation fee</td><td class="text-end"><?= number_format($b['consultation_fee'], 2) ?></td></tr>
    <tr><td>Extra charges</td><td class="text-end"><?= number_format($b['extra_charges'], 2) ?></td></tr>
    <tr class="table-light"><th>Total</th><th class="text-end"><?= number_format($b['total'], 2) ?></th></tr>
  </table>
  <p class="mb-0"><strong>Status:</strong> <span class="badge bg-<?= $b['status'] === 'Paid' ? 'success' : 'danger' ?>"><?= e($b['status']) ?></span></p>
</div>
<?php include 'includes/footer.php'; ?>
