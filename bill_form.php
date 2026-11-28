<?php
require 'config.php';
require_role('admin', 'receptionist');

$id = (int)($_GET['id'] ?? 0);
$apptId = (int)($_GET['appointment_id'] ?? 0);

if ($id) {                                        // editing: find the bill and its appointment
    $s = $pdo->prepare('SELECT * FROM bills WHERE id = ?');
    $s->execute([$id]);
    $bill = $s->fetch();
    if (!$bill) { flash('danger', 'Bill not found.'); redirect('bills.php'); }
    $apptId = (int)$bill['appointment_id'];
} else {                                          // creating: one bill per appointment
    $s = $pdo->prepare('SELECT id FROM bills WHERE appointment_id = ?');
    $s->execute([$apptId]);
    if ($existing = $s->fetchColumn()) redirect('bill_form.php?id=' . $existing);
    $bill = null;
}

$s = $pdo->prepare('SELECT a.*, p.name AS patient, d.name AS doctor, d.consultation_fee AS default_fee
                    FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id WHERE a.id = ?');
$s->execute([$apptId]);
$appt = $s->fetch();
if (!$appt || (!$id && $appt['status'] !== 'Completed')) { flash('danger', 'Only completed appointments can be billed.'); redirect('appointments.php'); }

$f = $bill ?: ['consultation_fee' => $appt['default_fee'], 'extra_charges' => '0', 'status' => 'Unpaid'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = ['consultation_fee' => trim($_POST['consultation_fee'] ?? ''), 'extra_charges' => trim($_POST['extra_charges'] ?? ''), 'status' => $_POST['status'] ?? ''];
    $errors = [];
    foreach (['consultation_fee', 'extra_charges'] as $field) {
        if (!is_numeric($f[$field]) || $f[$field] < 0 || $f[$field] > 10000000) $errors[] = ucwords(str_replace('_', ' ', $field)) . ' must be a number, 0 or more.';
    }
    if (!in_array($f['status'], ['Unpaid', 'Paid'], true)) $errors[] = 'Invalid status.';

    if (!$errors) {
        if ($id) $pdo->prepare('UPDATE bills SET consultation_fee=?, extra_charges=?, status=? WHERE id=?')->execute([$f['consultation_fee'], $f['extra_charges'], $f['status'], $id]);
        else {
            $pdo->prepare('INSERT INTO bills (appointment_id, consultation_fee, extra_charges, status) VALUES (?,?,?,?)')->execute([$apptId, $f['consultation_fee'], $f['extra_charges'], $f['status']]);
            $id = (int)$pdo->lastInsertId();
        }
        flash('success', 'Bill saved.');
        redirect('invoice.php?id=' . $id);
    }
    foreach ($errors as $err) flash('danger', $err);
}
include 'includes/header.php';
?>
<h3><?= $bill ? 'Edit' : 'Create' ?> Bill</h3>
<p class="text-muted">Patient: <?= e($appt['patient']) ?> | Doctor: <?= e($appt['doctor']) ?> | <?= e($appt['appointment_date']) ?></p>
<form method="post" class="card p-3 shadow-sm" style="max-width:500px">
  <?= csrf_field() ?>
  <label>Consultation fee</label><input class="form-control mb-2" type="number" step="0.01" min="0" name="consultation_fee" value="<?= e($f['consultation_fee']) ?>" required>
  <label>Extra charges <small class="text-muted">(medicines, tests, etc.)</small></label><input class="form-control mb-2" type="number" step="0.01" min="0" name="extra_charges" value="<?= e($f['extra_charges']) ?>" required>
  <label>Status</label>
  <select class="form-select mb-3" name="status"><?php foreach (['Unpaid', 'Paid'] as $st): ?><option <?= $f['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select>
  <div><button class="btn btn-primary">Save bill</button> <a class="btn btn-secondary" href="bills.php">Cancel</a></div>
</form>
<?php include 'includes/footer.php'; ?>
