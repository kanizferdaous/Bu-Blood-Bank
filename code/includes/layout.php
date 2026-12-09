<?php
/**
 * page_start('Title', 'nav-key') renders the app shell for signed-in users,
 * or the public shell when nobody is logged in / $public is true.
 */

function nav_items(string $role, array $alerts = []): array
{
    $badge = fn(string $k) => $alerts[$k] ?? 0;
    return match ($role) {
        'donor' => [
            ['donor/index.php',        'home',    'Overview'],
            ['donor/appointments.php', 'appts',   'Appointments'],
            ['donor/donate.php',       'donate',  'Log a donation'],
            ['donor/history.php',      'history', 'Donation history'],
        ],
        'patient' => [
            ['patient/index.php',        'home',     'Overview'],
            ['patient/availability.php', 'avail',    'Check availability'],
            ['patient/request.php',      'request',  'Request blood'],
            ['patient/requests.php',     'requests', 'My requests'],
        ],
        'manager', 'admin' => array_merge(
            $role === 'admin'
                ? [['admin/index.php', 'home', 'Overview']]
                : [['manager/index.php', 'home', 'Overview']],
            [
                ['manager/requests.php',  'requests',  'Blood requests', $badge('pending_requests')],
                ['manager/inventory.php', 'inventory', 'Blood inventory', $badge('near_expiry')],
                ['manager/expired.php',   'expired',   'Expired & unavailable', $badge('expired_unhandled')],
                ['manager/donors.php',    'donors',    'Donor records', $badge('pending_appts') + $badge('pending_donations')],
            ],
            $role === 'admin' ? [
                ['admin/donors.php',   'a-donors',   'Manage donors'],
                ['admin/patients.php', 'a-patients', 'Manage patients'],
                ['admin/managers.php', 'a-managers', 'Manage staff', $badge('pending_managers')],
                ['admin/reports.php',  'reports',    'Reports'],
            ] : []
        ),
        default => [],
    };
}

function page_start(string $title, string $active = '', bool $public = false): void
{
    $u = current_user();
    $shell = ($u && !$public) ? 'app' : 'public';
    $GLOBALS['__shell'] = $shell;
    $alerts = ($u && in_array($u['role'], ['manager', 'admin'], true)) ? staff_alerts() : [];
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= APP_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,300..900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><path d='M16 2C16 2 6 14 6 20a10 10 0 0 0 20 0C26 14 16 2 16 2z' fill='%23A4161A'/></svg>">
<script src="<?= url('assets/js/app.js') ?>" defer></script>
</head>
<body class="shell-<?= $shell ?>">
<a class="skip" href="#main">Skip to content</a>
<?php if ($shell === 'app'): ?>
<div class="app">
  <aside class="side" id="side">
    <a class="brand" href="<?= url(home_for($u['role'])) ?>">
      <?= drop_svg() ?><span>BU Blood Bank</span>
    </a>
    <nav aria-label="Main">
      <?php foreach (nav_items($u['role'], $alerts) as $item):
          [$href, $key, $label] = $item; $count = $item[3] ?? 0; ?>
        <a href="<?= url($href) ?>" class="<?= $key === $active ? 'on' : '' ?>"<?= $key === $active ? ' aria-current="page"' : '' ?>>
          <span><?= e($label) ?></span><?php if ($count): ?><b class="count"><?= $count ?></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot">
      <a href="<?= url('profile.php') ?>" class="me <?= $active === 'profile' ? 'on' : '' ?>">
        <span class="me-name"><?= e($u['name']) ?></span>
        <span class="me-role"><?= ROLE_LABELS[$u['role']] ?><?= $u['blood_group'] ? ' · ' . e($u['blood_group']) : '' ?></span>
      </a>
      <a href="<?= url('index.php') ?>">Public stock board</a>
      <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="linkish">Log out</button></form>
    </div>
  </aside>
  <div class="main-wrap">
    <header class="topbar">
      <button class="menu-btn" aria-controls="side" aria-expanded="false" data-menu>Menu</button>
      <h1><?= e($title) ?></h1>
    </header>
    <main id="main" class="main">
      <?php render_flashes(); ?>
<?php else: ?>
<div class="pubbar-band"><header class="pubbar">
  <a class="brand" href="<?= url('index.php') ?>"><?= drop_svg() ?><span>BU Blood Bank</span></a>
  <nav aria-label="Main">
    <a href="<?= url('index.php#stock') ?>">Stock</a>
    <a href="<?= url('index.php#how') ?>">How it works</a>
    <?php if ($u): ?>
      <a class="btn btn-sm" href="<?= url(home_for($u['role'])) ?>">My dashboard</a>
    <?php else: ?>
      <a href="<?= url('login.php') ?>">Log in</a>
      <a class="btn btn-sm" href="<?= url('register.php') ?>">Register</a>
    <?php endif; ?>
  </nav>
</header></div>
<main id="main" class="pubmain">
  <?php render_flashes(); ?>
<?php endif;
}

function page_end(): void
{
    if ($GLOBALS['__shell'] === 'app'): ?>
    </main>
  </div>
</div>
<?php else: ?>
</main>
<footer class="pubfoot">
  <p>BU Blood Bank, Medical Centre, Bangladesh University, Mohammadpur, Dhaka</p>
  <p>Built for CSE-4205 System Analysis and Design Lab</p>
</footer>
<?php endif; ?>
</body>
</html>
<?php
}

function render_flashes(): void
{
    foreach (take_flashes() as $f) {
        echo '<div class="flash flash-' . e($f['type']) . '" role="status">' . e($f['msg']) . '</div>';
    }
}

function drop_svg(): string
{
    return '<svg class="drop" viewBox="0 0 32 32" aria-hidden="true"><path d="M16 2C16 2 6 14 6 20a10 10 0 0 0 20 0C26 14 16 2 16 2z"/></svg>';
}

/** The ISBT-coloured bag-label stock board. */
function stock_board(array $stock, bool $compact = false): void
{
    ?>
<div class="board<?= $compact ? ' board-compact' : '' ?>">
  <?php foreach ($stock as $g => $s):
      $lvl = stock_level($s);
      $scale = max($s['min'] * 2, $s['units'], 1);
      $pct = round($s['units'] / $scale * 100); ?>
  <article class="bag bag-<?= group_class($g) ?> lvl-<?= $lvl ?>">
    <div class="bag-group"><span><?= e($g) ?></span></div>
    <div class="bag-body">
      <p class="bag-count"><strong><?= $s['units'] ?></strong> <?= $s['units'] === 1 ? 'bag' : 'bags' ?></p>
      <div class="meter" role="img" aria-label="<?= $s['units'] ?> of target <?= $s['min'] * 2 ?>">
        <i style="width:<?= $pct ?>%"></i><b style="left:<?= round($s['min'] / $scale * 100) ?>%"></b>
      </div>
      <p class="bag-lvl"><?= STOCK_LEVEL_WORDS[$lvl] ?><?php if ($s['near_expiry']): ?>, <?= $s['near_expiry'] ?> expiring soon<?php endif; ?></p>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php
}
