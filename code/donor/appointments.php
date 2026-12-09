<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('donor');

$elig = donor_eligibility($u);
$errors = [];

$st = db()->prepare("SELECT COUNT(*) FROM appointments WHERE donor_id = ? AND status IN ('pending','approved') AND preferred_date >= CURDATE()");
$st->execute([$u['id']]);
$hasOpen = (int) $st->fetchColumn() > 0;

if (is_post()) {
    require_post_csrf();
    if (($_POST['action'] ?? '') === 'cancel') {
        db()->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND donor_id=? AND status IN ('pending','approved')")
            ->execute([(int) $_POST['id'], $u['id']]);
        flash('info', 'Appointment cancelled.');
        redirect('donor/appointments.php');
    }

    $date = input('preferred_date');
    $time = input('preferred_time');
    $contact = input('contact');
    $earliest = max(date('Y-m-d', strtotime('+1 day')), $elig['next_date'] ?? '');

    if ($hasOpen) $errors['form'] = 'You already have an open appointment. Cancel it first to book a new one.';
    if (!$elig['ok'] && !$elig['next_date']) $errors['form'] = $elig['reason'];
    if (!valid_date($date)) $errors['preferred_date'] = 'Choose a date.';
    elseif ($date < $earliest) $errors['preferred_date'] = 'The earliest date you can book is ' . fmt_date($earliest) . '.';
    elseif ($date > date('Y-m-d', strtotime('+60 days'))) $errors['preferred_date'] = 'Book within the next 60 days.';
    elseif (date('N', strtotime($date)) == 5) $errors['preferred_date'] = 'The Medical Centre is closed on Fridays.';
    if (!preg_match('/^\d{2}:\d{2}$/', $time) || $time < '09:00' || $time > '16:00') $errors['preferred_time'] = 'Pick a time between 9:00 AM and 4:00 PM.';
    if (!valid_phone($contact)) $errors['contact'] = 'Use an 11-digit mobile number.';

    if (!$errors) {
        db()->prepare('INSERT INTO appointments (donor_id, blood_group, preferred_date, preferred_time, contact) VALUES (?,?,?,?,?)')
            ->execute([$u['id'], $u['blood_group'], $date, $time, $contact]);
        flash('success', 'Appointment requested. You\'ll see it change to Approved once staff confirm.');
        redirect('donor/appointments.php');
    }
}

$st = db()->prepare('SELECT * FROM appointments WHERE donor_id = ? ORDER BY preferred_date DESC, id DESC');
$st->execute([$u['id']]);
$rows = $st->fetchAll();

$minDate = max(date('Y-m-d', strtotime('+1 day')), $elig['next_date'] ?? '');

page_start('Appointments', 'appts');
?>
<div class="cols">
<section class="panel">
  <h2>Request a donation slot</h2>
  <?php if (!empty($errors['form'])): ?><div class="flash flash-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <?php if ($hasOpen): ?>
    <p class="muted">You have an open appointment. You can book another after it's done or cancelled.</p>
  <?php elseif (!$elig['ok'] && !$elig['next_date']): ?>
    <p class="muted"><?= e($elig['reason']) ?></p>
  <?php else: ?>
    <?php if (!$elig['ok']): ?>
      <p class="muted">You can book from <?= fmt_date($elig['next_date']) ?>, <?= DONATION_GAP_DAYS ?> days after your last donation.</p>
    <?php endif; ?>
    <form method="post" class="form grid2" novalidate data-validate>
      <?= csrf_field() ?>
      <label>Donor ID <input value="<?= e($u['code']) ?>" readonly></label>
      <label>Blood group <input value="<?= e($u['blood_group']) ?>" readonly></label>
      <label>Preferred date
        <input type="date" name="preferred_date" min="<?= $minDate ?>" value="<?= old('preferred_date') ?>" required<?= invalid($errors, 'preferred_date') ?>>
        <?= field_error($errors, 'preferred_date') ?: '<span class="hint">Saturday to Thursday.</span>' ?>
      </label>
      <label>Preferred time
        <input type="time" name="preferred_time" min="09:00" max="16:00" step="900" value="<?= old('preferred_time', '10:00') ?>" required<?= invalid($errors, 'preferred_time') ?>>
        <?= field_error($errors, 'preferred_time') ?: '<span class="hint">9:00 AM to 4:00 PM.</span>' ?>
      </label>
      <label class="span2">Contact number
        <input type="tel" name="contact" value="<?= old('contact', $u['phone']) ?>" required<?= invalid($errors, 'contact') ?>>
        <?= field_error($errors, 'contact') ?>
      </label>
      <button class="btn span2">Request appointment</button>
    </form>
  <?php endif; ?>
</section>

<section class="panel">
  <h2>Before you come in</h2>
  <ul class="ticks">
    <li>Eat a proper meal 2–3 hours before and drink extra water.</li>
    <li>Sleep at least 6 hours the night before.</li>
    <li>Bring your BU student ID card.</li>
    <li>You should weigh at least 50 kg and feel well on the day.</li>
  </ul>
</section>
</div>

<section class="panel">
  <h2>Your appointments</h2>
  <?php if (!$rows): ?>
    <p class="muted">No appointments yet.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Time</th><th>Group</th><th>Contact</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= fmt_date($r['preferred_date']) ?></td>
        <td><?= fmt_time($r['preferred_time']) ?></td>
        <td><?= group_tag($r['blood_group']) ?></td>
        <td><?= e($r['contact']) ?></td>
        <td><?= pill($r['status']) ?><?php if ($r['note']): ?><div class="muted small"><?= e($r['note']) ?></div><?php endif; ?></td>
        <td class="actions">
          <?php if (in_array($r['status'], ['pending', 'approved'], true)): ?>
          <form method="post" data-confirm="Cancel this appointment?"><?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-sm btn-ghost">Cancel</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end();
