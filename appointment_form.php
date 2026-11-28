<?php
require 'config.php';
require_role('admin', 'receptionist');

$id = (int)($_GET['id'] ?? 0);
$a = ['patient_id' => '', 'doctor_id' => '', 'appointment_date' => '', 'appointment_time' => '', 'status' => 'Scheduled'];
$orig = null;

if ($id) {
    $s = $pdo->prepare('SELECT * FROM appointments WHERE id = ?');
    $s->execute([$id]);
    $a = $s->fetch();
    if (!$a) redirect('appointments.php');
    if ($a['status'] === 'Completed' && !has_role('admin')) { flash('danger', 'Only an admin can edit a completed appointment.'); redirect('appointments.php'); }
    $a['appointment_time'] = substr($a['appointment_time'], 0, 5);
    $orig = $a;
}
$statuses = has_role('admin') ? ['Scheduled', 'Completed', 'Cancelled'] : ['Scheduled', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = ['patient_id' => (int)($_POST['patient_id'] ?? 0), 'doctor_id' => (int)($_POST['doctor_id'] ?? 0),
          'appointment_date' => $_POST['date'] ?? '', 'appointment_time' => $_POST['time'] ?? '', 'status' => $_POST['status'] ?? ''];
    $errors = [];

    // Does the patient and doctor exist?
    $p = $pdo->prepare('SELECT COUNT(*) FROM patients WHERE id = ?'); $p->execute([$a['patient_id']]);
    if (!$p->fetchColumn()) $errors[] = 'Choose a patient.';
    $d = $pdo->prepare('SELECT * FROM doctors WHERE id = ?'); $d->execute([$a['doctor_id']]);
    $doctor = $d->fetch();
    if (!$doctor) $errors[] = 'Choose a doctor.';

    // Is the date / time / status well formed?
    $dt = DateTime::createFromFormat('Y-m-d', $a['appointment_date']);
    if (!$dt || $dt->format('Y-m-d') !== $a['appointment_date']) $errors[] = 'Enter a valid date.';
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $a['appointment_time'])) $errors[] = 'Enter a valid time.';
    if (!in_array($a['status'], $statuses, true)) $errors[] = 'Invalid status.';

    // Business rules only run when something that matters changed (new booking or new doctor/date/time)
    $changed = !$orig || $orig['doctor_id'] != $a['doctor_id'] || $orig['appointment_date'] !== $a['appointment_date']
               || $orig['appointment_time'] !== $a['appointment_time'] || $orig['status'] !== $a['status'];
    if (!$errors && $a['status'] !== 'Cancelled' && $changed) {
        $time = $a['appointment_time'];

        // 1. Doctor must work on that weekday (stored as 'Mon,Tue,...')
        $weekday = $dt->format('D');
        if (!in_array($weekday, explode(',', $doctor['work_days']), true)) {
            $errors[] = "Dr. {$doctor['name']} does not work on {$weekday}s (works: " . str_replace(',', ', ', $doctor['work_days']) . ').';
        }
        // 2. Time must be inside working hours (start inclusive, end exclusive)
        if ($time < substr($doctor['start_time'], 0, 5) || $time >= substr($doctor['end_time'], 0, 5)) {
            $errors[] = 'Time must be between ' . substr($doctor['start_time'], 0, 5) . ' and ' . substr($doctor['end_time'], 0, 5) . ' (last slot starts before the end time).';
        }
        // 3. 30-minute slots only, so two bookings cannot overlap by a few minutes
        if (!in_array(substr($time, 3, 2), ['00', '30'], true)) $errors[] = 'Appointments start on the hour or half hour (e.g. 09:00, 09:30).';
        // 4. No booking in the past
        if ($a['status'] === 'Scheduled' && strtotime($a['appointment_date'] . ' ' . $time) < time()) $errors[] = 'You cannot schedule an appointment in the past.';
        // 5. No double-booking: same doctor, same date and time, ignoring cancelled ones and this same appointment
        $c = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'Cancelled' AND id != ?");
        $c->execute([$a['doctor_id'], $a['appointment_date'], $time, $id]);
        if ($c->fetchColumn() > 0) $errors[] = 'That doctor already has an appointment at this date and time.';
    }

    if (!$errors) {
        $v = [$a['patient_id'], $a['doctor_id'], $a['appointment_date'], $a['appointment_time'], $a['status']];
        if ($id) {
            $pdo->prepare('UPDATE appointments SET patient_id=?, doctor_id=?, appointment_date=?, appointment_time=?, status=? WHERE id=?')->execute([...$v, $id]);
        } else {
            $pdo->prepare('INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status) VALUES (?,?,?,?,?)')->execute($v);
        }
        flash('success', 'Appointment saved.');
        redirect('appointments.php');
    }
    foreach ($errors as $err) flash('danger', $err);
}

$patients = $pdo->query('SELECT id, name, phone FROM patients ORDER BY name')->fetchAll();
$doctors = $pdo->query('SELECT id, name, specialty, work_days, start_time, end_time FROM doctors ORDER BY name')->fetchAll();
$hints = [];                                         // text shown under the doctor dropdown (used by the JavaScript below)
foreach ($doctors as $d) $hints[$d['id']] = str_replace(',', ', ', $d['work_days']) . ' | ' . substr($d['start_time'], 0, 5) . ' - ' . substr($d['end_time'], 0, 5);
include 'includes/header.php';
?>
<h3><?= $id ? 'Edit' : 'Book' ?> Appointment</h3>
<form method="post" class="card p-3 shadow-sm" style="max-width:600px">
  <?= csrf_field() ?>
  <label>Patient</label>
  <select class="form-select mb-2" name="patient_id" required><option value="">Select patient</option>
    <?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>" <?= (int)$a['patient_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> <?= $p['phone'] ? '(' . e($p['phone']) . ')' : '' ?></option><?php endforeach; ?>
  </select>
  <label>Doctor</label>
  <select class="form-select" name="doctor_id" id="doctor" required><option value="">Select doctor</option>
    <?php foreach ($doctors as $d): ?><option value="<?= $d['id'] ?>" <?= (int)$a['doctor_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?> (<?= e($d['specialty']) ?>)</option><?php endforeach; ?>
  </select>
  <div class="form-text mb-2" id="hint"></div>
  <div class="row mb-2">
    <div class="col"><label>Date</label><input class="form-control" type="date" name="date" value="<?= e($a['appointment_date']) ?>" required></div>
    <div class="col"><label>Time</label><input class="form-control" type="time" name="time" step="1800" value="<?= e($a['appointment_time']) ?>" required></div>
  </div>
  <label>Status</label>
  <select class="form-select mb-3" name="status"><?php foreach ($statuses as $s): ?><option <?= $a['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <div><button class="btn btn-primary">Save</button> <a class="btn btn-secondary" href="appointments.php">Cancel</a></div>
</form>
<script>
// Show the selected doctor's working days and hours under the dropdown
const hints = <?= json_encode($hints) ?>;
const select = document.getElementById('doctor');
function showHint() { document.getElementById('hint').textContent = hints[select.value] ? 'Works: ' + hints[select.value] : ''; }
select.addEventListener('change', showHint);
showHint();
</script>
<?php include 'includes/footer.php'; ?>
