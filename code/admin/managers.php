<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/users_admin.php';
$u = require_role('admin');
handle_user_status('manager', 'admin/managers.php');

$rows = db()->query("SELECT * FROM users WHERE role='manager' ORDER BY status='pending' DESC, name")->fetchAll();

page_start('Manage staff', 'a-managers');
?>
<section class="panel">
  <p class="muted">Inventory managers register themselves. Approve only people you know work at the BU Medical Centre.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Employee ID</th><th>Name</th><th>Designation</th><th>Email</th><th>Phone</th><th>Registered</th><th>Account</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="<?= $r['status'] === 'pending' ? 'row-hot' : '' ?>">
        <td><?= e($r['code']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['designation']) ?></td>
        <td><?= e($r['email']) ?></td><td><?= e($r['phone']) ?></td><td><?= fmt_date($r['created_at']) ?></td>
        <td><?= pill($r['status']) ?></td><td class="actions"><?= status_buttons($r) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_end();
