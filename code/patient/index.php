<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('patient');

$st = db()->prepare("SELECT status, COUNT(*) n FROM blood_requests WHERE patient_id = ? GROUP BY status");
$st->execute([$u['id']]);
$counts = array_column($st->fetchAll(), 'n', 'status');
$open = ($counts['pending'] ?? 0) + ($counts['approved'] ?? 0);
$toReceive = $counts['issued'] ?? 0;

page_start('Overview', 'home');
?>
<section class="status-strip <?= $toReceive ? 'is-ok' : '' ?>">
  <div>
    <?php if ($toReceive): ?>
      <h2>Blood has been issued for <?= $toReceive ?> of your requests.</h2>
      <p>Confirm when it reaches the hospital so the blood bank can close the request.</p>
      <a class="btn" href="<?= url('patient/requests.php') ?>">See issued requests</a>
    <?php elseif ($open): ?>
      <h2>You have <?= $open ?> open <?= $open > 1 ? 'requests' : 'request' ?>.</h2>
      <p>Staff handle urgent requests first. You'll see each step as it happens.</p>
      <a class="btn btn-ghost" href="<?= url('patient/requests.php') ?>">Track requests</a>
    <?php else: ?>
      <h2>Need blood?</h2>
      <p>Check what's on the shelf first, then send a request with the hospital and date.</p>
      <a class="btn" href="<?= url('patient/availability.php') ?>">Check availability</a>
    <?php endif; ?>
  </div>
</section>

<section class="panel">
  <h2>Shelf today</h2>
  <?php stock_board(stock_by_group(), true); ?>
</section>
<?php page_end();
