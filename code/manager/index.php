<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('manager', 'admin');
if ($u['role'] === 'admin') redirect('admin/index.php');

$a = staff_alerts();
unset($a['pending_managers']); // admin's job
$stock = stock_by_group();
$low = array_filter($stock, fn($s) => stock_level($s) !== 'ok');

page_start('Overview', 'home');
?>
<section class="todo">
  <h2>Needs attention</h2>
  <ul class="todo-list">
    <?php if ($a['urgent_requests']): ?>
      <li class="hot"><a href="<?= url('manager/requests.php') ?>"><b><?= $a['urgent_requests'] ?></b> urgent blood <?= $a['urgent_requests'] > 1 ? 'requests' : 'request' ?> waiting</a></li>
    <?php endif; ?>
    <?php if ($a['pending_requests'] - $a['urgent_requests'] > 0): ?>
      <li><a href="<?= url('manager/requests.php') ?>"><b><?= $a['pending_requests'] - $a['urgent_requests'] ?></b> other open requests</a></li>
    <?php endif; ?>
    <?php if ($a['expired_unhandled']): ?>
      <li class="hot"><a href="<?= url('manager/expired.php') ?>"><b><?= $a['expired_unhandled'] ?></b> expired <?= $a['expired_unhandled'] > 1 ? 'bags' : 'bag' ?> to dispose</a></li>
    <?php endif; ?>
    <?php if ($a['near_expiry']): ?>
      <li><a href="<?= url('manager/inventory.php?filter=soon') ?>"><b><?= $a['near_expiry'] ?></b> <?= $a['near_expiry'] > 1 ? 'bags expire' : 'bag expires' ?> within <?= NEAR_EXPIRY_DAYS ?> days, issue these first</a></li>
    <?php endif; ?>
    <?php if ($a['pending_appts']): ?>
      <li><a href="<?= url('manager/donors.php') ?>"><b><?= $a['pending_appts'] ?></b> donation <?= $a['pending_appts'] > 1 ? 'appointments' : 'appointment' ?> to confirm</a></li>
    <?php endif; ?>
    <?php if ($a['pending_donations']): ?>
      <li><a href="<?= url('manager/donors.php#verify') ?>"><b><?= $a['pending_donations'] ?></b> logged <?= $a['pending_donations'] > 1 ? 'donations' : 'donation' ?> to verify</a></li>
    <?php endif; ?>
    <?php foreach ($low as $g => $s): ?>
      <li><span><?= group_tag($g) ?> <?= $s['units'] ? 'is below its safety level of ' . $s['min'] . ' bags' : 'is out of stock' ?></span></li>
    <?php endforeach; ?>
    <?php if (!array_filter($a) && !$low): ?><li>All clear. Nothing waiting on you.</li><?php endif; ?>
  </ul>
</section>

<section class="panel">
  <h2>Shelf</h2>
  <?php stock_board($stock, true); ?>
</section>
<?php page_end();
