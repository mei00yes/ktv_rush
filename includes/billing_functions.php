<?php
/**
 * KTV RUSH — Billing & Invoice Logic
 */

declare(strict_types=1);

require_once __DIR__ . '/booking_functions.php';

// ---------------------------------------------------------------------------
// Invoice operations
// ---------------------------------------------------------------------------

/**
 * Get the latest non-void invoice for a booking.
 */
function current_invoice(int $bookingId): ?array
{
    return db_row(
        "SELECT * FROM invoices WHERE booking_id = ? AND status != 'void' ORDER BY id DESC LIMIT 1",
        [$bookingId]
    );
}

/**
 * Generate a new invoice for a completed booking.
 * Computes room charge, extensions, overtime, tax, and deposit application.
 */
function generate_invoice(int $bookingId, int $actorId): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $booking = db_row(
            'SELECT b.*, rc.hourly_rate, rc.extension_rate, rc.name AS category_name, r.code AS room_code, r.name AS room_name
             FROM bookings b
             JOIN room_categories rc ON rc.id = b.category_id
             JOIN rooms r ON r.id = b.room_id
             WHERE b.id = ?',
            [$bookingId]
        );
        if (!$booking) {
            throw new RuntimeException('Booking not found.');
        }

        $existing = current_invoice($bookingId);
        if ($existing) {
            $pdo->rollBack();
            return $existing;
        }

        // Room charge: reserved hours × hourly rate
        $startTs = (new DateTime($booking['scheduled_start']))->getTimestamp();
        $endTs   = (new DateTime($booking['scheduled_end']))->getTimestamp();
        $totalMinutes = (int)(($endTs - $startTs) / 60);
        $roomCharge = round(($totalMinutes / 60) * (float)$booking['hourly_rate'], 2);

        // Extension charges
        $session = db_row('SELECT * FROM room_sessions WHERE booking_id = ? ORDER BY id DESC LIMIT 1', [$bookingId]);
        $extensionCharge = 0.0;
        $extensionMinutes = 0;
        if ($session) {
            $extRows = db_all('SELECT * FROM session_extensions WHERE session_id = ?', [$session['id']]);
            foreach ($extRows as $ext) {
                $extensionCharge += (float)$ext['amount'];
                $extensionMinutes += (int)$ext['minutes'];
            }
        }

        // Overtime: actual end vs (scheduled end + extensions)
        $overtimeCharge = 0.0;
        $overtimeMinutes = 0;
        if ($session && $session['ended_at']) {
            $scheduledEnd = new DateTime($booking['scheduled_end']);
            $scheduledEnd->modify("+{$extensionMinutes} minutes");
            $actualEnd = new DateTime($session['ended_at']);
            $ot = compute_overtime((int)$booking['category_id'], $scheduledEnd, $actualEnd);
            $overtimeCharge = $ot['charge'];
            $overtimeMinutes = $ot['minutes'];
        }

        $subtotal = $roomCharge + $extensionCharge + $overtimeCharge;
        $taxPercent = (float)(setting('tax_percent') ?? 12);
        $servicePercent = (float)(setting('service_charge_percent') ?? 0);
        $tax = round($subtotal * $taxPercent / 100, 2);
        $fee = round($subtotal * $servicePercent / 100, 2);
        $total = round($subtotal + $tax + $fee, 2);

        // Deposits already paid (deposits minus refunds)
        $depositPaid = (float)db_val(
            "SELECT COALESCE(SUM(CASE WHEN type = 'refund' THEN -amount ELSE amount END), 0)
             FROM booking_payments WHERE booking_id = ? AND type IN ('deposit','refund')",
            [$bookingId]
        );
        $depositApplied = min($depositPaid, $total);
        $balanceDue = round($total - $depositApplied, 2);

        $invoiceNo = next_invoice_number();
        $invoiceId = db_insert(
            'INSERT INTO invoices (invoice_no, booking_id, room_charge, extension_charge, overtime_charge,
                                   fee_charge, discount, tax, total, deposit_applied, balance_due, status, created_by)
             VALUES (?, ?, ?, ?, ?, 0, 0, ?, ?, ?, ?, ?, ?)',
            [$invoiceNo, $bookingId, $roomCharge, $extensionCharge, $overtimeCharge,
             $tax, $total, $depositApplied, $balanceDue,
             $balanceDue <= 0 ? 'paid' : ($depositApplied > 0 ? 'partial' : 'unpaid'),
             $actorId]
        );

        // Line items
        $items = [
            ['room', "{$booking['category_name']} — room charge for {$booking['room_code']}", 1, $roomCharge, $roomCharge],
        ];
        if ($extensionCharge > 0) {
            $items[] = ['extension', "Session extension ({$extensionMinutes} min)", 1, $extensionCharge, $extensionCharge];
        }
        if ($overtimeCharge > 0) {
            $items[] = ['overtime', "Overtime ({$overtimeMinutes} min)", 1, $overtimeCharge, $overtimeCharge];
        }
        if ($tax > 0) {
            $items[] = ['tax', "Tax / VAT ({$taxPercent}%)", 1, $tax, $tax];
        }
        foreach ($items as $item) {
            db_insert(
                'INSERT INTO invoice_items (invoice_id, kind, description, quantity, unit_price, amount)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$invoiceId, ...$item]
            );
        }

        $pdo->commit();
        audit_log('INVOICE_ISSUED', 'invoice', $invoiceNo, "Booking #{$bookingId}. Total: {$total}.");

        return db_row('SELECT * FROM invoices WHERE id = ?', [$invoiceId]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// ---------------------------------------------------------------------------
// Payment operations
// ---------------------------------------------------------------------------

/**
 * Record a deposit for a booking (booking_payments table).
 */
function record_deposit(int $bookingId, float $amount, string $method, int $actorId, ?string $reference = null): string
{
    $reference = $reference ?: ('DEP-' . db_val('SELECT reference FROM bookings WHERE id = ?', [$bookingId]));
    $id = db_insert(
        'INSERT INTO booking_payments (booking_id, amount, method, type, reference, received_by)
         VALUES (?, ?, ?, \'deposit\', ?, ?)',
        [$bookingId, $amount, $method, $reference, $actorId]
    );
    audit_log('DEPOSIT_RECORDED', 'booking', (string)$bookingId, "Deposit {$amount} via {$method}. Ref {$reference}.");
    return $reference;
}

/**
 * Record a refund for a booking.
 */
function record_refund(int $bookingId, float $amount, string $method, int $actorId, ?string $reference = null): string
{
    $reference = $reference ?: ('REF-' . db_val('SELECT reference FROM bookings WHERE id = ?', [$bookingId]));
    db_insert(
        'INSERT INTO booking_payments (booking_id, amount, method, type, reference, received_by)
         VALUES (?, ?, ?, \'refund\', ?, ?)',
        [$bookingId, $amount, $method, $reference, $actorId]
    );
    audit_log('REFUND_RECORDED', 'booking', (string)$bookingId, "Refund {$amount} via {$method}. Ref {$reference}.");
    return $reference;
}

/**
 * Record a payment against an invoice (payments table).
 */
function record_payment(int $bookingId, int $invoiceId, float $amount, string $method, float $tendered, int $actorId, ?string $notes = null): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $invoice = db_row('SELECT * FROM invoices WHERE id = ? FOR UPDATE', [$invoiceId]);
        if (!$invoice) {
            throw new RuntimeException('Invoice not found.');
        }
        if ($invoice['status'] === 'void') {
            throw new RuntimeException('Cannot record payment on a void invoice.');
        }

        $alreadyPaid = (float)db_val(
            'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ? AND is_void = 0',
            [$invoiceId]
        );
        $remaining = round((float)$invoice['balance_due'] - $alreadyPaid, 2);

        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be positive.');
        }
        if ($amount > $remaining + 0.001) {
            throw new InvalidArgumentException("Payment exceeds remaining balance of {$remaining}.");
        }
        if ($tendered < $amount && $method === 'cash') {
            throw new InvalidArgumentException('Tendered amount must cover the payment for cash.');
        }

        $receiptNo = next_receipt_number();
        $changeDue = max(0, round($tendered - $amount, 2));

        $paymentId = db_insert(
            'INSERT INTO payments (receipt_no, booking_id, invoice_id, amount, method, tendered, change_due, received_by, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$receiptNo, $bookingId, $invoiceId, $amount, $method, $tendered, $changeDue, $actorId, $notes]
        );

        // Update invoice totals
        $newPaid = round($alreadyPaid + $amount, 2);
        $newBalance = round((float)$invoice['total'] - (float)$invoice['deposit_applied'] - $newPaid, 2);
        $newStatus = $newBalance <= 0 ? 'paid' : 'partial';

        db_exec(
            'UPDATE invoices SET balance_due = ?, status = ? WHERE id = ?',
            [$newBalance, $newStatus, $invoiceId]
        );

        $pdo->commit();
        audit_log('PAYMENT_RECORDED', 'invoice', $receiptNo, "{$amount} via {$method}.");

        return ['id' => $paymentId, 'receipt_no' => $receiptNo, 'change_due' => $changeDue];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Void a payment.
 */
function void_payment(int $paymentId, string $reason, int $actorId): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $payment = db_row('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
        if (!$payment || (int)$payment['is_void'] === 1) {
            throw new RuntimeException('Payment not found or already void.');
        }

        db_exec('UPDATE payments SET is_void = 1, void_reason = ? WHERE id = ?', [$reason, $paymentId]);

        // Recalculate invoice
        $invoice = db_row('SELECT * FROM invoices WHERE id = ?', [$payment['invoice_id']]);
        if ($invoice) {
            $paid = (float)db_val(
                'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ? AND is_void = 0',
                [$invoice['id']]
            );
            $balance = round((float)$invoice['total'] - (float)$invoice['deposit_applied'] - $paid, 2);
            $status = $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');
            db_exec('UPDATE invoices SET balance_due = ?, status = ? WHERE id = ?', [$balance, $status, $invoice['id']]);
        }

        $pdo->commit();
        audit_log('PAYMENT_VOIDED', 'payment', (string)$paymentId, $reason);
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
