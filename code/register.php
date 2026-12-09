<?php
require __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) {
    redirect(home_for($u['role']));
}

$roles = ['donor' => 'Donor', 'patient' => 'Patient', 'manager' => 'Inventory Manager'];
$role = $_POST['role'] ?? $_GET['role'] ?? 'donor';
if (!isset($roles[$role])) $role = 'donor';

$errors = [];
if (is_post()) {
    require_post_csrf();
    $name  = input('name');
    $email = strtolower(input('email'));
    $phone = input('phone');
    $code  = input('code');
    $pw    = $_POST['password'] ?? '';
    $pw2   = $_POST['password2'] ?? '';

    if (mb_strlen($name) < 3)                       $errors['name'] = 'Enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if (!valid_phone($phone))                       $errors['phone'] = 'Use an 11-digit mobile number, like 01712345678.';
    if (strlen($pw) < 8)                            $errors['password'] = 'Use at least 8 characters.';
    elseif ($pw !== $pw2)                           $errors['password2'] = 'Passwords don\'t match.';

    $bg = $dob = $address = $designation = null;
    if ($role === 'donor') {
        $bg = input('blood_group');
        $dob = input('dob');
        if (!preg_match('/^\d{6,15}$/', $code))       $errors['code'] = 'Student ID is digits only, like 202321066010.';
        if (!in_array($bg, BLOOD_GROUPS, true))      $errors['blood_group'] = 'Choose your blood group.';
        if (!valid_date($dob))                       $errors['dob'] = 'Enter your date of birth.';
        elseif ((new DateTime($dob))->diff(new DateTime())->y < 16) $errors['dob'] = 'Check the year. Donors must be at least ' . DONOR_MIN_AGE . ' to give blood.';
    } elseif ($role === 'patient') {
        $address = input('address');
        if ($address === '')                         $errors['address'] = 'Enter your address.';
        if ($code === '') {
            $n = (int) db()->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn() + 1;
            do {
                $code = sprintf('P-%s-%04d', date('Y'), $n++);
                $chk = db()->prepare('SELECT 1 FROM users WHERE code = ?');
                $chk->execute([$code]);
            } while ($chk->fetchColumn());
        } elseif (!preg_match('/^[A-Za-z0-9-]{3,30}$/', $code)) {
            $errors['code'] = 'Patient ID can use letters, numbers and dashes.';
        }
    } else {
        $designation = input('designation');
        if (!preg_match('/^[A-Za-z0-9-]{3,30}$/', $code)) $errors['code'] = 'Enter your employee ID, like EMP-1021.';
        if ($designation === '')                     $errors['designation'] = 'Enter your designation.';
    }

    if (!$errors) {
        $st = db()->prepare('SELECT email, code FROM users WHERE email = ? OR code = ?');
        $st->execute([$email, $code]);
        foreach ($st as $row) {
            if ($row['email'] === $email) $errors['email'] = 'This email already has an account. Log in instead.';
            if ($row['code'] === $code)   $errors['code'] = 'This ID is already registered.';
        }
    }

    if (!$errors) {
        $status = $role === 'manager' ? 'pending' : 'active';
        $st = db()->prepare('INSERT INTO users (role, code, name, email, phone, password_hash, blood_group, dob, address, designation, status)
                             VALUES (?,?,?,?,?,?,?,?,?,?,?)');
        $st->execute([$role, $code, $name, $email, $phone, password_hash($pw, PASSWORD_DEFAULT),
            $bg, $dob ?: null, $address, $designation, $status]);

        if ($status === 'pending') {
            flash('info', 'Account created. An admin needs to approve staff accounts before you can log in.');
            redirect('login.php');
        }
        $st = db()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([db()->lastInsertId()]);
        login_user($st->fetch());
        flash('success', $role === 'patient' ? "Account created. Your Patient ID is $code." : 'Account created. Welcome to BU Blood Bank.');
        redirect(home_for($role));
    }
}

page_start('Create an account');
?>
<section class="auth auth-wide">
  <div class="auth-card">
    <h1>Create an account</h1>
    <div class="seg" role="tablist" aria-label="Account type">
      <?php foreach ($roles as $k => $label): ?>
        <a role="tab" aria-selected="<?= $k === $role ? 'true' : 'false' ?>" class="<?= $k === $role ? 'on' : '' ?>" href="?role=<?= $k ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>
    <p class="muted">
      <?= match ($role) {
          'donor' => 'For BU students who want to give blood.',
          'patient' => 'For patients or family members who need blood.',
          'manager' => 'For Medical Centre staff. An admin approves staff accounts before first login.',
      } ?>
    </p>

    <form method="post" class="form grid2" novalidate data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="role" value="<?= e($role) ?>">

      <label class="span2">Full name
        <input name="name" value="<?= old('name') ?>" required autocomplete="name"<?= invalid($errors, 'name') ?>>
        <?= field_error($errors, 'name') ?>
      </label>

      <?php if ($role === 'donor'): ?>
        <label>Student ID
          <input name="code" value="<?= old('code') ?>" required inputmode="numeric" placeholder="202321066010"<?= invalid($errors, 'code') ?>>
          <?= field_error($errors, 'code') ?>
        </label>
        <label>Blood group
          <?= blood_group_select('blood_group', $_POST['blood_group'] ?? null) ?>
          <?= field_error($errors, 'blood_group') ?>
        </label>
        <label>Date of birth
          <input type="date" name="dob" value="<?= old('dob') ?>" required max="<?= date('Y-m-d') ?>"<?= invalid($errors, 'dob') ?>>
          <?= field_error($errors, 'dob') ?>
        </label>
      <?php elseif ($role === 'patient'): ?>
        <label>Patient ID <small>optional</small>
          <input name="code" value="<?= old('code') ?>" placeholder="Leave blank and we'll make one"<?= invalid($errors, 'code') ?>>
          <?= field_error($errors, 'code') ?>
        </label>
      <?php else: ?>
        <label>Employee ID
          <input name="code" value="<?= old('code') ?>" required placeholder="EMP-1021"<?= invalid($errors, 'code') ?>>
          <?= field_error($errors, 'code') ?>
        </label>
        <label>Designation
          <input name="designation" value="<?= old('designation') ?>" required placeholder="Lab Technologist"<?= invalid($errors, 'designation') ?>>
          <?= field_error($errors, 'designation') ?>
        </label>
      <?php endif; ?>

      <label>Email
        <input type="email" name="email" value="<?= old('email') ?>" required autocomplete="email"<?= invalid($errors, 'email') ?>>
        <?= field_error($errors, 'email') ?>
      </label>
      <label>Phone number
        <input type="tel" name="phone" value="<?= old('phone') ?>" required placeholder="01712345678" autocomplete="tel"<?= invalid($errors, 'phone') ?>>
        <?= field_error($errors, 'phone') ?>
      </label>

      <?php if ($role === 'patient'): ?>
        <label class="span2">Address
          <input name="address" value="<?= old('address') ?>" required autocomplete="street-address"<?= invalid($errors, 'address') ?>>
          <?= field_error($errors, 'address') ?>
        </label>
      <?php endif; ?>

      <label>Password
        <input type="password" name="password" required minlength="8" autocomplete="new-password"<?= invalid($errors, 'password') ?>>
        <?= field_error($errors, 'password') ?: '<span class="hint">At least 8 characters.</span>' ?>
      </label>
      <label>Confirm password
        <input type="password" name="password2" required minlength="8" autocomplete="new-password" data-match="password"<?= invalid($errors, 'password2') ?>>
        <?= field_error($errors, 'password2') ?>
      </label>

      <button class="btn span2">Create <?= strtolower($roles[$role]) ?> account</button>
    </form>
    <p class="auth-links">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
  </div>
</section>
<?php page_end();
