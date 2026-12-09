<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('patient');

$errors = [];
$st = db()->prepare("SELECT COUNT(*) FROM blood_requests WHERE patient_id = ? AND status IN ('pending','approved')");
$st->execute([$u['id']]);
$open = (int) $st->fetchColumn();

if (is_post()) {
    require_post_csrf();
    $group = input('blood_group');
    $units = (int) input('units_required');
    $date = input('required_date');
    $hospital = input('hospital');
    $contact = input('contact');
    $urgency = input('urgency') === 'urgent' ? 'urgent' : 'normal';

    if ($open >= 3) $errors['form'] = 'You have 3 open requests. Wait for one to be handled or cancel one first.';
    if (!in_array($group, BLOOD_GROUPS, true)) $errors['blood_group'] = 'Choose the blood group.';
    if ($units < 1 || $units > MAX_UNITS_PER_REQUEST) $errors['units_required'] = 'Request 1 to ' . MAX_UNITS_PER_REQUEST . ' bags.';
    if (!valid_date($date)) $errors['required_date'] = 'Choose the date blood is needed.';
    elseif ($date < date('Y-m-d')) $errors['required_date'] = 'The date can\'t be in the past.';
    elseif ($date > date('Y-m-d', strtotime('+30 days'))) $errors['required_date'] = 'Requests can be made up to 30 days ahead.';
    if (mb_strlen($hospital) < 3) $errors['hospital'] = 'Enter the hospital or location.';
    if (!valid_phone($contact)) $errors['contact'] = 'Use an 11-digit mobile number.';

    if (!$errors) {
        db()->prepare('INSERT INTO blood_requests (patient_id, blood_group, units_required, required_date, hospital, contact, urgency) VALUES (?,?,?,?,?,?,?)')
            ->execute([$u['id'], $group, $units, $date, $hospital, $contact, $urgency]);
        $id = db()->lastInsertId();
        flash('success', 'Request ' . req_code($id) . ' sent. Track it under My requests.');
        redirect('patient/requests.php');
    }
}

$group = $_POST['blood_group'] ?? $_GET['blood_group'] ?? '';
$units = (int) ($_POST['units_required'] ?? $_GET['units'] ?? 1);
$stock = stock_by_group();

page_start('Request blood', 'request');
?>
<div class="cols">
<section class="panel">
  <h2>New blood request</h2>
  <?php if (!empty($errors['form'])): ?><div class="flash flash-error" role="alert"><?= e($errors['form']) ?></div><?php endif; ?>
  <form method="post" class="form grid2" novalidate data-validate>
    <?= csrf_field() ?>
    <label>Patient ID <input value="<?= e($u['code']) ?>" readonly></label>
    <label>Blood group
      <?= blood_group_select('blood_group', $group) ?>
      <?= field_error($errors, 'blood_group') ?>
    </label>
    <label>Bags needed
      <input type="number" name="units_required" min="1" max="<?= MAX_UNITS_PER_REQUEST ?>" value="<?= $units ?>" required<?= invalid($errors, 'units_required') ?>>
      <?= field_error($errors, 'units_required') ?>
    </label>
    <label>Needed by
      <input type="date" name="required_date" min="<?= date('Y-m-d') ?>" value="<?= old('required_date', date('Y-m-d', strtotime('+1 day'))) ?>" required<?= invalid($errors, 'required_date') ?>>
      <?= field_error($errors, 'required_date') ?>
    </label>
    <label class="span2">Hospital or location
      <input name="hospital" value="<?= old('hospital') ?>" required placeholder="Hospital name, ward or bed"<?= invalid($errors, 'hospital') ?>>
      <?= field_error($errors, 'hospital') ?>
    </label>
    <label>Contact number
      <input type="tel" name="contact" value="<?= old('contact', $u['phone']) ?>" required<?= invalid($errors, 'contact') ?>>
      <?= field_error($errors, 'contact') ?>
    </label>
    <fieldset class="radios">
      <legend>How urgent?</legend>
      <label class="radio"><input type="radio" name="urgency" value="normal" <?= ($_POST['urgency'] ?? 'normal') === 'normal' ? 'checked' : '' ?>> Planned</label>
      <label class="radio"><input type="radio" name="urgency" value="urgent" <?= ($_POST['urgency'] ?? '') === 'urgent' ? 'checked' : '' ?>> Urgent, within 24 hours</label>
    </fieldset>
    <button class="btn span2">Send request</button>
  </form>
</section>

<section class="panel" id="live-avail" data-stock='<?= e(json_encode(array_map(fn($s) => $s['units'], $stock))) ?>' data-compat='<?= e(json_encode(COMPATIBLE_DONORS)) ?>'>
  <h2>On the shelf for this group</h2>
  <p class="muted" data-avail-msg>Choose a blood group to see what's available.</p>
</section>
</div>
<?php page_end();
