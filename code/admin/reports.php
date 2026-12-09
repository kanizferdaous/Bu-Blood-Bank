<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');

$types = [
    'donors' => [
        'title' => 'Donor report',
        'date'  => 'u.created_at',
        'sql'   => "SELECT CONCAT('D-', LPAD(u.id,4,'0')) `Donor ID`, u.name `Name`, u.code `Student ID`, u.blood_group `Blood group`,
                    u.phone `Phone`, u.email `Email`, u.status `Account`,
                    (SELECT COUNT(*) FROM donations d WHERE d.donor_id=u.id AND d.status='verified') `Donations`,
                    (SELECT MAX(donation_date) FROM donations d WHERE d.donor_id=u.id AND d.status='verified') `Last donation`,
                    DATE(u.created_at) `Registered`
                    FROM users u WHERE u.role='donor'",
    ],
    'patients' => [
        'title' => 'Patient report',
        'date'  => 'u.created_at',
        'sql'   => "SELECT u.code `Patient ID`, u.name `Name`, u.phone `Phone`, u.email `Email`, u.address `Address`, u.status `Account`,
                    (SELECT COUNT(*) FROM blood_requests r WHERE r.patient_id=u.id) `Requests`,
                    (SELECT COUNT(*) FROM blood_requests r WHERE r.patient_id=u.id AND r.status IN ('issued','received')) `Served`,
                    DATE(u.created_at) `Registered`
                    FROM users u WHERE u.role='patient'",
    ],
    'inventory' => [
        'title' => 'Inventory report',
        'date'  => 'b.collection_date',
        'sql'   => "SELECT b.unit_code `Bag ID`, b.blood_group `Blood group`, b.volume_ml `Volume (ml)`, b.collection_date `Collected`,
                    b.expiry_date `Expires`, b.storage_location `Location`, b.status `Status`, COALESCE(b.reason,'') `Reason`
                    FROM blood_units b WHERE 1=1",
    ],
    'donations' => [
        'title' => 'Donation report',
        'date'  => 'd.donation_date',
        'sql'   => "SELECT CONCAT('DN-', LPAD(d.id,4,'0')) `Donation ID`, u.name `Donor`, u.code `Student ID`, d.blood_group `Blood group`,
                    d.donation_date `Date`, d.quantity_ml `Quantity (ml)`, d.status `Status`, COALESCE(d.remarks,'') `Remarks`
                    FROM donations d JOIN users u ON u.id=d.donor_id WHERE 1=1",
    ],
    'requests' => [
        'title' => 'Request report',
        'date'  => 'r.created_at',
        'sql'   => "SELECT CONCAT('RQ-', LPAD(r.id,4,'0')) `Request ID`, p.name `Patient`, p.code `Patient ID`, r.blood_group `Blood group`,
                    r.units_required `Bags`, r.urgency `Urgency`, r.required_date `Needed by`, r.hospital `Hospital`, r.status `Status`,
                    DATE(r.created_at) `Requested`, DATE(r.issued_at) `Issued`
                    FROM blood_requests r JOIN users p ON p.id=r.patient_id WHERE 1=1",
    ],
];

$type = isset($types[$_GET['type'] ?? '']) ? $_GET['type'] : 'donations';
$from = valid_date($_GET['from'] ?? '') ? $_GET['from'] : date('Y-m-d', strtotime('-1 year'));
$to = valid_date($_GET['to'] ?? '') ? $_GET['to'] : date('Y-m-d');
$t = $types[$type];

$st = db()->prepare($t['sql'] . " AND DATE({$t['date']}) BETWEEN ? AND ? ORDER BY {$t['date']} DESC");
$st->execute([$from, $to]);
$rows = $st->fetchAll();
$cols = $rows ? array_keys($rows[0]) : [];

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bu-blood-bank-' . $type . '-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 correctly
    fputcsv($out, $cols);
    foreach ($rows as $r) fputcsv($out, $r);
    exit;
}

page_start('Reports', 'reports');
?>
<form method="get" class="filters no-print">
  <label>Report
    <select name="type">
      <?php foreach ($types as $k => $v): ?><option value="<?= $k ?>" <?= $k === $type ? 'selected' : '' ?>><?= $v['title'] ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>From <input type="date" name="from" value="<?= $from ?>"></label>
  <label>To <input type="date" name="to" value="<?= $to ?>"></label>
  <button class="btn btn-sm">Show report</button>
</form>

<section class="panel report">
  <header class="report-head">
    <div>
      <h2><?= $t['title'] ?></h2>
      <p class="muted"><?= fmt_date($from) ?> to <?= fmt_date($to) ?>, <?= count($rows) ?> rows. Generated <?= date('j M Y, g:i A') ?> by <?= e($u['name']) ?>.</p>
    </div>
    <div class="no-print report-actions">
      <a class="btn btn-sm btn-ghost" href="?<?= e(http_build_query(['type' => $type, 'from' => $from, 'to' => $to, 'export' => 'csv'])) ?>">Export to Excel (CSV)</a>
      <button class="btn btn-sm btn-ghost" type="button" data-print>Save as PDF</button>
    </div>
  </header>
  <?php if (!$rows): ?>
    <p class="muted">No records in this date range.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><?php foreach ($cols as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr><?php foreach ($r as $c => $v): ?><td<?= strlen((string) $v) > 30 ? ' class="wrap"' : '' ?>><?= $c === 'Blood group' ? group_tag($v) : (valid_date((string) $v) ? fmt_date($v) : e($v)) ?></td><?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end();
