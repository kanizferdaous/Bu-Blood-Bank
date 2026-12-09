<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_role();

$errors = [];
if (is_post()) {
    require_post_csrf();
    if (($_POST['action'] ?? '') === 'password') {
        if (!password_verify($_POST['current'] ?? '', $u['password_hash'])) $errors['current'] = 'Current password is wrong.';
        $pw = $_POST['password'] ?? '';
        if (strlen($pw) < 8) $errors['password'] = 'Use at least 8 characters.';
        elseif ($pw !== ($_POST['password2'] ?? '')) $errors['password2'] = 'Passwords don\'t match.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
            flash('success', 'Password changed.');
            redirect('profile.php');
        }
    } else {
        $name = input('name');
        $phone = input('phone');
        $email = strtolower(input('email'));
        $address = input('address');
        $designation = input('designation');
        if (mb_strlen($name) < 3) $errors['name'] = 'Enter your full name.';
        if (!valid_phone($phone)) $errors['phone'] = 'Use an 11-digit mobile number, like 01712345678.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
        else {
            $st = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
            $st->execute([$email, $u['id']]);
            if ($st->fetchColumn()) $errors['email'] = 'Another account uses this email.';
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET name=?, phone=?, email=?, address=?, designation=? WHERE id=?')
                ->execute([$name, $phone, $email, $address ?: null, $u['role'] === 'manager' ? $designation : $u['designation'], $u['id']]);
            flash('success', 'Profile saved.');
            redirect('profile.php');
        }
    }
}

page_start('Profile', 'profile');
$v = fn($k) => e($_POST[$k] ?? $u[$k] ?? '');
?>
<div class="cols">
  <section class="panel">
    <h2>Your details</h2>
    <dl class="facts">
      <div><dt><?= ROLE_CODE_LABELS[$u['role']] ?></dt><dd><?= e($u['code']) ?></dd></div>
      <div><dt>Account</dt><dd><?= ROLE_LABELS[$u['role']] ?></dd></div>
      <?php if ($u['blood_group']): ?><div><dt>Blood group</dt><dd><?= group_tag($u['blood_group']) ?></dd></div><?php endif; ?>
      <?php if ($u['dob']): ?><div><dt>Date of birth</dt><dd><?= fmt_date($u['dob']) ?></dd></div><?php endif; ?>
      <div><dt>Member since</dt><dd><?= fmt_date($u['created_at']) ?></dd></div>
    </dl>
    <?php if ($u['role'] === 'donor'): ?>
      <p class="muted small">Blood group and date of birth are checked by staff, so only the Medical Centre can change them.</p>
    <?php endif; ?>

    <form method="post" class="form grid2" novalidate data-validate>
      <?= csrf_field() ?>
      <label class="span2">Full name <input name="name" value="<?= $v('name') ?>" required<?= invalid($errors, 'name') ?>><?= field_error($errors, 'name') ?></label>
      <label>Email <input type="email" name="email" value="<?= $v('email') ?>" required<?= invalid($errors, 'email') ?>><?= field_error($errors, 'email') ?></label>
      <label>Phone number <input type="tel" name="phone" value="<?= $v('phone') ?>" required<?= invalid($errors, 'phone') ?>><?= field_error($errors, 'phone') ?></label>
      <label class="span2">Address <input name="address" value="<?= $v('address') ?>"></label>
      <?php if ($u['role'] === 'manager'): ?>
        <label class="span2">Designation <input name="designation" value="<?= $v('designation') ?>"></label>
      <?php endif; ?>
      <button class="btn span2">Save profile</button>
    </form>
  </section>

  <section class="panel">
    <h2>Change password</h2>
    <form method="post" class="form" novalidate data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="password">
      <label>Current password <input type="password" name="current" required autocomplete="current-password"<?= invalid($errors, 'current') ?>><?= field_error($errors, 'current') ?></label>
      <label>New password <input type="password" name="password" required minlength="8" autocomplete="new-password"<?= invalid($errors, 'password') ?>><?= field_error($errors, 'password') ?></label>
      <label>Confirm new password <input type="password" name="password2" required minlength="8" data-match="password" autocomplete="new-password"<?= invalid($errors, 'password2') ?>><?= field_error($errors, 'password2') ?></label>
      <button class="btn btn-ghost">Change password</button>
    </form>
  </section>
</div>
<?php page_end();
