<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/users_admin.php';
$u = require_role('admin');
handle_user_status('donor', 'admin/donors.php');

$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, (SELECT COUNT(*) FROM donations d WHERE d.donor_id=u.id AND d.status='verified') n,
        (SELECT MAX(donation_date) FROM donations d WHERE d.donor_id=u.id AND d.status='verified') last_date
        FROM users u WHERE role='donor'";
$p = [];
if ($q !== '') { $sql .= ' AND (name LIKE ? OR code LIKE ? OR phone LIKE ? OR email LIKE ?)'; $p = array_fill(0, 4, "%$q%"); }
$st = db()->prepare($sql . ' ORDER BY created_at DESC LIMIT 300');
$st->execute($p);
$rows = $st->fetchAll();

page_start('Manage donors', 'a-donors');
?>
<form method="get" class="filters">
  <label>Search <input name="q" value="<?= e($q) ?>" placeholder="Name, student ID, phone or email"></label>
  <button class="btn btn-ghost btn-sm">Search</button>
</form>
<section class="panel">
  <div class="table-wrap"><table>
    <thead><tr><th>Donor ID</th><th>Name</th><th>Student ID</th><th>Blood group</th><th>Phone</th><th>Donations</th><th>Account</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>D-<?= str_pad($r['id'], 4, '0', STR_PAD_LEFT) ?></td>
        <td><?= e($r['name']) ?><div class="muted small"><?= e($r['email']) ?></div></td>
        <td><?= e($r['code']) ?></td>
        <td>
          <form method="post" class="inline-edit"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="action" value="group">
            <?= str_replace('<select', '<select aria-label="Blood group" data-autosubmit', blood_group_select('blood_group', $r['blood_group'])) ?>
            <noscript><button class="btn btn-sm btn-ghost">Save</button></noscript>
          </form>
        </td>
        <td><?= e($r['phone']) ?></td>
        <td><?= (int) $r['n'] ?><div class="muted small">Last <?= fmt_date($r['last_date']) ?></div></td>
        <td><?= pill($r['status']) ?></td>
        <td class="actions"><?= status_buttons($r) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_end();
