<?php
require __DIR__ . '/includes/bootstrap.php';

$stock = stock_by_group();
$total = array_sum(array_column($stock, 'units'));
$low = array_keys(array_filter($stock, fn($s) => stock_level($s) !== 'ok'));
$donors = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='donor' AND status='active'")->fetchColumn();
$served = (int) db()->query("SELECT COUNT(*) FROM blood_requests WHERE status IN ('issued','received')")->fetchColumn();

page_start('Live blood stock', '', true);
?>
<section class="hero" id="stock">
  <div class="hero-text">
    <h1>Blood on the shelf at Bangladesh University, right now.</h1>
    <p class="lede">
      <?= $total ?> bags are ready at the BU Medical Centre.
      <?php if ($low): ?>
        We are short on <?= e(implode(', ', $low)) ?>. If that's your group, your donation goes straight to someone waiting.
      <?php else: ?>
        Every group is above its safety level today.
      <?php endif; ?>
    </p>
    <div class="hero-actions">
      <a class="btn" href="<?= url('register.php?role=donor') ?>">Become a donor</a>
      <a class="btn btn-ghost" href="<?= url('register.php?role=patient') ?>">Request blood</a>
    </div>
    <dl class="hero-meta">
      <div><dt>Student donors</dt><dd><?= $donors ?></dd></div>
      <div><dt>Requests served</dt><dd><?= $served ?></dd></div>
    </dl>
  </div>
  <?php stock_board($stock); ?>
  <p class="board-note">Bag label colours follow the ISBT 128 standard used on real blood bags: O blue, A yellow, B pink, AB white. Updated <?= date('j M Y, g:i A') ?>.</p>
</section>

<section class="how" id="how">
  <h2>How it works</h2>
  <div class="paths">
    <div class="path">
      <h3>If you want to donate</h3>
      <p>Register with your BU student ID and blood group. Book a slot at the Medical Centre. After the donation is checked, it shows in your history and you'll see the next date you can give again, <?= DONATION_GAP_DAYS ?> days later.</p>
    </div>
    <div class="path">
      <h3>If you need blood</h3>
      <p>Check what's on the shelf for your group, including groups your body can safely accept. Send a request with the hospital and date. Mark it urgent and it goes to the top of the staff queue.</p>
    </div>
    <div class="path">
      <h3>If you run the bank</h3>
      <p>Inventory managers verify donations into bags, issue the bags closest to expiry first, and clear out expired ones. Admins manage accounts and export reports.</p>
    </div>
  </div>
</section>

<section class="compat">
  <h2>Who can receive from whom</h2>
  <p>Red cells only. Read across: a patient with the group on the left can safely receive the groups ticked.</p>
  <div class="table-wrap">
  <table class="matrix">
    <thead><tr><th scope="col">Patient</th><?php foreach (BLOOD_GROUPS as $g): ?><th scope="col"><?= group_tag($g) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach (BLOOD_GROUPS as $r): ?>
      <tr><th scope="row"><?= group_tag($r) ?></th>
      <?php foreach (BLOOD_GROUPS as $d): $ok = in_array($d, COMPATIBLE_DONORS[$r], true); ?>
        <td class="<?= $ok ? 'yes' : '' ?>"><?= $ok ? '<span aria-label="compatible">●</span>' : '<span class="sr">no</span>' ?></td>
      <?php endforeach; ?></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
<?php page_end();
