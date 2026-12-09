<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');

$a = staff_alerts();
$stock = stock_by_group();
$q = fn(string $sql) => (int) db()->query($sql)->fetchColumn();
$users = array_column(db()->query("SELECT role, COUNT(*) n FROM users WHERE status='active' GROUP BY role")->fetchAll(), 'n', 'role');

$inv = db()->query("SELECT blood_group,
        SUM(status='available') available, SUM(status='issued') issued,
        SUM(status IN ('expired','discarded')) wasted
    FROM blood_units GROUP BY blood_group")->fetchAll(PDO::FETCH_UNIQUE);

page_start('Admin overview', 'home');
?>
<div class="stats">
  <div class="stat"><span class="stat-n"><?= $users['donor'] ?? 0 ?></span><span class="stat-l">active donors</span></div>
  <div class="stat"><span class="stat-n"><?= $users['patient'] ?? 0 ?></span><span class="stat-l">patients</span></div>
  <div class="stat"><span class="stat-n"><?= array_sum(array_column($stock, 'units')) ?></span><span class="stat-l">bags in stock</span></div>
  <div class="stat"><span class="stat-n"><?= $q("SELECT COUNT(*) FROM blood_requests WHERE status IN ('issued','received')") ?></span><span class="stat-l">requests served</span></div>
</div>

<?php if ($a['pending_managers'] || $a['urgent_requests'] || $a['expired_unhandled']): ?>
<section class="todo">
  <h2>Needs attention</h2>
  <ul class="todo-list">
    <?php if ($a['pending_managers']): ?><li class="hot"><a href="<?= url('admin/managers.php') ?>"><b><?= $a['pending_managers'] ?></b> staff <?= $a['pending_managers'] > 1 ? 'accounts' : 'account' ?> waiting for approval</a></li><?php endif; ?>
    <?php if ($a['urgent_requests']): ?><li class="hot"><a href="<?= url('manager/requests.php') ?>"><b><?= $a['urgent_requests'] ?></b> urgent blood requests open</a></li><?php endif; ?>
    <?php if ($a['expired_unhandled']): ?><li><a href="<?= url('manager/expired.php') ?>"><b><?= $a['expired_unhandled'] ?></b> expired bags waiting for disposal</a></li><?php endif; ?>
  </ul>
</section>
<?php endif; ?>

<section class="panel">
  <h2>Inventory by group</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Group</th><th>Available</th><th>Expiring in <?= NEAR_EXPIRY_DAYS ?> days</th><th>Issued to date</th><th>Expired or discarded</th><th>Safety level</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($stock as $g => $s): $i = $inv[$g] ?? ['issued' => 0, 'wasted' => 0]; $lvl = stock_level($s); ?>
      <tr>
        <td><?= group_tag($g) ?></td>
        <td><?= $s['units'] ?> <span class="muted small"><?= number_format($s['ml']) ?> ml</span></td>
        <td class="<?= $s['near_expiry'] ? 'warn' : '' ?>"><?= $s['near_expiry'] ?></td>
        <td><?= (int) $i['issued'] ?></td>
        <td><?= (int) $i['wasted'] ?></td>
        <td><?= $s['min'] ?></td>
        <td><span class="pill pill-<?= ['ok' => 'go', 'low' => 'wait', 'out' => 'stop'][$lvl] ?>"><?= STOCK_LEVEL_WORDS[$lvl] ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <p><a href="<?= url('manager/inventory.php') ?>">Open full inventory</a> or <a href="<?= url('admin/reports.php?type=inventory') ?>">export an inventory report</a>.</p>
</section>
<?php page_end();
