<?php
require 'config.php';
require_login();

$today = date('Y-m-d');
$isDoctor = has_role('doctor');
$myId = $isDoctor ? current_doctor_id($pdo) : null;       // doctors only see their own numbers

// Small helper: run a query and return one value
function one($pdo, $sql, $params = []) { $s = $pdo->prepare($sql); $s->execute($params); return $s->fetchColumn(); }

$cards = [];
if ($isDoctor) {
    $cards['My appointments today'] = one($pdo, "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status != 'Cancelled'", [$myId, $today]);
    $cards['My upcoming appointments'] = one($pdo, "SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date > ? AND status = 'Scheduled'", [$myId, $today]);
    $cards['My patients'] = one($pdo, "SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ? AND status != 'Cancelled'", [$myId]);
} else {
    $cards['Total patients'] = one($pdo, 'SELECT COUNT(*) FROM patients');
    $cards['Total doctors'] = one($pdo, 'SELECT COUNT(*) FROM doctors');
    $cards["Today's appointments"] = one($pdo, "SELECT COUNT(*) FROM appointments WHERE appointment_date = ? AND status != 'Cancelled'", [$today]);
    $unpaid = $pdo->query("SELECT COUNT(*) AS n, COALESCE(SUM(consultation_fee + extra_charges), 0) AS amount FROM bills WHERE status = 'Unpaid'")->fetch();
    $cards['Unpaid bills (' . number_format($unpaid['amount'], 2) . ')'] = $unpaid['n'];
}

// Today's appointment list (a doctor sees only their own)
$sql = "SELECT a.*, p.name AS patient, d.name AS doctor FROM appointments a
        JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id
        WHERE a.appointment_date = ? AND a.status != 'Cancelled'" . ($isDoctor ? ' AND a.doctor_id = ?' : '') . ' ORDER BY a.appointment_time';
$s = $pdo->prepare($sql);
$s->execute($isDoctor ? [$today, $myId] : [$today]);
$todayList = $s->fetchAll();

// Warn the admin if the default password is still in use
$defaultPassword = false;
if (has_role('admin')) {
    $h = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
    $h->execute([$_SESSION['user']['id']]);
    $defaultPassword = password_verify('admin123', $h->fetchColumn());
}
include 'includes/header.php';
?>
<h3>Welcome, <?= e($_SESSION['user']['name']) ?></h3>
<p class="text-muted"><?= date('l, j F Y') ?> | <?= e(ucfirst($_SESSION['user']['role'])) ?></p>
<?php if ($defaultPassword): ?><div class="alert alert-danger">You are still using the default password. <a href="change_password.php">Change it now</a>.</div><?php endif; ?>
<?php if ($isDoctor && !$myId): ?><div class="alert alert-warning">Your login is not linked to a doctor profile yet. Ask the admin to link it.</div><?php endif; ?>

<?php $icons = $isDoctor ? ['calendar-day', 'calendar-plus', 'people'] : ['people', 'person-badge', 'calendar-check', 'receipt']; $i = 0; ?>
<div class="row g-3 mb-4">
  <?php foreach ($cards as $label => $n): ?>
  <div class="col-xl-3 col-md-6">
    <div class="card stat-card">
      <div class="icon"><i class="bi bi-<?= $icons[$i++] ?? 'circle' ?>"></i></div>
      <div><div class="num"><?= (int)$n ?></div><div class="text-muted small"><?= e($label) ?></div></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<h5><?= $isDoctor ? 'My appointments today' : "Today's appointments" ?></h5>
<table class="table table-striped bg-white">
  <tr><th>Time</th><th>Patient</th><?php if (!$isDoctor): ?><th>Doctor</th><?php endif; ?><th>Status</th></tr>
  <?php foreach ($todayList as $r): ?>
  <tr><td><?= e(substr($r['appointment_time'], 0, 5)) ?></td><td><a href="patient_view.php?id=<?= $r['patient_id'] ?>"><?= e($r['patient']) ?></a></td>
    <?php if (!$isDoctor): ?><td><?= e($r['doctor']) ?></td><?php endif; ?><td><?= e($r['status']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$todayList): ?><tr><td colspan="4" class="text-center text-muted">No appointments today.</td></tr><?php endif; ?>
</table>
<?php include 'includes/footer.php'; ?>
