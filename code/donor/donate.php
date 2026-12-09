<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('donor');

$errors = [];
$last = last_donation_date((int) $u['id']);

// Approved/completed appointments that can be linked to a donation record
$st = db()->prepare("SELECT a.* FROM appointments a
    LEFT JOIN donations d ON d.appointment_id = a.id
    WHERE a.donor_id = ? AND a.status IN ('approved','completed') AND a.preferred_date <= CURDATE() AND d.id IS NULL
    ORDER BY a.preferred_date DESC");
$st->execute([$u['id']]);
$appts = $st->fetchAll();

$st = db()->prepare("SELECT COUNT(*) FROM donations WHERE donor_id = ? AND status = 'pending'");
$st->execute([$u['id']]);
$hasPending = (int) $st->fetchColumn() > 0;

if (is_post()) {
    require_post_csrf();
    $date = input('donation_date');
    $qty = (int) input('quantity_ml');
    $apptId = (int) input('appointment_id') ?: null;
    $remarks = mb_substr(input('remarks'), 0, 255);

    if ($hasPending) $errors['form'] = 'You already have a donation waiting for staff to verify.';
    if (!valid_date($date)) $errors['donation_date'] = 'Choose the date you donated.';
    elseif ($date > date('Y-m-d')) $errors['donation_date'] = 'The date can\'t be in the future.';
    elseif ($date < date('Y-m-d', strtotime('-30 days'))) $errors['donation_date'] = 'Only donations from the last 30 days can be logged here. Ask staff to add older ones.';
    elseif ($last && $date < date('Y-m-d', strtotime($last . ' +' . DONATION_GAP_DAYS . ' days'))) {
        $errors['donation_date'] = 'This is less than ' . DONATION_GAP_DAYS . ' days after your last verified donation (' . fmt_date($last) . ').';
    }
    if (!in_array($qty, [350, 450], true)) $errors['quantity_ml'] = 'Choose 350 ml or 450 ml.';
    if ($apptId && !in_array($apptId, array_column($appts, 'id'))) $errors['appointment_id'] = 'Pick one of your own appointments.';

    if (!$errors) {
        db()->prepare('INSERT INTO donations (donor_id, appointment_id, blood_group, donation_date, quantity_ml, remarks) VALUES (?,?,?,?,?,?)')
            ->execute([$u['id'], $apptId, $u['blood_group'], $date, $qty, $remarks ?: null]);
        flash('success', 'Donation logged. It appears in your history as Pending until staff verify it.');
        redirect('donor/history.php');
    }
}

page_start('Log a donation', 'donate');
?>
<section class="panel narrow">
  <h2>Record a donation you made</h2>
  <p class="muted">Gave blood at the Medical Centre or a campus drive? Log it here. Staff check it against their records, then it counts toward your history and your next eligible date.</p>
  <?php if (!empty($errors['form'])): ?><div class="flash flash-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <?php if ($hasPending): ?>
    <p>You have a donation waiting to be verified. <a href="<?= url('donor/history.php') ?>">See your history</a>.</p>
  <?php else: ?>
  <form method="post" class="form grid2" novalidate data-validate>
    <?= csrf_field() ?>
    <label>Donor ID <input value="<?= e($u['code']) ?>" readonly></label>
    <label>Blood group <input value="<?= e($u['blood_group']) ?>" readonly></label>
    <?php if ($appts): ?>
    <label class="span2">Appointment <small>optional</small>
      <select name="appointment_id"<?= invalid($errors, 'appointment_id') ?>>
        <option value="">Not from an appointment</option>
        <?php foreach ($appts as $a): ?>
          <option value="<?= $a['id'] ?>" <?= (int) ($_POST['appointment_id'] ?? 0) === (int) $a['id'] ? 'selected' : '' ?>><?= fmt_date($a['preferred_date']) ?>, <?= fmt_time($a['preferred_time']) ?></option>
        <?php endforeach; ?>
      </select>
      <?= field_error($errors, 'appointment_id') ?>
    </label>
    <?php endif; ?>
    <label>Donation date
      <input type="date" name="donation_date" max="<?= date('Y-m-d') ?>" value="<?= old('donation_date', date('Y-m-d')) ?>" required<?= invalid($errors, 'donation_date') ?>>
      <?= field_error($errors, 'donation_date') ?>
    </label>
    <fieldset class="radios"<?= invalid($errors, 'quantity_ml') ?>>
      <legend>Blood quantity</legend>
      <?php foreach ([350, 450] as $q): ?>
        <label class="radio"><input type="radio" name="quantity_ml" value="<?= $q ?>" <?= (int) ($_POST['quantity_ml'] ?? 450) === $q ? 'checked' : '' ?>> <?= $q ?> ml</label>
      <?php endforeach; ?>
      <?= field_error($errors, 'quantity_ml') ?>
    </fieldset>
    <label class="span2">Remarks <small>optional</small>
      <textarea name="remarks" rows="2" maxlength="255" placeholder="Where you donated, anything staff should know"><?= old('remarks') ?></textarea>
    </label>
    <button class="btn span2">Log donation</button>
  </form>
  <?php endif; ?>
</section>
<?php page_end();
