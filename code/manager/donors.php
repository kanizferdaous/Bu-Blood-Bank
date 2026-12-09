<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('manager', 'admin');

if (is_post()) {
    require_post_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $note = mb_substr(input('note'), 0, 255) ?: null;
    $loc = input('storage_location') ?: 'Fridge 1';

    if ($action === 'appt_approve' || $action === 'appt_reject') {
        $status = $action === 'appt_approve' ? 'approved' : 'rejected';
        db()->prepare("UPDATE appointments SET status=?, note=? WHERE id=? AND status='pending'")->execute([$status, $note, $id]);
        flash('success', 'Appointment ' . $status . '.');
    } elseif ($action === 'appt_done') {
        // Donor came in and gave blood: record a verified donation and create the bag in one go.
        $pdo = db();
        $st = $pdo->prepare("SELECT a.*, u.dob, u.id uid FROM appointments a JOIN users u ON u.id = a.donor_id WHERE a.id=? AND a.status='approved'");
        $st->execute([$id]);
        if ($a = $st->fetch()) {
            $qty = (int) input('quantity_ml') === 350 ? 350 : 450;
            $elig = donor_eligibility(['id' => $a['donor_id'], 'dob' => $a['dob']]);
            if (!$elig['ok']) {
                flash('error', 'This donor is not eligible today: ' . $elig['reason']);
            } else {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO donations (donor_id, appointment_id, blood_group, donation_date, quantity_ml, status, remarks, verified_by)
                               VALUES (?,?,?,CURDATE(),?,'verified',?,?)")->execute([$a['donor_id'], $a['id'], $a['blood_group'], $qty, $note, $u['id']]);
                $don = ['id' => $pdo->lastInsertId(), 'blood_group' => $a['blood_group'], 'quantity_ml' => $qty, 'donation_date' => date('Y-m-d')];
                $code = create_unit_from_donation($don, $loc);
                $pdo->prepare("UPDATE appointments SET status='completed' WHERE id=?")->execute([$id]);
                $pdo->commit();
                flash('success', "Donation recorded. Bag $code added to stock.");
            }
        }
    } elseif ($action === 'don_verify') {
        $pdo = db();
        $st = $pdo->prepare("SELECT * FROM donations WHERE id=? AND status='pending'");
        $st->execute([$id]);
        if ($d = $st->fetch()) {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE donations SET status='verified', verified_by=?, remarks=COALESCE(?, remarks) WHERE id=?")->execute([$u['id'], $note, $id]);
            if ($d['appointment_id']) $pdo->prepare("UPDATE appointments SET status='completed' WHERE id=?")->execute([$d['appointment_id']]);
            $msg = 'Donation verified.';
            if (days_until(date('Y-m-d', strtotime($d['donation_date'] . ' +' . UNIT_SHELF_DAYS . ' days'))) >= 0 && isset($_POST['add_bag'])) {
                $msg .= ' Bag ' . create_unit_from_donation($d, $loc) . ' added to stock.';
            }
            $pdo->commit();
            flash('success', $msg);
        }
    } elseif ($action === 'don_reject') {
        db()->prepare("UPDATE donations SET status='rejected', verified_by=?, remarks=? WHERE id=? AND status='pending'")
            ->execute([$u['id'], $note ?? 'Not found in Medical Centre records', $id]);
        flash('info', 'Donation rejected.');
    }
    redirect('manager/donors.php');
}

$appts = db()->query("SELECT a.*, u.name, u.code FROM appointments a JOIN users u ON u.id=a.donor_id
    WHERE a.status IN ('pending','approved') ORDER BY a.preferred_date, a.preferred_time")->fetchAll();
$pending = db()->query("SELECT d.*, u.name, u.code FROM donations d JOIN users u ON u.id=d.donor_id WHERE d.status='pending' ORDER BY d.donation_date")->fetchAll();

$q = trim($_GET['q'] ?? '');
$group = in_array($_GET['group'] ?? '', BLOOD_GROUPS, true) ? $_GET['group'] : '';
$sql = "SELECT u.id, u.code, u.name, u.blood_group, u.phone, u.dob,
        MAX(CASE WHEN d.status='verified' THEN d.donation_date END) last_date,
        SUM(d.status='verified') n, SUM(CASE WHEN d.status='verified' THEN d.quantity_ml ELSE 0 END) ml
        FROM users u LEFT JOIN donations d ON d.donor_id = u.id
        WHERE u.role='donor'";
$p = [];
if ($q !== '') { $sql .= ' AND (u.name LIKE ? OR u.code LIKE ? OR u.phone LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
if ($group) { $sql .= ' AND u.blood_group = ?'; $p[] = $group; }
$sql .= ' GROUP BY u.id ORDER BY u.name LIMIT 300';
$st = db()->prepare($sql);
$st->execute($p);
$donors = $st->fetchAll();

page_start('Donor records', 'donors');
?>
<section class="panel">
  <h2>Appointments</h2>
  <?php if (!$appts): ?><p class="muted">No open appointments.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>When</th><th>Donor</th><th>Group</th><th>Contact</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($appts as $a): ?>
      <tr>
        <td><?= fmt_date($a['preferred_date']) ?><div class="muted small"><?= fmt_time($a['preferred_time']) ?></div></td>
        <td><?= e($a['name']) ?><div class="muted small"><?= e($a['code']) ?></div></td>
        <td><?= group_tag($a['blood_group']) ?></td>
        <td><?= e($a['contact']) ?></td>
        <td><?= pill($a['status']) ?></td>
        <td class="actions">
          <?php if ($a['status'] === 'pending'): ?>
            <form method="post" class="row-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>">
              <input name="note" placeholder="Note (optional)" aria-label="Note">
              <button name="action" value="appt_approve" class="btn btn-sm">Approve</button>
              <button name="action" value="appt_reject" class="btn btn-sm btn-ghost">Reject</button>
            </form>
          <?php else: ?>
            <details class="pop">
              <summary class="btn btn-sm">Record donation</summary>
              <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="action" value="appt_done">
                <label>Quantity <select name="quantity_ml"><option>450</option><option>350</option></select></label>
                <label>Store in <input name="storage_location" value="Fridge 1 / Shelf A"></label>
                <label>Remarks <input name="note"></label>
                <button class="btn btn-sm">Save donation and add bag</button>
              </form>
            </details>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="panel" id="verify">
  <h2>Donations logged by donors</h2>
  <?php if (!$pending): ?><p class="muted">Nothing to verify.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Donation</th><th>Donor</th><th>Group</th><th>Date</th><th>Quantity</th><th>Remarks</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($pending as $d): ?>
      <tr>
        <td>DN-<?= str_pad($d['id'], 4, '0', STR_PAD_LEFT) ?></td>
        <td><?= e($d['name']) ?><div class="muted small"><?= e($d['code']) ?></div></td>
        <td><?= group_tag($d['blood_group']) ?></td>
        <td><?= fmt_date($d['donation_date']) ?></td>
        <td><?= $d['quantity_ml'] ?> ml</td>
        <td class="muted wrap"><?= e($d['remarks']) ?></td>
        <td class="actions">
          <details class="pop">
            <summary class="btn btn-sm">Verify</summary>
            <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $d['id'] ?>"><input type="hidden" name="action" value="don_verify">
              <label class="radio"><input type="checkbox" name="add_bag" checked> Add the bag to stock</label>
              <label>Store in <input name="storage_location" value="Fridge 1 / Shelf A"></label>
              <button class="btn btn-sm">Verify donation</button>
            </form>
          </details>
          <form method="post" class="inline" data-confirm="Reject this donation record?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $d['id'] ?>">
            <button name="action" value="don_reject" class="btn btn-sm btn-ghost">Reject</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>All donors</h2>
  <form method="get" class="filters">
    <label>Search <input name="q" value="<?= e($q) ?>" placeholder="Name, student ID or phone"></label>
    <label>Group <?= blood_group_select('group', $group, false, 'All groups') ?></label>
    <button class="btn btn-ghost btn-sm">Search</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>Donor ID</th><th>Name</th><th>Student ID</th><th>Group</th><th>Phone</th><th>Last donation</th><th>Donations</th><th>Can donate</th></tr></thead>
    <tbody>
    <?php foreach ($donors as $d):
        $next = $d['last_date'] ? date('Y-m-d', strtotime($d['last_date'] . ' +' . DONATION_GAP_DAYS . ' days')) : null; ?>
      <tr>
        <td>D-<?= str_pad($d['id'], 4, '0', STR_PAD_LEFT) ?></td>
        <td><?= e($d['name']) ?></td>
        <td><?= e($d['code']) ?></td>
        <td><?= group_tag($d['blood_group']) ?></td>
        <td><?= e($d['phone']) ?></td>
        <td><?= fmt_date($d['last_date']) ?></td>
        <td><?= (int) $d['n'] ?> <span class="muted small"><?= (int) $d['ml'] ?> ml</span></td>
        <td><?= (!$next || $next <= date('Y-m-d')) ? '<span class="pill pill-go">Now</span>' : 'From ' . fmt_date($next) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_end();
