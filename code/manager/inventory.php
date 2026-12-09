<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('manager', 'admin');

$errors = [];
if (is_post()) {
    require_post_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $group = input('blood_group');
        $vol = (int) input('volume_ml');
        $coll = input('collection_date');
        $exp = input('expiry_date');
        $loc = input('storage_location');
        if (!in_array($group, BLOOD_GROUPS, true)) $errors['blood_group'] = 'Choose a group.';
        if (!in_array($vol, [350, 450], true)) $errors['volume_ml'] = 'Choose 350 or 450 ml.';
        if (!valid_date($coll) || $coll > date('Y-m-d')) $errors['collection_date'] = 'Enter a collection date that isn\'t in the future.';
        if ($exp === '' && valid_date($coll)) $exp = date('Y-m-d', strtotime($coll . ' +' . UNIT_SHELF_DAYS . ' days'));
        if (!valid_date($exp) || (valid_date($coll) && $exp <= $coll)) $errors['expiry_date'] = 'Expiry must be after collection.';
        elseif ($exp < date('Y-m-d')) $errors['expiry_date'] = 'This bag has already expired. Don\'t add it to stock.';
        if ($loc === '') $errors['storage_location'] = 'Enter where the bag is stored.';
        if (!$errors) {
            $code = next_unit_code();
            db()->prepare('INSERT INTO blood_units (unit_code, blood_group, volume_ml, collection_date, expiry_date, storage_location) VALUES (?,?,?,?,?,?)')
                ->execute([$code, $group, $vol, $coll, $exp, $loc]);
            flash('success', "Bag $code added to stock.");
            redirect('manager/inventory.php');
        }
    } elseif ($action === 'move') {
        $loc = input('storage_location');
        if ($loc !== '') {
            db()->prepare("UPDATE blood_units SET storage_location=? WHERE id=? AND status='available'")->execute([$loc, (int) $_POST['id']]);
            flash('success', 'Location updated.');
        }
        redirect('manager/inventory.php?' . http_build_query(array_intersect_key($_GET, ['group' => 1, 'filter' => 1])));
    } elseif ($action === 'unavailable') {
        $reason = input('reason');
        if ($reason === '') {
            flash('error', 'Give a reason when taking a bag out of stock.');
        } else {
            db()->prepare("UPDATE blood_units SET status='discarded', reason=? WHERE id=? AND status='available'")->execute([$reason, (int) $_POST['id']]);
            flash('info', 'Bag taken out of stock. It now shows under Expired & unavailable.');
        }
        redirect('manager/inventory.php');
    }
}

sweep_expired();
$group = in_array($_GET['group'] ?? '', BLOOD_GROUPS, true) ? $_GET['group'] : '';
$filter = $_GET['filter'] ?? 'available';
$where = ['1=1'];
$params = [];
if ($group) { $where[] = 'blood_group = ?'; $params[] = $group; }
if ($filter === 'available') $where[] = "status = 'available'";
if ($filter === 'soon') $where[] = "status = 'available' AND expiry_date <= CURDATE() + INTERVAL " . NEAR_EXPIRY_DAYS . ' DAY';
if ($filter === 'issued') $where[] = "status = 'issued'";
$st = db()->prepare('SELECT * FROM blood_units WHERE ' . implode(' AND ', $where) . ' ORDER BY status = "available" DESC, expiry_date LIMIT 300');
$st->execute($params);
$rows = $st->fetchAll();

page_start('Blood inventory', 'inventory');
?>
<?php stock_board(stock_by_group(), true); ?>

<details class="panel add-unit" <?= $errors ? 'open' : '' ?>>
  <summary><h2>Add a bag manually</h2></summary>
  <p class="muted">Bags from verified donations are added automatically. Use this for bags received from other blood banks or campus drives.</p>
  <form method="post" class="form grid3" novalidate data-validate>
    <?= csrf_field() ?><input type="hidden" name="action" value="add">
    <label>Blood group <?= blood_group_select('blood_group', $_POST['blood_group'] ?? null) ?><?= field_error($errors, 'blood_group') ?></label>
    <label>Volume
      <select name="volume_ml"><option value="450">450 ml</option><option value="350" <?= ($_POST['volume_ml'] ?? '') === '350' ? 'selected' : '' ?>>350 ml</option></select>
      <?= field_error($errors, 'volume_ml') ?>
    </label>
    <label>Storage location <input name="storage_location" value="<?= old('storage_location') ?>" placeholder="Fridge 1 / Shelf A" required<?= invalid($errors, 'storage_location') ?>><?= field_error($errors, 'storage_location') ?></label>
    <label>Collection date <input type="date" name="collection_date" max="<?= date('Y-m-d') ?>" value="<?= old('collection_date', date('Y-m-d')) ?>" required data-shelf="<?= UNIT_SHELF_DAYS ?>"<?= invalid($errors, 'collection_date') ?>><?= field_error($errors, 'collection_date') ?></label>
    <label>Expiry date <input type="date" name="expiry_date" value="<?= old('expiry_date') ?>"<?= invalid($errors, 'expiry_date') ?>><?= field_error($errors, 'expiry_date') ?: '<span class="hint">Leave blank for ' . UNIT_SHELF_DAYS . ' days after collection.</span>' ?></label>
    <div class="form-end"><button class="btn">Add bag</button></div>
  </form>
</details>

<form method="get" class="filters">
  <label>Group <?= blood_group_select('group', $group, false, 'All groups') ?></label>
  <label>Show
    <select name="filter">
      <?php foreach (['available' => 'In stock', 'soon' => 'Expiring within ' . NEAR_EXPIRY_DAYS . ' days', 'issued' => 'Issued', 'all' => 'Everything'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <button class="btn btn-ghost btn-sm">Apply</button>
</form>

<section class="panel">
  <p class="muted small"><?= count($rows) ?> bags</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Bag ID</th><th>Group</th><th>Volume</th><th>Collected</th><th>Expires</th><th>Location</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $d = days_until($r['expiry_date']); $avail = $r['status'] === 'available'; ?>
      <tr>
        <td><?= e($r['unit_code']) ?></td>
        <td><?= group_tag($r['blood_group']) ?></td>
        <td><?= $r['volume_ml'] ?> ml</td>
        <td><?= fmt_date($r['collection_date']) ?></td>
        <td class="<?= $avail && $d <= NEAR_EXPIRY_DAYS ? 'warn' : '' ?>"><?= fmt_date($r['expiry_date']) ?><?= $avail ? " <span class=\"muted small\">$d days</span>" : '' ?></td>
        <td>
          <?php if ($avail): ?>
          <form method="post" class="inline-edit"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <input name="storage_location" value="<?= e($r['storage_location']) ?>" aria-label="Storage location for <?= e($r['unit_code']) ?>"><button class="btn btn-sm btn-ghost">Save</button>
          </form>
          <?php else: ?><?= e($r['storage_location']) ?><?php endif; ?>
        </td>
        <td><?= pill($r['status']) ?></td>
        <td class="actions">
          <?php if ($avail): ?>
          <details class="pop">
            <summary class="btn btn-sm btn-ghost">Take out</summary>
            <form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="unavailable"><input type="hidden" name="id" value="<?= $r['id'] ?>">
              <label>Reason <input name="reason" required placeholder="Damaged bag, failed screening"></label>
              <button class="btn btn-sm btn-danger">Take out of stock</button>
            </form>
          </details>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_end();
