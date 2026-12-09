<?php
require __DIR__ . '/includes/bootstrap.php';

$devLink = null;
if (is_post()) {
    require_post_csrf();
    $id = input('identifier');
    $st = db()->prepare('SELECT id, email FROM users WHERE email = ? OR code = ? LIMIT 1');
    $st->execute([$id, $id]);
    if ($user = $st->fetch()) {
        $token = bin2hex(random_bytes(32));
        db()->prepare('UPDATE users SET reset_token = ?, reset_expires = NOW() + INTERVAL 30 MINUTE WHERE id = ?')
            ->execute([hash('sha256', $token), $user['id']]);
        $link = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url('reset.php?token=' . $token);
        if (MAIL_ENABLED) {
            mail($user['email'], 'Reset your BU Blood Bank password', "Open this link within 30 minutes to set a new password:\n\n$link");
        } else {
            $devLink = $link;
        }
    }
    // Same message whether or not the account exists, so emails can't be probed.
    flash('info', 'If that account exists, a reset link has been sent. It works for 30 minutes.');
}

page_start('Reset password');
?>
<section class="auth">
  <div class="auth-card">
    <h1>Forgot your password?</h1>
    <p class="muted">Enter your email or ID. We'll send a link to set a new password.</p>
    <?php if ($devLink): ?>
      <div class="flash flash-info">Email is off on this server (<code>MAIL_ENABLED</code> in config.php), so here is the link: <a href="<?= e($devLink) ?>">Set a new password</a></div>
    <?php endif; ?>
    <form method="post" class="form" novalidate data-validate>
      <?= csrf_field() ?>
      <label>Email or ID <input name="identifier" required autofocus></label>
      <button class="btn btn-block">Send reset link</button>
    </form>
    <p class="auth-links"><a href="<?= url('login.php') ?>">Back to log in</a></p>
  </div>
</section>
<?php page_end();
