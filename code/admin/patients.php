<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/users_admin.php';
$u = require_role('admin');
handle_user_status('patient', 'admin/patients.php');

$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, COUNT(r.id) n, SUM(r.status IN ('issued','received')) served FROM users u
        LEFT JOIN blood_requests r ON r.patient_id = u.id WHERE u.role='patient'";
$p = [];
if ($q !== '') { $sql .= ' AND (u.name LIKE ? OR u.code LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)'; $p = array_fill(0, 4, "%$q%"); }
$st = db()->prepare($sql . ' GROUP BY u.id ORDER BY u.created_at DESC LIMIT 300');
$st->execute($p);
$rows = $st->fetchAll();

$history = [];
if ($rows) {
    $ids = array_column($rows, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = db()->prepare("SELECT * FROM blood_requests WHERE patient_id IN ($in) ORDER BY created_at DESC");
    $st->execute($ids);
    foreach ($st as $r) $history[$r['patient_id']][] = $r;
}

page_start('Manage patients', 'a-patients');
?>
<form method="get" class="filters">
  <label>Search <input name="q" value="<?= e($q) ?>" placeholder="Name, patient ID, phone or email"></label>
  <button class="btn btn-ghost btn-sm">Search</button>
</form>
<section class="panel">
  <div class="table-wrap"><table>
    <thead><tr><th>Patient ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Request history</th><th>Account</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['code']) ?></td>
        <td><?= e($r['name']) ?></td>
        <td><?= e($r['phone']) ?></td>
        <td><?= e($r['email']) ?></td>
        <td>
          <?php if (!empty($history[$r['id']])): ?>
          <details>
            <summary><?= (int) $r['n'] ?> requests, <?= (int) $r['served'] ?> served</summary>
            <ul class="mini-list">
              <?php foreach ($history[$r['id']] as $h): ?>
                <li><?= req_code($h['id']) ?> <?= group_tag($h['blood_group']) ?> <?= $h['units_required'] ?> bags, <?= fmt_date($h['created_at']) ?> <?= pill($h['status']) ?></li>
              <?php endforeach; ?>
            </ul>
          </details>
          <?php else: ?><span class="muted">None</span><?php endif; ?>
        </td>
        <td><?= pill($r['status']) ?></td>
        <td class="actions"><?= status_buttons($r) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_end();
