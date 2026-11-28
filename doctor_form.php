<?php
require 'config.php';
require_role('admin');

$allDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
$id = (int)($_GET['id'] ?? 0);
$d = ['name' => '', 'specialty' => '', 'phone' => '', 'consultation_fee' => '0', 'work_days' => 'Mon,Tue,Wed,Thu,Fri',
      'start_time' => '09:00', 'end_time' => '17:00', 'user_id' => ''];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM doctors WHERE id = ?');
    $stmt->execute([$id]);
    $d = $stmt->fetch();
    if (!$d) redirect('doctors.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $days = array_values(array_intersect($allDays, $_POST['work_days'] ?? []));   // keep only valid days, in order
    $d = [
        'name'             => trim($_POST['name'] ?? ''),
        'specialty'        => trim($_POST['specialty'] ?? ''),
        'phone'            => trim($_POST['phone'] ?? ''),
        'consultation_fee' => trim($_POST['consultation_fee'] ?? ''),
        'work_days'        => implode(',', $days),
        'start_time'       => $_POST['start_time'] ?? '',
        'end_time'         => $_POST['end_time'] ?? '',
        'user_id'          => $_POST['user_id'] ?? '',
    ];
    $errors = [];
    if ($d['name'] === '') $errors[] = 'Name is required.';
    if (!$days) $errors[] = 'Select at least one working day.';
    if (!preg_match('/^\d{2}:\d{2}$/', $d['start_time']) || !preg_match('/^\d{2}:\d{2}$/', $d['end_time'])) $errors[] = 'Enter valid start and end times.';
    elseif ($d['start_time'] >= $d['end_time']) $errors[] = 'End time must be after start time.';
    if (!is_numeric($d['consultation_fee']) || $d['consultation_fee'] < 0) $errors[] = 'Consultation fee must be a number, 0 or more.';
    if ($d['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $d['phone'])) $errors[] = 'Phone number looks invalid.';

    $userId = $d['user_id'] === '' ? null : (int)$d['user_id'];
    if ($userId !== null) {                          // the login account must be a free doctor account
        $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'doctor'
                              AND id NOT IN (SELECT user_id FROM doctors WHERE user_id IS NOT NULL AND id != ?)");
        $chk->execute([$userId, $id]);
        if (!$chk->fetchColumn()) $errors[] = 'Selected login account is not available.';
    }

    if (!$errors) {
        $values = [$d['name'], $d['specialty'], $d['phone'], $d['consultation_fee'], $d['work_days'], $d['start_time'], $d['end_time'], $userId];
        if ($id) {
            $pdo->prepare('UPDATE doctors SET name=?, specialty=?, phone=?, consultation_fee=?, work_days=?, start_time=?, end_time=?, user_id=? WHERE id=?')->execute([...$values, $id]);
        } else {
            $pdo->prepare('INSERT INTO doctors (name, specialty, phone, consultation_fee, work_days, start_time, end_time, user_id) VALUES (?,?,?,?,?,?,?,?)')->execute($values);
        }
        flash('success', 'Doctor saved.');
        redirect('doctors.php');
    }
    foreach ($errors as $err) flash('danger', $err);
}

// Doctor-role user accounts that are not linked to another doctor yet
$free = $pdo->prepare("SELECT id, name, username FROM users WHERE role = 'doctor'
                       AND id NOT IN (SELECT user_id FROM doctors WHERE user_id IS NOT NULL AND id != ?) ORDER BY name");
$free->execute([$id]);
$accounts = $free->fetchAll();
$selectedDays = explode(',', $d['work_days']);
include 'includes/header.php';
?>
<h3><?= $id ? 'Edit' : 'Add' ?> Doctor</h3>
<form method="post" class="card p-3 shadow-sm" style="max-width:600px">
  <?= csrf_field() ?>
  <label>Name</label><input class="form-control mb-2" name="name" value="<?= e($d['name']) ?>" required>
  <label>Specialty</label><input class="form-control mb-2" name="specialty" value="<?= e($d['specialty']) ?>">
  <label>Phone</label><input class="form-control mb-2" name="phone" value="<?= e($d['phone']) ?>">
  <label>Consultation fee</label><input class="form-control mb-2" type="number" step="0.01" min="0" name="consultation_fee" value="<?= e($d['consultation_fee']) ?>">
  <label>Working days</label>
  <div class="mb-2">
    <?php foreach ($allDays as $day): ?>
      <label class="me-3"><input type="checkbox" name="work_days[]" value="<?= $day ?>" <?= in_array($day, $selectedDays) ? 'checked' : '' ?>> <?= $day ?></label>
    <?php endforeach; ?>
  </div>
  <div class="row mb-2">
    <div class="col"><label>Start time</label><input class="form-control" type="time" name="start_time" value="<?= e(substr($d['start_time'], 0, 5)) ?>" required></div>
    <div class="col"><label>End time</label><input class="form-control" type="time" name="end_time" value="<?= e(substr($d['end_time'], 0, 5)) ?>" required></div>
  </div>
  <label>Linked login account <small class="text-muted">(users with the doctor role)</small></label>
  <select class="form-select mb-3" name="user_id">
    <option value="">None</option>
    <?php foreach ($accounts as $a): ?>
      <option value="<?= $a['id'] ?>" <?= (string)$d['user_id'] === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?> (<?= e($a['username']) ?>)</option>
    <?php endforeach; ?>
  </select>
  <div><button class="btn btn-primary">Save</button> <a class="btn btn-secondary" href="doctors.php">Cancel</a></div>
</form>
<?php include 'includes/footer.php'; ?>
