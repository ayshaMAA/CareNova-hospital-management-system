<?php
require 'config.php';
require_role('admin', 'receptionist', 'doctor');

$stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$p = $stmt->fetch();
if (!$p) { flash('danger', 'Patient not found.'); redirect('patients.php'); }

// Age calculated from date of birth
$age = $p['dob'] ? (new DateTime($p['dob']))->diff(new DateTime())->y : null;
// Visit history: appointments + medical record + bill. Receptionists do not see clinical data.
$clinical = has_role('admin', 'doctor');
$billing  = has_role('admin', 'receptionist');
$vs = $pdo->prepare('SELECT a.*, d.name AS doctor, m.diagnosis, m.prescription, b.id AS bill_id, b.status AS bill_status,
                            (b.consultation_fee + b.extra_charges) AS total
                     FROM appointments a
                     JOIN doctors d ON d.id = a.doctor_id
                     LEFT JOIN medical_records m ON m.appointment_id = a.id
                     LEFT JOIN bills b ON b.appointment_id = a.id
                     WHERE a.patient_id = ? ORDER BY a.appointment_date DESC, a.appointment_time DESC');
$vs->execute([$p['id']]);
$visits = $vs->fetchAll();
include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
  <h3>Patient Profile</h3>
  <div>
    <?php if (has_role('admin', 'receptionist')): ?><a class="btn btn-outline-primary" href="patient_form.php?id=<?= $p['id'] ?>">Edit</a><?php endif; ?>
    <a class="btn btn-secondary" href="patients.php">Back</a>
  </div>
</div>
<div class="card p-3 shadow-sm mb-4" style="max-width:600px">
  <dl class="row mb-0">
    <dt class="col-sm-4">Name</dt><dd class="col-sm-8"><?= e($p['name']) ?></dd>
    <dt class="col-sm-4">Date of birth</dt><dd class="col-sm-8"><?= e($p['dob'] ?: '-') ?><?= $age !== null ? " ($age years)" : '' ?></dd>
    <dt class="col-sm-4">Gender</dt><dd class="col-sm-8"><?= e($p['gender'] ?: '-') ?></dd>
    <dt class="col-sm-4">Phone</dt><dd class="col-sm-8"><?= e($p['phone'] ?: '-') ?></dd>
    <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= e($p['address'] ?: '-') ?></dd>
    <dt class="col-sm-4">Registered</dt><dd class="col-sm-8"><?= e($p['created_at']) ?></dd>
  </dl>
</div>
<h5>Visit History</h5>
<table class="table table-striped bg-white">
  <tr><th>Date</th><th>Doctor</th><th>Status</th>
    <?php if ($clinical): ?><th>Diagnosis</th><th>Prescription</th><?php endif; ?>
    <?php if ($billing): ?><th>Bill</th><?php endif; ?></tr>
  <?php foreach ($visits as $v): ?>
  <tr>
    <td><?= e($v['appointment_date']) ?> <?= e(substr($v['appointment_time'], 0, 5)) ?></td>
    <td><?= e($v['doctor']) ?></td><td><?= e($v['status']) ?></td>
    <?php if ($clinical): ?>
      <td><?= nl2br(e($v['diagnosis'])) ?></td><td><?= nl2br(e($v['prescription'])) ?></td>
    <?php endif; ?>
    <?php if ($billing): ?>
      <td><?= $v['bill_id'] ? e($v['bill_status']) . ' (' . number_format($v['total'], 2) . ')' : '-' ?></td>
    <?php endif; ?>
  </tr>
  <?php endforeach; ?>
  <?php if (!$visits): ?><tr><td colspan="6" class="text-center text-muted">No visits yet.</td></tr><?php endif; ?>
</table>
<?php include 'includes/footer.php'; ?>
