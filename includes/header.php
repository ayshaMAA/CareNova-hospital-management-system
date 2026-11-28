<?php
// Menu: [label, file, roles allowed to see it, icon]
$menu = [
    ['Dashboard',    'index.php',        ['admin', 'doctor', 'receptionist'], 'speedometer2'],
    ['Patients',     'patients.php',     ['admin', 'doctor', 'receptionist'], 'people'],
    ['Doctors',      'doctors.php',      ['admin', 'doctor', 'receptionist'], 'person-badge'],
    ['Appointments', 'appointments.php', ['admin', 'doctor', 'receptionist'], 'calendar-check'],
    ['Bills',        'bills.php',        ['admin', 'receptionist'],           'receipt'],
    ['Reports',      'reports.php',      ['admin'],                           'bar-chart-line'],
    ['Users',        'users.php',        ['admin'],                           'person-gear'],
];
// Sub-pages highlight their parent menu item
$parent = ['patient_form.php' => 'patients.php', 'patient_view.php' => 'patients.php', 'doctor_form.php' => 'doctors.php',
           'appointment_form.php' => 'appointments.php', 'record.php' => 'appointments.php',
           'bill_form.php' => 'bills.php', 'invoice.php' => 'bills.php', 'user_form.php' => 'users.php'];
$current = basename($_SERVER['SCRIPT_NAME']);
$current = $parent[$current] ?? $current;
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(HOSPITAL_NAME) ?> | Management System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="css/style.css" rel="stylesheet">
</head><body>
<?php if (!empty($_SESSION['user'])): ?>
<div class="topbar"><strong><i class="bi bi-heart-pulse-fill"></i> <?= e(HOSPITAL_SHORT) ?></strong>
  <button type="button" aria-label="Menu" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button></div>
<?php endif; ?>
<div class="layout">
<?php if (!empty($_SESSION['user'])): ?>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="index.php"><i class="bi bi-heart-pulse-fill fs-3"></i><span><?= e(HOSPITAL_SHORT) ?><small>Hospital Management</small></span></a>
  <div class="menu">
    <?php foreach ($menu as [$label, $file, $allowedroles, $icon]): if (has_role(...$allowedroles)): ?>
      <a class="item <?= $current === $file ? 'active' : '' ?>" href="<?= $file ?>"><i class="bi bi-<?= $icon ?>"></i><?= $label ?></a>
    <?php endif; endforeach; ?>
  </div>
  <div class="user">
    <div class="name"><?= e($_SESSION['user']['name']) ?></div>
    <div class="role"><?= e($_SESSION['user']['role']) ?></div>
    <a class="item" href="change_password.php"><i class="bi bi-key"></i>Change password</a>
    <form method="post" action="logout.php"><?= csrf_field() ?><button class="item"><i class="bi bi-box-arrow-right"></i>Logout</button></form>
  </div>
</aside>
<?php endif; ?>
<main class="content"><div class="page">
<?php show_flash(); ?>
