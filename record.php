<?php
require 'config.php';
require_role('admin', 'doctor');                 // clinical data: receptionists are not allowed

$apptId = (int)($_GET['appointment_id'] ?? 0);
$s = $pdo->prepare('SELECT a.*, p.name AS patient, d.name AS doctor, d.user_id AS doctor_user
                    FROM appointments a JOIN patients p ON p.id = a.patient_id JOIN doctors d ON d.id = a.doctor_id WHERE a.id = ?');
$s->execute([$apptId]);
$appt = $s->fetch();
if (!$appt) { flash('danger', 'Appointment not found.'); redirect('appointments.php'); }

// A doctor may only write records for their own appointments
if (has_role('doctor') && (int)$appt['doctor_user'] !== (int)$_SESSION['user']['id']) {
    flash('danger', 'You can only edit records of your own appointments.'); redirect('appointments.php');
}
if ($appt['status'] === 'Cancelled') { flash('danger', 'No record can be added to a cancelled appointment.'); redirect('appointments.php'); }

$r = $pdo->prepare('SELECT * FROM medical_records WHERE appointment_id = ?');
$r->execute([$apptId]);
$rec = $r->fetch();
$form = $rec ?: ['diagnosis' => '', 'notes' => '', 'prescription' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = ['diagnosis' => trim($_POST['diagnosis'] ?? ''), 'notes' => trim($_POST['notes'] ?? ''), 'prescription' => trim($_POST['prescription'] ?? '')];
    $errors = [];
    if ($form['diagnosis'] === '') $errors[] = 'Diagnosis is required.';
    foreach ($form as $field => $value) if (strlen($value) > 5000) $errors[] = ucfirst($field) . ' is too long (max 5000 characters).';

    if (!$errors) {
        $v = [$form['diagnosis'], $form['notes'], $form['prescription']];
        if ($rec) $pdo->prepare('UPDATE medical_records SET diagnosis=?, notes=?, prescription=? WHERE appointment_id=?')->execute([...$v, $apptId]);
        else      $pdo->prepare('INSERT INTO medical_records (diagnosis, notes, prescription, appointment_id) VALUES (?,?,?,?)')->execute([...$v, $apptId]);

        // Saving a record means the visit happened, so a Scheduled appointment becomes Completed
        if ($appt['status'] === 'Scheduled') $pdo->prepare("UPDATE appointments SET status = 'Completed' WHERE id = ?")->execute([$apptId]);
        flash('success', 'Medical record saved.');
        redirect('patient_view.php?id=' . $appt['patient_id']);
    }
    foreach ($errors as $err) flash('danger', $err);
}
include 'includes/header.php';
?>
<h3>Medical Record</h3>
<p class="text-muted">
  Patient: <a href="patient_view.php?id=<?= $appt['patient_id'] ?>"><?= e($appt['patient']) ?></a> |
  Doctor: <?= e($appt['doctor']) ?> | <?= e($appt['appointment_date']) ?> <?= e(substr($appt['appointment_time'], 0, 5)) ?> | <?= e($appt['status']) ?>
</p>
<form method="post" class="card p-3 shadow-sm" style="max-width:700px">
  <?= csrf_field() ?>
  <label>Diagnosis</label><textarea class="form-control mb-2" name="diagnosis" rows="3" required><?= e($form['diagnosis']) ?></textarea>
  <label>Notes</label><textarea class="form-control mb-2" name="notes" rows="3"><?= e($form['notes']) ?></textarea>
  <label>Prescription</label><textarea class="form-control mb-3" name="prescription" rows="4" placeholder="One medicine per line, e.g. Paracetamol 500mg - 3 times a day for 5 days"><?= e($form['prescription']) ?></textarea>
  <div><button class="btn btn-primary">Save record</button> <a class="btn btn-secondary" href="appointments.php">Cancel</a></div>
</form>
<?php include 'includes/footer.php'; ?>
