<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('patient');

if (is_post()) {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($action === 'cancel') {
        db()->prepare("UPDATE blood_requests SET status='cancelled' WHERE id=? AND patient_id=? AND status='pending'")->execute([$id, $u['id']]);
        flash('info', 'Request cancelled.');
    } elseif ($action === 'received') {
        $st = db()->prepare("UPDATE blood_requests SET status='received', received_at=NOW() WHERE id=? AND patient_id=? AND status='issued'");
        $st->execute([$id, $u['id']]);
        if ($st->rowCount()) flash('success', 'Marked as received. We hope the treatment goes well.');
    }
    redirect('patient/requests.php');
}

$st = db()->prepare('SELECT r.*, COUNT(b.id) issued_units, GROUP_CONCAT(CONCAT(b.unit_code, " (", b.blood_group, ")") ORDER BY b.unit_code SEPARATOR ", ") bags
    FROM blood_requests r LEFT JOIN blood_units b ON b.request_id = r.id
    WHERE r.patient_id = ? GROUP BY r.id ORDER BY r.created_at DESC');
$st->execute([$u['id']]);
$rows = $st->fetchAll();

function approval_status(string $s): string
{
    return match ($s) {
        'pending' => 'pending',
        'rejected' => 'rejected',
        'cancelled' => 'cancelled',
        default => 'approved',
    };
}

page_start('My requests', 'requests');
?>
<?php if (!$rows): ?>
  <section class="panel"><p>No requests yet. <a href="<?= url('patient/request.php') ?>">Request blood</a>.</p></section>
<?php endif; ?>

<?php foreach ($rows as $r): $code = req_code($r['id']); ?>
<article class="req req-<?= $r['status'] ?>">
  <header class="req-head">
    <?= group_tag($r['blood_group']) ?>
    <div>
      <h2><?= $code ?>: <?= $r['units_required'] ?> <?= $r['units_required'] > 1 ? 'bags' : 'bag' ?> of <?= e($r['blood_group']) ?></h2>
      <p class="muted">Needed by <?= fmt_date($r['required_date']) ?> at <?= e($r['hospital']) ?></p>
    </div>
    <div class="req-pills"><?php if ($r['urgency'] === 'urgent') echo pill('urgent'); ?><?= pill($r['status']) ?></div>
  </header>

  <ol class="track" aria-label="Progress">
    <?php
    $steps = ['pending' => 'Sent', 'approved' => 'Approved', 'issued' => 'Bags issued', 'received' => 'Received'];
    $order = array_keys($steps);
    $at = array_search($r['status'], $order, true);
    foreach ($steps as $k => $label):
        $i = array_search($k, $order, true);
        $cls = ($at !== false && $i <= $at) ? 'done' : '';
        if (in_array($r['status'], ['rejected', 'cancelled'], true)) $cls = $i === 0 ? 'done' : 'off';
    ?>
      <li class="<?= $cls ?>"><?= $label ?></li>
    <?php endforeach; ?>
  </ol>

  <dl class="facts">
    <div><dt>Request date</dt><dd><?= fmt_date($r['created_at']) ?></dd></div>
    <div><dt>Approval status</dt><dd><?= pill(approval_status($r['status'])) ?></dd></div>
    <?php if ($r['issued_units']): ?>
      <div><dt>Quantity received</dt><dd><?= $r['issued_units'] ?> bags</dd></div>
      <div><dt>Bags</dt><dd><?= e($r['bags']) ?></dd></div>
      <div><dt>Receiving location</dt><dd><?= e($r['hospital']) ?></dd></div>
      <div><dt>Receiving date</dt><dd><?= fmt_date($r['received_at'] ?? $r['issued_at']) ?></dd></div>
    <?php endif; ?>
  </dl>
  <?php if ($r['staff_note']): ?><p class="note">Note from the blood bank: <?= e($r['staff_note']) ?></p><?php endif; ?>

  <div class="req-actions">
    <?php if ($r['status'] === 'issued'): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="received">
        <button class="btn">Confirm blood received</button></form>
    <?php elseif ($r['status'] === 'pending'): ?>
      <form method="post" data-confirm="Cancel request <?= $code ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="cancel">
        <button class="btn btn-ghost btn-sm">Cancel request</button></form>
    <?php endif; ?>
  </div>
</article>
<?php endforeach; ?>
<?php page_end();
