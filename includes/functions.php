<?php
/**
 * KTV RUSH — Shared Helper Functions
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

// ---------------------------------------------------------------------------
// Output escaping
// ---------------------------------------------------------------------------
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------------------------------------------------------------------------
// Money formatting (Philippine peso)
// ---------------------------------------------------------------------------
function money($amount): string
{
    $symbol = setting('currency_symbol') ?? '₱';
    return $symbol . number_format((float)$amount, 2);
}

// ---------------------------------------------------------------------------
// System settings cache
// ---------------------------------------------------------------------------
function settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db_all('SELECT `key`, `value` FROM system_settings') as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache;
}

function setting(string $key, $default = null)
{
    $all = settings();
    return $all[$key] ?? $default;
}

// ---------------------------------------------------------------------------
// Dates & times
// ---------------------------------------------------------------------------
function now_datetime(): string
{
    return date('Y-m-d H:i:s');
}

function fmt_datetime(?string $dt): string
{
    if (!$dt) return '—';
    return date('M j, Y g:i A', strtotime($dt));
}

function fmt_date(?string $dt): string
{
    if (!$dt) return '—';
    return date('M j, Y', strtotime($dt));
}

function fmt_time(?string $dt): string
{
    if (!$dt) return '—';
    return date('g:i A', strtotime($dt));
}

// ---------------------------------------------------------------------------
// Redirect helper
// ---------------------------------------------------------------------------
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ---------------------------------------------------------------------------
// Flash messages
// ---------------------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_messages(): array
{
    $msgs = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $msgs;
}

// ---------------------------------------------------------------------------
// Audit log
// ---------------------------------------------------------------------------
function audit_log(string $action, string $entity, ?string $entityId = null, ?string $detail = null): void
{
    $user = current_user();
    db_insert(
        'INSERT INTO audit_logs (user_id, actor_name, actor_role, action, entity, entity_id, detail)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [
            $user['id'] ?? null,
            $user['full_name'] ?? 'system',
            $user['role_code'] ?? 'guest',
            $action,
            $entity,
            $entityId,
            $detail,
        ]
    );
}

// ---------------------------------------------------------------------------
// Pagination helper
// ---------------------------------------------------------------------------
function paginate(int $total, int $perPage, int $page): array
{
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min(max(1, $page), $totalPages);
    return [
        'page'       => $page,
        'per_page'   => $perPage,
        'total'      => $total,
        'total_pages'=> $totalPages,
        'offset'     => ($page - 1) * $perPage,
    ];
}

// ---------------------------------------------------------------------------
// CSV export helper
// ---------------------------------------------------------------------------
function csv_export(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

// ---------------------------------------------------------------------------
// Booking reference & invoice number generators
// ---------------------------------------------------------------------------
function next_booking_reference(): string
{
    $last = db_val("SELECT reference FROM bookings ORDER BY id DESC LIMIT 1");
    if (!$last || !preg_match('/(\d+)/', $last, $m)) {
        return 'KTV-1001';
    }
    return 'KTV-' . ((int)$m[1] + 1);
}

function next_invoice_number(): string
{
    $last = db_val("SELECT invoice_no FROM invoices ORDER BY id DESC LIMIT 1");
    if (!$last || !preg_match('/(\d+)/', $last, $m)) {
        return 'INV-2001';
    }
    return 'INV-' . ((int)$m[1] + 1);
}

function next_receipt_number(): string
{
    $last = db_val("SELECT receipt_no FROM payments ORDER BY id DESC LIMIT 1");
    if (!$last || !preg_match('/(\d+)/', $last, $m)) {
        return 'OR-3001';
    }
    return 'OR-' . ((int)$m[1] + 1);
}
