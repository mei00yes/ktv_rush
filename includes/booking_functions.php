<?php
/**
 * KTV RUSH — Booking & Availability Logic
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

// ---------------------------------------------------------------------------
// Operating hours
// ---------------------------------------------------------------------------
function operating_hours_for(int $dayOfWeek): ?array
{
    return db_row('SELECT * FROM operating_hours WHERE day_of_week = ?', [$dayOfWeek]);
}

/**
 * Check whether a datetime falls within operating hours.
 * Handles overnight closing (e.g. 10:00 – 02:00 next day).
 */
function is_within_operating_hours(DateTime $start, DateTime $end): bool
{
    $hours = operating_hours_for((int)$start->format('w'));
    if (!$hours || (int)$hours['is_closed'] === 1) {
        return false;
    }

    $open  = new DateTime($start->format('Y-m-d') . ' ' . $hours['open_time']);
    $close = new DateTime($start->format('Y-m-d') . ' ' . $hours['close_time']);
    if ($close <= $open) {
        // Overnight: closes next day
        $close->modify('+1 day');
    }
    // Also allow early-morning hours belonging to previous day's session
    $openPrev = (clone $open)->modify('-1 day');
    $closePrev = (clone $close)->modify('-1 day');

    return ($start >= $open && $end <= $close)
        || ($start >= $openPrev && $end <= $closePrev);
}

// ---------------------------------------------------------------------------
// Availability
// ---------------------------------------------------------------------------

/**
 * Statuses that block a time window for a room.
 */
function blocking_booking_statuses(): array
{
    return ['pending', 'confirmed', 'checked_in', 'in_session'];
}

/**
 * Check if a room has any conflicting booking in the given window.
 */
function room_has_conflict(int $roomId, string $start, string $end, ?int $excludeBookingId = null): bool
{
    $statuses = blocking_booking_statuses();
    $placeholders = implode(',', array_fill(0, count($statuses), '?'));

    $sql = "SELECT COUNT(*) FROM bookings
            WHERE room_id = ?
              AND status IN ($placeholders)
              AND scheduled_start < ?
              AND scheduled_end > ?";
    $params = array_merge([$roomId], $statuses, [$end, $start]);

    if ($excludeBookingId) {
        $sql .= ' AND id != ?';
        $params[] = $excludeBookingId;
    }

    return (int)db_val($sql, $params) > 0;
}

/**
 * Check if a room has open maintenance.
 */
function room_has_open_maintenance(int $roomId): bool
{
    return (int)db_val(
        "SELECT COUNT(*) FROM room_maintenance WHERE room_id = ? AND status = 'open'",
        [$roomId]
    ) > 0;
}

/**
 * Full availability check for a room + window.
 * Returns ['available' => bool, 'reasons' => string[]]
 */
function check_room_availability(int $roomId, string $start, string $end): array
{
    $reasons = [];

    $room = db_row('SELECT * FROM rooms WHERE id = ? AND is_active = 1', [$roomId]);
    if (!$room) {
        return ['available' => false, 'reasons' => ['Room not found or inactive.']];
    }

    if ($room['status'] === 'maintenance' || room_has_open_maintenance($roomId)) {
        $reasons[] = 'Room is under maintenance.';
    }

    $startDt = new DateTime($start);
    $endDt   = new DateTime($end);

    if ($endDt <= $startDt) {
        $reasons[] = 'End time must be after start time.';
    }

    if (!is_within_operating_hours($startDt, $endDt)) {
        $reasons[] = 'Requested time falls outside operating hours.';
    }

    if (room_has_conflict($roomId, $start, $end)) {
        $reasons[] = 'Room already has a booking during this time.';
    }

    return ['available' => count($reasons) === 0, 'reasons' => $reasons];
}

/**
 * Find available rooms for a date + start time + duration (hours).
 */
function find_available_rooms(string $date, string $startTime, float $durationHours): array
{
    $start = new DateTime("$date $startTime");
    $end   = (clone $start)->modify("+" . (int)round($durationHours * 60) . " minutes");

    $rooms = db_all(
        'SELECT r.*, rc.name AS category_name, rc.hourly_rate, rc.capacity, rc.min_hours
         FROM rooms r JOIN room_categories rc ON rc.id = r.category_id
         WHERE r.is_active = 1 AND rc.is_active = 1
         ORDER BY rc.hourly_rate, r.code'
    );

    $available = [];
    foreach ($rooms as $room) {
        $check = check_room_availability((int)$room['id'], $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'));
        if ($check['available']) {
            $available[] = $room;
        }
    }
    return $available;
}

// ---------------------------------------------------------------------------
// Pricing
// ---------------------------------------------------------------------------

/**
 * Calculate booking charge from category rate and duration.
 */
function calculate_room_charge(int $categoryId, float $hours): array
{
    $cat = db_row('SELECT * FROM room_categories WHERE id = ?', [$categoryId]);
    if (!$cat) {
        throw new InvalidArgumentException('Invalid room category.');
    }

    $hours = max((float)$cat['min_hours'], $hours);
    $charge = $hours * (float)$cat['hourly_rate'];

    $depositPercent = (float)(setting('deposit_percent') ?? 30);
    $minDeposit     = (float)(setting('min_deposit') ?? 300);
    $deposit = max($charge * $depositPercent / 100, $minDeposit);

    return [
        'category'        => $cat,
        'hours'           => $hours,
        'hourly_rate'     => (float)$cat['hourly_rate'],
        'room_charge'     => round($charge, 2),
        'deposit_required'=> round($deposit, 2),
    ];
}

/**
 * Extension price from session_rates table.
 */
function extension_price(int $categoryId, int $minutes): ?array
{
    return db_row(
        'SELECT * FROM session_rates WHERE category_id = ? AND minutes = ? AND is_active = 1',
        [$categoryId, $minutes]
    );
}

/**
 * Compute overtime charge for time beyond scheduled end.
 * Uses grace period and billing increment from system_settings.
 */
function compute_overtime(int $categoryId, DateTime $scheduledEnd, DateTime $actualEnd): array
{
    $graceMinutes = (int)(setting('grace_minutes') ?? 5);
    $increment    = (int)(setting('overtime_increment_minutes') ?? 30);

    $overSeconds = $actualEnd->getTimestamp() - $scheduledEnd->getTimestamp();
    $overMinutes = (int)floor($overSeconds / 60);

    if ($overMinutes <= $graceMinutes) {
        return ['minutes' => 0, 'charge' => 0.0];
    }

    $billableMinutes = (int)ceil(($overMinutes - $graceMinutes) / $increment) * $increment;

    $cat = db_row('SELECT * FROM room_categories WHERE id = ?', [$categoryId]);
    $ratePerMinute = ((float)$cat['extension_rate']) / 30; // extension_rate is per 30 min

    return [
        'minutes' => $billableMinutes,
        'charge'  => round($billableMinutes * $ratePerMinute, 2),
    ];
}
