<?php
require 'config.php';
require_role('admin', 'receptionist');

$genders = ['Male', 'Female', 'Other'];
$id = (int)($_GET['id'] ?? 0);
$p = ['name' => '', 'dob' => '', 'gender' => 'Male', 'phone' => '', 'address' => ''];

if ($id) {                                          // editing: load existing patient
    $stmt = $pdo->prepare('SELECT * FROM patients WHERE id = ?');
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) redirect('patients.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p = [
        'name'    => trim($_POST['name'] ?? ''),
        'dob'     => trim($_POST['dob'] ?? ''),
        'gender'  => $_POST['gender'] ?? '',
        'phone'   => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
    ];
    $errors = [];
    if ($p['name'] === '' || strlen($p['name']) > 100) $errors[] = 'Name is required (max 100 characters).';
    if ($p['dob'] !== '' && (!strtotime($p['dob']) || $p['dob'] > date('Y-m-d'))) $errors[] = 'Date of birth must be a valid date in the past.';
    if (!in_array($p['gender'], $genders, true)) $errors[] = 'Choose a valid gender.';
    if ($p['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $p['phone'])) $errors[] = 'Phone number looks invalid.';

    if (!$errors) {
        $values = [$p['name'], $p['dob'] ?: null, $p['gender'], $p['phone'], $p['address']];
        if ($id) {
            $pdo->prepare('UPDATE patients SET name=?, dob=?, gender=?, phone=?, address=? WHERE id=?')->execute([...$values, $id]);
        } else {
            $pdo->prepare('INSERT INTO patients (name, dob, gender, phone, address) VALUES (?,?,?,?,?)')->execute($values);
        }
        flash('success', 'Patient saved.');
        redirect('patients.php');
    }
    foreach ($errors as $err) flash('danger', $err);
}
include 'includes/header.php';
?>
<h3><?= $id ? 'Edit' : 'Add' ?> Patient</h3>
<form method="post" class="card p-3 shadow-sm" style="max-width:600px">
  <?= csrf_field() ?>
  <label>Name</label><input class="form-control mb-2" name="name" value="<?= e($p['name']) ?>" required>
  <label>Date of birth</label><input class="form-control mb-2" type="date" name="dob" value="<?= e($p['dob']) ?>" max="<?= date('Y-m-d') ?>">
  <label>Gender</label>
  <select class="form-select mb-2" name="gender"><?php foreach ($genders as $g): ?><option <?= $p['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select>
  <label>Phone</label><input class="form-control mb-2" name="phone" value="<?= e($p['phone']) ?>">
  <label>Address</label><input class="form-control mb-3" name="address" value="<?= e($p['address']) ?>">
  <div><button class="btn btn-primary">Save</button> <a class="btn btn-secondary" href="patients.php">Cancel</a></div>
</form>
<?php include 'includes/footer.php'; ?>
