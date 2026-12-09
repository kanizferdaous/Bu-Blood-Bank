<?php
/**
 * Blood-bank domain rules: compatibility, eligibility, stock and expiry.
 */

/** Red-cell compatibility: recipient group => groups they can safely receive. Exact match first. */
const COMPATIBLE_DONORS = [
    'O-'  => ['O-'],
    'O+'  => ['O+', 'O-'],
    'A-'  => ['A-', 'O-'],
    'A+'  => ['A+', 'A-', 'O+', 'O-'],
    'B-'  => ['B-', 'O-'],
    'B+'  => ['B+', 'B-', 'O+', 'O-'],
    'AB-' => ['AB-', 'A-', 'B-', 'O-'],
    'AB+' => ['AB+', 'AB-', 'A+', 'A-', 'B+', 'B-', 'O+', 'O-'],
];

/** Marks bags past their expiry date as expired. Cheap; called on stock-related pages. */
function sweep_expired(): int
{
    return db()->exec("UPDATE blood_units SET status = 'expired', reason = COALESCE(reason, 'Past expiry date')
                       WHERE status = 'available' AND expiry_date < CURDATE()");
}

/** Available bag count per group, every group present (0 if none). */
function stock_by_group(): array
{
    sweep_expired();
    $stock = array_fill_keys(BLOOD_GROUPS, ['units' => 0, 'ml' => 0, 'near_expiry' => 0, 'min' => 0]);

    $rows = db()->query("SELECT blood_group, COUNT(*) units, SUM(volume_ml) ml,
                SUM(expiry_date <= CURDATE() + INTERVAL " . NEAR_EXPIRY_DAYS . " DAY) near_expiry
            FROM blood_units WHERE status = 'available' GROUP BY blood_group")->fetchAll();
    foreach ($rows as $r) {
        $stock[$r['blood_group']]['units'] = (int) $r['units'];
        $stock[$r['blood_group']]['ml'] = (int) $r['ml'];
        $stock[$r['blood_group']]['near_expiry'] = (int) $r['near_expiry'];
    }
    foreach (db()->query('SELECT * FROM stock_thresholds') as $t) {
        $stock[$t['blood_group']]['min'] = (int) $t['min_units'];
    }
    return $stock;
}

function stock_level(array $s): string
{
    if ($s['units'] === 0) return 'out';
    if ($s['units'] < $s['min']) return 'low';
    return 'ok';
}

const STOCK_LEVEL_WORDS = ['out' => 'Out of stock', 'low' => 'Running low', 'ok' => 'In stock'];

/**
 * Pick bags for a request: exact group first, then compatible groups,
 * soonest-expiring first within each (FEFO). Returns [] if not enough.
 */
function allocate_units(string $group, int $needed): array
{
    sweep_expired();
    $picked = [];
    foreach (COMPATIBLE_DONORS[$group] as $g) {
        $st = db()->prepare("SELECT * FROM blood_units WHERE status = 'available' AND blood_group = ?
                             ORDER BY expiry_date, id LIMIT " . (int) ($needed - count($picked)));
        $st->execute([$g]);
        foreach ($st as $u) {
            $picked[] = $u;
        }
        if (count($picked) >= $needed) {
            return $picked;
        }
    }
    return [];
}

/** Last verified donation date for a donor, or null. */
function last_donation_date(int $donorId): ?string
{
    $st = db()->prepare("SELECT MAX(donation_date) FROM donations WHERE donor_id = ? AND status = 'verified'");
    $st->execute([$donorId]);
    return $st->fetchColumn() ?: null;
}

/**
 * Can this donor give blood now?
 * Returns ['ok' => bool, 'reason' => string, 'next_date' => ?string]
 */
function donor_eligibility(array $donor): array
{
    if ($donor['dob']) {
        $age = (new DateTime($donor['dob']))->diff(new DateTime('today'))->y;
        if ($age < DONOR_MIN_AGE || $age > DONOR_MAX_AGE) {
            return ['ok' => false, 'reason' => 'Donors must be ' . DONOR_MIN_AGE . '–' . DONOR_MAX_AGE . ' years old. You are ' . $age . '.', 'next_date' => null];
        }
    }
    $last = last_donation_date((int) $donor['id']);
    if ($last) {
        $next = date('Y-m-d', strtotime($last . ' +' . DONATION_GAP_DAYS . ' days'));
        if ($next > date('Y-m-d')) {
            return [
                'ok' => false,
                'reason' => 'Your body needs ' . DONATION_GAP_DAYS . ' days to rebuild red cells after a donation.',
                'next_date' => $next,
            ];
        }
    }
    return ['ok' => true, 'reason' => '', 'next_date' => date('Y-m-d'), 'last' => $last];
}

/** New bag code like BU-0023. */
function next_unit_code(): string
{
    $n = (int) db()->query('SELECT COALESCE(MAX(id), 0) + 1 FROM blood_units')->fetchColumn();
    do {
        $code = sprintf('BU-%04d', $n++);
        $st = db()->prepare('SELECT 1 FROM blood_units WHERE unit_code = ?');
        $st->execute([$code]);
    } while ($st->fetchColumn());
    return $code;
}

/** Create a bag from a verified donation. */
function create_unit_from_donation(array $donation, string $location): string
{
    $code = next_unit_code();
    $st = db()->prepare('INSERT INTO blood_units (unit_code, blood_group, volume_ml, collection_date, expiry_date, storage_location, donation_id)
                         VALUES (?, ?, ?, ?, ? + INTERVAL ' . UNIT_SHELF_DAYS . ' DAY, ?, ?)');
    $st->execute([$code, $donation['blood_group'], $donation['quantity_ml'], $donation['donation_date'],
        $donation['donation_date'], $location, $donation['id']]);
    return $code;
}

/** Counts for the staff sidebar badges and dashboards. */
function staff_alerts(): array
{
    sweep_expired();
    $q = fn(string $sql) => (int) db()->query($sql)->fetchColumn();
    return [
        'pending_requests' => $q("SELECT COUNT(*) FROM blood_requests WHERE status IN ('pending','approved')"),
        'urgent_requests'  => $q("SELECT COUNT(*) FROM blood_requests WHERE status IN ('pending','approved') AND urgency = 'urgent'"),
        'pending_appts'    => $q("SELECT COUNT(*) FROM appointments WHERE status = 'pending'"),
        'pending_donations'=> $q("SELECT COUNT(*) FROM donations WHERE status = 'pending'"),
        'near_expiry'      => $q("SELECT COUNT(*) FROM blood_units WHERE status = 'available' AND expiry_date <= CURDATE() + INTERVAL " . NEAR_EXPIRY_DAYS . " DAY"),
        'expired_unhandled'=> $q("SELECT COUNT(*) FROM blood_units WHERE status = 'expired'"),
        'pending_managers' => $q("SELECT COUNT(*) FROM users WHERE role = 'manager' AND status = 'pending'"),
    ];
}
