<?php
/** Shared POST handler for admin user-management pages (block / activate / approve). */
function handle_user_status(string $role, string $back): void
{
    if (!is_post()) return;
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $map = ['activate' => 'active', 'block' => 'blocked', 'approve' => 'active'];
    $action = $_POST['action'] ?? '';

    if (isset($map[$action])) {
        db()->prepare('UPDATE users SET status=? WHERE id=? AND role=?')->execute([$map[$action], $id, $role]);
        flash('success', match ($action) { 'approve' => 'Account approved.', 'block' => 'Account blocked.', default => 'Account reactivated.' });
    } elseif ($action === 'group' && $role === 'donor' && in_array($_POST['blood_group'] ?? '', BLOOD_GROUPS, true)) {
        db()->prepare("UPDATE users SET blood_group=? WHERE id=? AND role='donor'")->execute([$_POST['blood_group'], $id]);
        flash('success', 'Blood group updated.');
    }
    redirect($back);
}

function status_buttons(array $row): string
{
    $html = '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int) $row['id'] . '">';
    if ($row['status'] === 'pending') {
        $html .= '<button name="action" value="approve" class="btn btn-sm">Approve</button> ';
    }
    if ($row['status'] === 'blocked') {
        $html .= '<button name="action" value="activate" class="btn btn-sm btn-ghost">Reactivate</button>';
    } else {
        $html .= '<button name="action" value="block" class="btn btn-sm btn-ghost" data-confirm-btn="Block ' . e($row['name']) . '? They will not be able to log in.">Block</button>';
    }
    return $html . '</form>';
}
