<?php
require __DIR__ . '/includes/bootstrap.php';

if ($u = current_user()) {
    redirect(home_for($u['role']));
}

$error = '';
if (is_post()) {
    require_post_csrf();
    $id = input('identifier');
    $pw = $_POST['password'] ?? '';

    // Email or role ID (Student ID / Patient ID / Employee ID / Admin ID)
    $st = db()->prepare('SELECT * FROM users WHERE email = ? OR code = ? LIMIT 1');
    $st->execute([$id, $id]);
    $user = $st->fetch();

    if (!$user || !password_verify($pw, $user['password_hash'])) {
        $error = 'That ID or email and password don\'t match. Check both and try again.';
    } elseif ($user['status'] === 'pending') {
        $error = 'Your staff account is waiting for admin approval. You can log in once it is approved.';
    } elseif ($user['status'] === 'blocked') {
        $error = 'This account is blocked. Contact the BU Medical Centre to reopen it.';
    } else {
        login_user($user);
        redirect(home_for($user['role']));
    }
}

page_start('Log in');
?>
<section class="auth">
  <div class="auth-card">
    <h1>Log in</h1>
    <p class="muted">Use your email, or your Student, Patient, Employee or Admin ID.</p>
    <?php if ($error): ?><div class="flash flash-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form" novalidate data-validate>
      <?= csrf_field() ?>
      <label>Email or ID
        <input name="identifier" value="<?= old('identifier') ?>" required autocomplete="username" autofocus>
      </label>
      <label>Password
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <button class="btn btn-block">Log in</button>
    </form>
    <p class="auth-links"><a href="<?= url('forgot.php') ?>">Forgot password?</a> <a href="<?= url('register.php') ?>">Create an account</a></p>
  </div>
  <aside class="demo">
    <h2>Demo accounts</h2>
    <p>All use the password <code>password123</code>.</p>
    <ul>
      <li><b>Admin</b> admin@bu.edu.bd</li>
      <li><b>Inventory Manager</b> manager@bu.edu.bd</li>
      <li><b>Donor</b> donor@bu.edu.bd</li>
      <li><b>Patient</b> patient@bu.edu.bd</li>
    </ul>
  </aside>
</section>
<?php page_end();
