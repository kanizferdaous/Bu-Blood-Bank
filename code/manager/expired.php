<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('manager', 'admin');

if (is_post()) {
    require_post_csrf();
    $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare("UPDATE blood_units SET status='discarded', reason=CONCAT(COALESCE(reason,'Expired'), ', disposed ', DATE_FORMAT(CURDATE(), '%d %b %Y'))
                             WHERE status='expired' AND id IN ($in)");
        $st->execute($ids);
        $n = $st->rowCount();
        flash('success', $n . ($n === 1 ? ' bag' : ' bags') . ' marked as disposed.');
    }
    redirect('manager/expired.php');
}

sweep_expired();
$expired = db()->query("SELECT * FROM blood_units WHERE status='expired' ORDER BY expiry_date")->fetchAll();
$gone = db()->query("SELECT * FROM blood_units WHERE status='discarded' ORDER BY id DESC LIMIT 100")->fetchAll();

page_start('Expired & unavailable blood', 'expired');
?>
<section class="panel">
  <h2>Expired, waiting for disposal</h2>
  <p class="muted">Bags move here on their own the day after their expiry date. Dispose of them following biohazard procedure, then confirm here.</p>
  <?php if (!$expired): ?>
    <p>Nothing to dispose.</p>
  <?php else: ?>
  <form method="post" data-confirm="Confirm these bags have been physically disposed of?">
    <?= csrf_field() ?>
    <div class="table-wrap"><table>
      <thead><tr><th><input type="checkbox" data-check-all aria-label="Select all"></th><th>Bag ID</th><th>Group</th><th>Quantity</th><th>Expired on</th><th>Location</th><th>Status</th><th>Reason</th></tr></thead>
      <tbody>
      <?php foreach ($expired as $r): ?>
        <tr>
          <td><input type="checkbox" name="ids[]" value="<?= $r['id'] ?>" checked aria-label="Select <?= e($r['unit_code']) ?>"></td>
          <td><?= e($r['unit_code']) ?></td><td><?= group_tag($r['blood_group']) ?></td><td><?= $r['volume_ml'] ?> ml</td>
          <td><?= fmt_date($r['expiry_date']) ?></td><td><?= e($r['storage_location']) ?></td><td><?= pill($r['status']) ?></td><td><?= e($r['reason']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <button class="btn">Confirm disposal</button>
  </form>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>Disposed and unavailable</h2>
  <?php if (!$gone): ?><p class="muted">None yet.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Bag ID</th><th>Group</th><th>Quantity</th><th>Expiry date</th><th>Status</th><th>Reason</th></tr></thead>
    <tbody>
    <?php foreach ($gone as $r): ?>
      <tr><td><?= e($r['unit_code']) ?></td><td><?= group_tag($r['blood_group']) ?></td><td><?= $r['volume_ml'] ?> ml</td>
        <td><?= fmt_date($r['expiry_date']) ?></td><td><?= pill($r['status']) ?></td><td><?= e($r['reason']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end();
