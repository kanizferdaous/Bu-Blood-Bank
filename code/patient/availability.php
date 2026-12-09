<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('patient');

$stock = stock_by_group();
$group = $_GET['blood_group'] ?? '';
$need = max(1, min(MAX_UNITS_PER_REQUEST, (int) ($_GET['units'] ?? 1)));
$result = null;

if (in_array($group, BLOOD_GROUPS, true)) {
    $exact = $stock[$group]['units'];
    $compat = [];
    foreach (COMPATIBLE_DONORS[$group] as $g) {
        if ($g !== $group && $stock[$g]['units'] > 0) $compat[$g] = $stock[$g]['units'];
    }
    $total = $exact + array_sum($compat);
    $result = [
        'exact' => $exact,
        'compat' => $compat,
        'total' => $total,
        'status' => $exact >= $need ? 'available' : ($total >= $need ? 'compatible' : 'short'),
    ];
}

page_start('Check blood availability', 'avail');
?>
<section class="panel">
  <form method="get" class="form inline-form">
    <label>Blood group <?= blood_group_select('blood_group', $group) ?></label>
    <label>Bags needed
      <input type="number" name="units" min="1" max="<?= MAX_UNITS_PER_REQUEST ?>" value="<?= $need ?>" required>
    </label>
    <button class="btn">Check</button>
  </form>
</section>

<?php if ($result): ?>
<section class="result result-<?= $result['status'] ?>" aria-live="polite">
  <div class="result-head">
    <?= group_tag($group) ?>
    <h2><?= match ($result['status']) {
        'available'  => "Yes. $need " . ($need > 1 ? 'bags' : 'bag') . " of $group can be given.",
        'compatible' => "Yes, using compatible groups.",
        'short'      => "Not enough on the shelf right now.",
    } ?></h2>
  </div>
  <dl class="facts">
    <div><dt>Required</dt><dd><?= $need ?> bags</dd></div>
    <div><dt>Exact <?= e($group) ?> available</dt><dd><?= $result['exact'] ?> bags</dd></div>
    <div><dt>Including compatible groups</dt><dd><?= $result['total'] ?> bags</dd></div>
  </dl>
  <?php if ($result['compat']): ?>
    <p>Compatible groups on the shelf:
      <?php foreach ($result['compat'] as $g => $n): ?><?= group_tag($g) ?> <?= $n ?> &nbsp; <?php endforeach; ?>
    </p>
  <?php endif; ?>
  <?php if ($result['status'] === 'compatible'): ?>
    <p class="muted">Staff use exact <?= e($group) ?> first and only fill the rest with groups that are safe for you. Your doctor will cross-match before transfusion.</p>
  <?php elseif ($result['status'] === 'short'): ?>
    <p class="muted">You can still send a request. Staff see it, and marking it urgent puts it at the top of their queue while they reach donors.</p>
  <?php endif; ?>
  <a class="btn" href="<?= url('patient/request.php?blood_group=' . urlencode($group) . '&units=' . $need) ?>">Request <?= $need ?> <?= $need > 1 ? 'bags' : 'bag' ?> of <?= e($group) ?></a>
</section>
<?php endif; ?>

<section class="panel">
  <h2>Everything on the shelf</h2>
  <?php stock_board($stock, true); ?>
</section>
<?php page_end();
