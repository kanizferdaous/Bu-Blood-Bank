<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('donor');

$elig = donor_eligibility($u);
$stock = stock_by_group();
$mine = $stock[$u['blood_group']];

$st = db()->prepare("SELECT COUNT(*) n, COALESCE(SUM(quantity_ml),0) ml FROM donations WHERE donor_id = ? AND status = 'verified'");
$st->execute([$u['id']]);
$totals = $st->fetch();

$st = db()->prepare("SELECT * FROM appointments WHERE donor_id = ? AND status IN ('pending','approved') AND preferred_date >= CURDATE() ORDER BY preferred_date LIMIT 1");
$st->execute([$u['id']]);
$next = $st->fetch();

page_start('Overview', 'home');
?>
<section class="status-strip <?= $elig['ok'] ? 'is-ok' : 'is-wait' ?>">
  <div class="big-group"><?= group_tag($u['blood_group']) ?></div>
  <div>
    <?php if ($elig['ok']): ?>
      <h2>You can donate today.</h2>
      <p><?= $next ? 'You already have a slot booked below.' : 'Book a slot and the Medical Centre will confirm it.' ?></p>
      <?php if (!$next): ?><a class="btn" href="<?= url('donor/appointments.php') ?>">Book a donation slot</a><?php endif; ?>
    <?php elseif ($elig['next_date']): ?>
      <h2>You can donate again on <?= fmt_date($elig['next_date']) ?>.</h2>
      <p><?= e($elig['reason']) ?> That's <?= days_until($elig['next_date']) ?> days from today.</p>
    <?php else: ?>
      <h2>You can't donate right now.</h2>
      <p><?= e($elig['reason']) ?></p>
    <?php endif; ?>
  </div>
</section>

<div class="stats">
  <div class="stat"><span class="stat-n"><?= (int) $totals['n'] ?></span><span class="stat-l">verified donations</span></div>
  <div class="stat"><span class="stat-n"><?= number_format((int) $totals['ml']) ?></span><span class="stat-l">ml given in total</span></div>
  <div class="stat stat-<?= stock_level($mine) ?>">
    <span class="stat-n"><?= $mine['units'] ?></span>
    <span class="stat-l"><?= e($u['blood_group']) ?> bags on the shelf. <?= stock_level($mine) === 'ok' ? 'Stock is fine.' : 'Your group is needed.' ?></span>
  </div>
</div>

<section class="panel">
  <h2>Next appointment</h2>
  <?php if ($next): ?>
    <p><?= fmt_date($next['preferred_date']) ?> at <?= fmt_time($next['preferred_time']) ?>, BU Medical Centre. <?= pill($next['status']) ?></p>
    <?php if ($next['note']): ?><p class="muted">Note from staff: <?= e($next['note']) ?></p><?php endif; ?>
  <?php else: ?>
    <p class="muted">No appointment booked.</p>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>Shelf today</h2>
  <?php stock_board($stock, true); ?>
</section>
<?php page_end();
