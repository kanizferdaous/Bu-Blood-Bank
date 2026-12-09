<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('donor');

$st = db()->prepare('SELECT d.*, b.unit_code FROM donations d LEFT JOIN blood_units b ON b.donation_id = d.id
                     WHERE d.donor_id = ? ORDER BY d.donation_date DESC, d.id DESC');
$st->execute([$u['id']]);
$rows = $st->fetchAll();

page_start('Donation history', 'history');
?>
<section class="panel">
  <?php if (!$rows): ?>
    <p>No donations yet. <a href="<?= url('donor/appointments.php') ?>">Book your first slot</a>.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Donation ID</th><th>Date</th><th>Group</th><th>Quantity</th><th>Status</th><th>Bag</th><th>Remarks</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>DN-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
        <td><?= fmt_date($r['donation_date']) ?></td>
        <td><?= group_tag($r['blood_group']) ?></td>
        <td><?= $r['quantity_ml'] ?> ml</td>
        <td><?= pill($r['status']) ?></td>
        <td><?= e($r['unit_code'] ?? '—') ?></td>
        <td class="muted wrap"><?= e($r['remarks'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end();
