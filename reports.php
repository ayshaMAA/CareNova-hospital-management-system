<?php
require 'config.php';
require_role('admin');

// Date range for the appointments report (default: last 30 days)
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-30 days'));
$to   = $_GET['to']   ?? date('Y-m-d');
foreach (['from', 'to'] as $k) { $d = DateTime::createFromFormat('Y-m-d', $$k); if (!$d || $d->format('Y-m-d') !== $$k) $$k = date('Y-m-d'); }

// Each report: title, column headings, and its rows
function rows($pdo, $sql, $params = []) { $s = $pdo->prepare($sql); $s->execute($params); return $s->fetchAll(PDO::FETCH_NUM); }

$reports = [
  'appointments_per_day' => ['Appointments per day', ['Date', 'Total', 'Scheduled', 'Completed', 'Cancelled'],
      rows($pdo, "SELECT appointment_date, COUNT(*), SUM(status='Scheduled'), SUM(status='Completed'), SUM(status='Cancelled')
                  FROM appointments WHERE appointment_date BETWEEN ? AND ? GROUP BY appointment_date ORDER BY appointment_date DESC", [$from, $to])],
  'revenue_per_month' => ['Revenue per month (by visit date, last 12 months)', ['Month', 'Bills', 'Total billed', 'Total paid'],
      rows($pdo, "SELECT DATE_FORMAT(a.appointment_date, '%Y-%m') AS ym, COUNT(*), SUM(b.consultation_fee + b.extra_charges),
                         SUM(CASE WHEN b.status='Paid' THEN b.consultation_fee + b.extra_charges ELSE 0 END)
                  FROM bills b JOIN appointments a ON a.id = b.appointment_id GROUP BY ym ORDER BY ym DESC LIMIT 12")],
  'patients_per_doctor' => ['Patients per doctor (excluding cancelled)', ['Doctor', 'Specialty', 'Different patients', 'Appointments'],
      rows($pdo, "SELECT d.name, d.specialty, COUNT(DISTINCT a.patient_id), COUNT(a.id)
                  FROM doctors d LEFT JOIN appointments a ON a.doctor_id = d.id AND a.status != 'Cancelled'
                  GROUP BY d.id ORDER BY 3 DESC")],
];

// CSV download: must happen before any HTML is printed
$export = $_GET['export'] ?? '';
if (isset($reports[$export])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $export . '_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                                  // lets Excel read UTF-8 correctly
    fputcsv($out, $reports[$export][1]);
    foreach ($reports[$export][2] as $row) fputcsv($out, array_map('csv_safe', $row));
    fclose($out);
    exit;
}
include 'includes/header.php';
$qs = 'from=' . urlencode($from) . '&to=' . urlencode($to);
?>
<h3 class="mb-3">Reports</h3>
<form class="row g-2 mb-4" method="get">
  <div class="col-auto"><label class="col-form-label">Appointments from</label></div>
  <div class="col-auto"><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-auto"><label class="col-form-label">to</label></div>
  <div class="col-auto"><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="col-auto"><button class="btn btn-primary">Apply</button></div>
</form>

<?php foreach ($reports as $key => [$title, $heads, $data]): ?>
<div class="d-flex justify-content-between align-items-center mt-4 mb-2">
  <h5 class="mb-0"><?= e($title) ?></h5>
  <a class="btn btn-sm btn-outline-success" href="reports.php?export=<?= $key ?>&<?= $qs ?>">Export CSV</a>
</div>
<table class="table table-striped bg-white">
  <tr><?php foreach ($heads as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr>
  <?php foreach ($data as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  <?php if (!$data): ?><tr><td colspan="<?= count($heads) ?>" class="text-center text-muted">No data.</td></tr><?php endif; ?>
</table>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>
