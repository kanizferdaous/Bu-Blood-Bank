<?php
const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

/** Escape for HTML output. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Form expired. Go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

// ---------- Input ----------
function input(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function valid_phone(string $p): bool
{
    // Bangladeshi mobile: 01XXXXXXXXX (11 digits), optional +88 prefix
    return (bool) preg_match('/^(\+?88)?01[3-9]\d{8}$/', $p);
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

// ---------- Formatting ----------
function fmt_date(?string $d): string
{
    return $d ? date('j M Y', strtotime($d)) : '—';
}

function fmt_time(?string $t): string
{
    return $t ? date('g:i A', strtotime($t)) : '—';
}

function days_until(string $date): int
{
    $today = new DateTime('today');
    $d = new DateTime($date);
    return (int) $today->diff($d)->format('%r%a');
}

/** Status pill. Colour comes from the status word itself. */
function pill(string $status): string
{
    $map = [
        'pending' => 'wait', 'approved' => 'go', 'verified' => 'go', 'active' => 'go',
        'available' => 'go', 'completed' => 'done', 'issued' => 'done', 'received' => 'done',
        'rejected' => 'stop', 'blocked' => 'stop', 'expired' => 'stop', 'discarded' => 'stop',
        'cancelled' => 'mute', 'urgent' => 'stop', 'normal' => 'mute',
    ];
    $cls = $map[$status] ?? 'mute';
    return '<span class="pill pill-' . $cls . '">' . e(ucfirst($status)) . '</span>';
}

/** Small ABO-coloured blood group tag (ISBT 128 label colours). */
function group_tag(?string $g): string
{
    if (!$g) return '—';
    return '<span class="gtag gtag-' . group_class($g) . '">' . e($g) . '</span>';
}

function group_class(string $g): string
{
    return strtolower(rtrim($g, '+-'));
}

function blood_group_select(string $name, ?string $selected = null, bool $required = true, string $placeholder = 'Choose group'): string
{
    $html = '<select name="' . e($name) . '" id="' . e($name) . '"' . ($required ? ' required' : '') . '>';
    $html .= '<option value="">' . e($placeholder) . '</option>';
    foreach (BLOOD_GROUPS as $g) {
        $html .= '<option' . ($g === $selected ? ' selected' : '') . '>' . $g . '</option>';
    }
    return $html . '</select>';
}

// ---------- Form errors ----------
function field_error(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<span class="err" id="err-' . $k . '">' . e($errors[$k]) . '</span>' : '';
}
function invalid(array $errors, string $k): string
{
    return isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
}

function req_code($id): string
{
    return 'RQ-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}
