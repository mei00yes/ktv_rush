<?php
/**
 * KTV RUSH — My Bookings (Customer)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/booking_functions.php';

start_secure_session();

$user = require_login();
if ($user['role_code'] !== ROLE_CLIENT && $user['role_code'] !== ROLE_ADMIN) {
    redirect(portal_home($user['role_code']));
}

$PAGE_TITLE = 'My Bookings';

$customer = db_row('SELECT * FROM customer_profiles WHERE user_id = ?', [$user['id']]);
$bookings = [];
if ($customer) {
    $bookings = db_all(
        'SELECT b.*, r.code AS room_code, r.name AS room_name, rc.name AS category_name,
                (SELECT COALESCE(SUM(CASE WHEN type = \'refund\' THEN -amount ELSE amount END), 0)
                 FROM booking_payments bp WHERE bp.booking_id = b.id) AS deposit_paid,
                (SELECT invoice_no FROM invoices i WHERE i.booking_id = b.id ORDER BY id DESC LIMIT 1) AS invoice_no
         FROM bookings b
         JOIN rooms r ON r.id = b.room_id
         JOIN room_categories rc ON rc.id = b.category_id
         WHERE b.customer_id = ?
         ORDER BY b.scheduled_start DESC',
        [$customer['id']]
    );
}

require dirname(__DIR__) . '/includes/header.php';
?>

<div class="flex-between">
  <h1>My Bookings</h1>
  <a href="<?= e(PUBLIC_URL) ?>/index.php" class="btn btn-primary">Book a Room</a>
</div>

<?php if (!$customer): ?>
  <div class="panel"><p>No customer profile found for your account. Please contact the front desk.</p></div>
<?php elseif (!$bookings): ?>
  <div class="panel">
    <p>You have no bookings yet.</p>
    <a href="<?= e(PUBLIC_URL) ?>/index.php" class="btn btn-primary">Browse Rooms</a>
  </div>
<?php else: ?>
  <div class="panel table-wrap">
    <table>
      <thead>
        <tr>
          <th>Reference</th><th>Room</th><th>Date & Time</th><th>Status</th>
          <th>Deposit</th><th>Invoice</th><th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($bookings as $b): ?>
          <tr>
            <td><strong><?= e($b['reference']) ?></strong></td>
            <td><?= e($b['room_code']) ?></td>
            <td><?= e(fmt_datetime($b['scheduled_start'])) ?></td>
            <td><span class="badge badge-<?= e(
                match ($b['status']) {
                    'completed' => 'ok', 'cancelled' => 'bad',
                    'in_session' => 'active', 'confirmed' => 'info',
                    'checked_in' => 'info', default => 'warn',
                }
            ) ?>"><?= e(ucfirst(str_replace('_', ' ', $b['status']))) ?></span></td>
            <td><?= money($b['deposit_paid']) ?> / <?= money($b['deposit_required']) ?></td>
            <td><?= $b['invoice_no'] ? e($b['invoice_no']) : '—' ?></td>
            <td><a href="<?= e(PUBLIC_URL) ?>/booking-view.php?id=<?= (int)$b['id'] ?>" class="btn btn-small">View</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
