<?php
require __DIR__ . '/includes/bootstrap.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$st = db()->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()');
$st->execute([hash('sha256', $token)]);
$user = $st->fetch();

$errors = [];
if ($user && is_post()) {
    require_post_csrf();
    $pw = $_POST['password'] ?? '';
    if (strlen($pw) < 8) $errors['password'] = 'Use at least 8 characters.';
    elseif ($pw !== ($_POST['password2'] ?? '')) $errors['password2'] = 'Passwords don\'t match.';
    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?')
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $user['id']]);
        flash('success', 'Password changed. Log in with your new password.');
        redirect('login.php');
    }
}

page_start('Set a new password');
?>
<section class="auth">
  <div class="auth-card">
    <h1>Set a new password</h1>
    <?php if (!$user): ?>
      <p>This link has expired or was already used. <a href="<?= url('forgot.php') ?>">Request a new link</a>.</p>
    <?php else: ?>
      <form method="post" class="form" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label>New password
          <input type="password" name="password" required minlength="8" autocomplete="new-password"<?= invalid($errors, 'password') ?>>
          <?= field_error($errors, 'password') ?>
        </label>
        <label>Confirm password
          <input type="password" name="password2" required minlength="8" data-match="password" autocomplete="new-password"<?= invalid($errors, 'password2') ?>>
          <?= field_error($errors, 'password2') ?>
        </label>
        <button class="btn btn-block">Save password</button>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php page_end();
