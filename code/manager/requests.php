<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('manager', 'admin');

function load_request(int $id): ?array
{
    $st = db()->prepare('SELECT r.*, p.name patient_name, p.code patient_code FROM blood_requests r JOIN users p ON p.id = r.patient_id WHERE r.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

if (is_post()) {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $note = mb_substr(input('note'), 0, 255) ?: null;
    $r = load_request($id);
    $action = $_POST['action'] ?? '';

    if (!$r) {
        flash('error', 'That request no longer exists.');
    } elseif ($action === 'approve' && $r['status'] === 'pending') {
        db()->prepare("UPDATE blood_requests SET status='approved', staff_note=?, handled_by=? WHERE id=?")->execute([$note, $u['id'], $id]);
        flash('success', req_code($id) . ' approved.');
    } elseif ($action === 'reject' && in_array($r['status'], ['pending', 'approved'], true)) {
        if (!$note) {
            flash('error', 'Add a short reason so the patient knows why it was rejected.');
            redirect('manager/requests.php?view=' . $id);
        }
        db()->prepare("UPDATE blood_requests SET status='rejected', staff_note=?, handled_by=? WHERE id=?")->execute([$note, $u['id'], $id]);
        flash('info', req_code($id) . ' rejected.');
    } elseif ($action === 'issue' && in_array($r['status'], ['pending', 'approved'], true)) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $ids = array_map('intval', (array) ($_POST['unit_ids'] ?? []));
            // Re-check every bag is still available and compatible, locking the rows.
            $in = implode(',', array_fill(0, count($ids), '?')) ?: 'NULL';
            $st = $pdo->prepare("SELECT id, blood_group FROM blood_units WHERE id IN ($in) AND status='available' AND expiry_date >= CURDATE() FOR UPDATE");
            $st->execute($ids);
            $ok = $st->fetchAll();
            $compatible = array_filter($ok, fn($b) => in_array($b['blood_group'], COMPATIBLE_DONORS[$r['blood_group']], true));
            if (count($ids) !== (int) $r['units_required'] || count($compatible) !== count($ids)) {
                throw new RuntimeException('Some bags were issued or expired a moment ago. Review the new selection and issue again.');
            }
            $pdo->prepare("UPDATE blood_units SET status='issued', request_id=? WHERE id IN ($in)")->execute(array_merge([$id], $ids));
            $pdo->prepare("UPDATE blood_requests SET status='issued', issued_at=NOW(), handled_by=?, staff_note=COALESCE(?, staff_note) WHERE id=?")
                ->execute([$u['id'], $note, $id]);
            $pdo->commit();
            flash('success', 'Issued ' . count($ids) . ' bags for ' . req_code($id) . '.');
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            flash('error', $ex->getMessage());
            redirect('manager/requests.php?view=' . $id);
        }
    }
    redirect('manager/requests.php');
}

$stock = stock_by_group();
$view = isset($_GET['view']) ? load_request((int) $_GET['view']) : null;
$show = $_GET['show'] ?? 'open';

$where = $show === 'open' ? "WHERE r.status IN ('pending','approved')" : '';
$rows = db()->query("SELECT r.*, p.name patient_name, p.code patient_code FROM blood_requests r JOIN users p ON p.id = r.patient_id $where
    ORDER BY FIELD(r.status,'pending','approved','issued','received','rejected','cancelled'), r.urgency = 'urgent' DESC, r.required_date, r.created_at
    LIMIT 200")->fetchAll();

page_start('Blood requests', 'requests');

if ($view):
    $plan = in_array($view['status'], ['pending', 'approved'], true) ? allocate_units($view['blood_group'], (int) $view['units_required']) : [];
?>
<p><a href="<?= url('manager/requests.php') ?>">Back to all requests</a></p>
<section class="panel">
  <div class="req-head">
    <?= group_tag($view['blood_group']) ?>
    <div>
      <h2><?= req_code($view['id']) ?>: <?= $view['units_required'] ?> bags of <?= e($view['blood_group']) ?> for <?= e($view['patient_name']) ?></h2>
      <p class="muted"><?= e($view['patient_code']) ?>, needed by <?= fmt_date($view['required_date']) ?> at <?= e($view['hospital']) ?>, call <?= e($view['contact']) ?></p>
    </div>
    <div class="req-pills"><?php if ($view['urgency'] === 'urgent') echo pill('urgent'); ?><?= pill($view['status']) ?></div>
  </div>

  <?php if (in_array($view['status'], ['pending', 'approved'], true)): ?>
    <?php if ($plan): ?>
      <h3>Bags to issue</h3>
      <p class="muted">Picked automatically: exact group first, then compatible groups, soonest expiry first so nothing goes to waste.</p>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $view['id'] ?>"><input type="hidden" name="action" value="issue">
        <div class="table-wrap"><table>
          <thead><tr><th>Bag</th><th>Group</th><th>Volume</th><th>Expires</th><th>Location</th></tr></thead>
          <tbody>
          <?php foreach ($plan as $b): $d = days_until($b['expiry_date']); ?>
            <tr>
              <td><input type="hidden" name="unit_ids[]" value="<?= $b['id'] ?>"><?= e($b['unit_code']) ?></td>
              <td><?= group_tag($b['blood_group']) ?><?= $b['blood_group'] !== $view['blood_group'] ? ' <span class="muted small">compatible</span>' : '' ?></td>
              <td><?= $b['volume_ml'] ?> ml</td>
              <td class="<?= $d <= NEAR_EXPIRY_DAYS ? 'warn' : '' ?>"><?= fmt_date($b['expiry_date']) ?> (<?= $d ?> days)</td>
              <td><?= e($b['storage_location']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
        <label>Note to patient <small>optional</small><input name="note" maxlength="255" placeholder="Collect from Medical Centre counter 2"></label>
        <button class="btn">Issue <?= count($plan) ?> bags</button>
      </form>
    <?php else: ?>
      <div class="flash flash-error">Not enough compatible bags on the shelf. You can approve it now and issue once donations come in, or reject with a reason.</div>
    <?php endif; ?>

    <div class="split-actions">
      <?php if ($view['status'] === 'pending'): ?>
      <form method="post" class="form"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $view['id'] ?>"><input type="hidden" name="action" value="approve">
        <label>Note <small>optional</small><input name="note" maxlength="255"></label>
        <button class="btn btn-ghost">Approve without issuing</button>
      </form>
      <?php endif; ?>
      <form method="post" class="form"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $view['id'] ?>"><input type="hidden" name="action" value="reject">
        <label>Reason for rejecting<input name="note" maxlength="255" required></label>
        <button class="btn btn-danger">Reject request</button>
      </form>
    </div>
  <?php else: ?>
    <?php if ($view['staff_note']): ?><p class="note"><?= e($view['staff_note']) ?></p><?php endif; ?>
  <?php endif; ?>
</section>
<?php else: ?>

<div class="seg seg-left">
  <a href="?show=open" class="<?= $show === 'open' ? 'on' : '' ?>">Open</a>
  <a href="?show=all" class="<?= $show === 'all' ? 'on' : '' ?>">All</a>
</div>

<section class="panel">
  <?php if (!$rows): ?>
    <p class="muted">No open requests.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Request</th><th>Patient</th><th>Group</th><th>Bags</th><th>Needed by</th><th>Hospital</th><th>Can fill?</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $have = array_sum(array_map(fn($g) => $stock[$g]['units'], COMPATIBLE_DONORS[$r['blood_group']]));
        $open = in_array($r['status'], ['pending', 'approved'], true); ?>
      <tr class="<?= $r['urgency'] === 'urgent' && $open ? 'row-hot' : '' ?>">
        <td><?= req_code($r['id']) ?></td>
        <td><?= e($r['patient_name']) ?><div class="muted small"><?= e($r['contact']) ?></div></td>
        <td><?= group_tag($r['blood_group']) ?></td>
        <td><?= $r['units_required'] ?></td>
        <td><?= fmt_date($r['required_date']) ?></td>
        <td><?= e($r['hospital']) ?></td>
        <td><?= $open ? ($stock[$r['blood_group']]['units'] >= $r['units_required'] ? 'Yes' : ($have >= $r['units_required'] ? 'With compatible' : '<span class="warn">No</span>')) : '' ?></td>
        <td><?php if ($r['urgency'] === 'urgent' && $open) echo pill('urgent') . ' '; ?><?= pill($r['status']) ?></td>
        <td class="actions"><a class="btn btn-sm<?= $open ? '' : ' btn-ghost' ?>" href="?view=<?= $r['id'] ?>"><?= $open ? 'Handle' : 'View' ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif;
page_end();
