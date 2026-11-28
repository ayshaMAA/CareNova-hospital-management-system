<?php
require 'config.php';
require_role('admin', 'receptionist', 'doctor');

// If the logged-in user is a doctor, find their doctor profile (doctors only see their own appointments)
$myDoctorId = null;
if (has_role('doctor')) {
    $s = $pdo->prepare('SELECT id FROM doctors WHERE user_id = ?');
    $s->execute([$_SESSION['user']['id']]);
    $myDoctorId = (int)$s->fetchColumn();            // 0 if no profile is linked
}

// ---- Change status: Completed or Cancelled ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $new = $_POST['status'] ?? '';
    $s = $pdo->prepare('SELECT * FROM appointments WHERE id = ?');
    $s->execute([$id]);
    $appt = $s->fetch();

    $isOwn = $myDoctorId !== null && $appt && (int)$appt['doctor_id'] === $myDoctorId;
    $allowed = $appt && $appt['status'] === 'Scheduled' && (
        ($new === 'Cancelled' && (has_role('admin', 'receptionist') || $isOwn)) ||
        ($new === 'Completed' && (has_role('admin') || $isOwn))
    );
    if ($allowed) {
        $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?')->execute([$new, $id]);
        flash('success', "Appointment marked $new.");
    } else {
        flash('danger', 'You cannot make that change.');
    }
    redirect('appointments.php');
}

// ---- Filters ----
$date = $_GET['date'] ?? '';
$status = $_GET['status'] ?? '';
$doctorFilter = (int)($_GET['doctor_id'] ?? 0);

$where = []; $params = [];
if ($myDoctorId !== null) { $where[] = 'a.doctor_id = ?'; $params[] = $myDoctorId; }
elseif ($doctorFilter)    { $where[] = 'a.doctor_id = ?'; $params[] = $doctorFilter; }
if ($date !== '')   { $where[] = 'a.appointment_date = ?'; $params[] = $date; }
if (in_array($status, ['Scheduled', 'Completed', 'Cancelled'], true)) { $where[] = 'a.status = ?'; $params[] = $status; }

$sql = 'SELECT a.*, p.name AS patient, d.name AS doctor FROM appointments a
        JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$doctors = $pdo->query('SELECT id, name FROM doctors ORDER BY name')->fetchAll();
$badge = ['Scheduled' => 'primary', 'Completed' => 'success', 'Cancelled' => 'secondary'];

include 'includes/header.php';
?>
<div class="d-flex justify-content-between mb-3">
  <h3>Appointments</h3>
  <?php if (has_role('admin', 'receptionist')): ?><a class="btn btn-success" href="appointment_form.php">+ Book Appointment</a><?php endif; ?>
</div>
<?php if ($myDoctorId === 0): ?><div class="alert alert-warning">Your login is not linked to a doctor profile yet. Ask the admin to link it.</div><?php endif; ?>

<form class="row g-2 mb-3" method="get">
  <div class="col-md-3"><input class="form-control" type="date" name="date" value="<?= e($date) ?>"></div>
  <?php if ($myDoctorId === null): ?>
  <div class="col-md-3"><select class="form-select" name="doctor_id"><option value="">All doctors</option>
    <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= $doctorFilter === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
  </select></div>
  <?php endif; ?>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option>
    <?php foreach ($badge as $st => $_): ?><option <?= $status === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-3"><button class="btn btn-primary">Filter</button>
    <a class="btn btn-outline-secondary" href="appointments.php?date=<?= date('Y-m-d') ?>">Today</a>
    <a class="btn btn-outline-secondary" href="appointments.php">Clear</a></div>
</form>

<table class="table table-striped bg-white">
  <tr><th>Date</th><th>Time</th><th>Patient</th><th>Doctor</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r):
      $isOwn = $myDoctorId !== null && (int)$r['doctor_id'] === $myDoctorId;
      $open = $r['status'] === 'Scheduled'; ?>
  <tr>
    <td><?= e($r['appointment_date']) ?></td><td><?= e(substr($r['appointment_time'], 0, 5)) ?></td>
    <td><a href="patient_view.php?id=<?= $r['patient_id'] ?>"><?= e($r['patient']) ?></a></td><td><?= e($r['doctor']) ?></td>
    <td><span class="badge bg-<?= $badge[$r['status']] ?>"><?= e($r['status']) ?></span></td>
    <td class="text-end">
      <?php if ($r['status'] !== 'Cancelled' && (has_role('admin') || $isOwn)): ?>
        <a class="btn btn-sm btn-outline-dark" href="record.php?appointment_id=<?= $r['id'] ?>">Record</a>
      <?php endif; ?>
      <?php if ($r['status'] === 'Completed' && has_role('admin', 'receptionist')): ?>
        <a class="btn btn-sm btn-outline-warning" href="bill_form.php?appointment_id=<?= $r['id'] ?>">Bill</a>
      <?php endif; ?>
      <?php if (has_role('admin', 'receptionist') && ($r['status'] !== 'Completed' || has_role('admin'))): ?>
        <a class="btn btn-sm btn-outline-primary" href="appointment_form.php?id=<?= $r['id'] ?>">Edit</a>
      <?php endif; ?>
      <?php if ($open && (has_role('admin') || $isOwn)): ?>
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="status" value="Completed">
          <button class="btn btn-sm btn-outline-success">Complete</button></form>
      <?php endif; ?>
      <?php if ($open && (has_role('admin', 'receptionist') || $isOwn)): ?>
        <form method="post" class="d-inline" onsubmit="return confirm('Cancel this appointment?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="status" value="Cancelled">
          <button class="btn btn-sm btn-outline-danger">Cancel</button></form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">No appointments found.</td></tr><?php endif; ?>
</table>
<?php include 'includes/footer.php'; ?>
