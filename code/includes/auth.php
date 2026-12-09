<?php
const ROLE_LABELS = [
    'donor'   => 'Donor',
    'patient' => 'Patient',
    'manager' => 'Inventory Manager',
    'admin'   => 'Admin',
];

// What each role calls its ID (shown on forms and profile).
const ROLE_CODE_LABELS = [
    'donor'   => 'Student ID',
    'patient' => 'Patient ID',
    'manager' => 'Employee ID',
    'admin'   => 'Admin ID',
];

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT * FROM users WHERE id = ? AND status = "active"');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
            if (!$user) {
                unset($_SESSION['uid']);
            }
        }
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $user['id'];
}

function home_for(string $role): string
{
    return $role . '/index.php';
}

/** Stop the page unless the signed-in user has one of the given roles. */
function require_role(string ...$roles): array
{
    $u = current_user();
    if (!$u) {
        flash('info', 'Log in to continue.');
        redirect('login.php');
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        flash('error', 'That page is not available for your account.');
        redirect(home_for($u['role']));
    }
    return $u;
}
