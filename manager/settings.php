<?php
/**
 * KTV RUSH — Manager System Settings
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

start_secure_session();

$user = require_role(ROLE_ADMIN);

$PAGE_TITLE = 'System Settings';
$errors = [];
$success = [];

csrf_require();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $settings = (array)($_POST['settings'] ?? []);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($settings as $key => $value) {
            // Only allow updating existing keys (never create new ones)
            db_exec('UPDATE system_settings SET value = ? WHERE `key` = ?', [trim((string)$value), $key]);
        }
        $pdo->commit();
        audit_log('SETTINGS_UPDATED', 'system', null, implode(', ', array_keys($settings)));
        $success[] = 'Settings saved.';
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errors[] = 'Failed to save settings: ' . $e->getMessage();
    }
}

// Group settings for display
$allSettings = db_all('SELECT * FROM system_settings ORDER BY group_name, `key`');
$grouped = [];
foreach ($allSettings as $s) {
    $grouped[$s['group_name']][] = $s;
}

$groupLabels = [
    'business'   => 'Business Information',
    'booking'    => 'Booking Policy',
    'policy'     => 'Cancellation Policy',
    'billing'    => 'Billing & Tax',
    'operations' => 'Operations',
    'general'    => 'General',
];

require dirname(__DIR__) . '/includes/header.php';
?>

<h1>System Settings</h1>
<p class="text-muted">Changes take effect immediately. These values drive booking validation, pricing, and billing.</p>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>
<?php foreach ($success as $msg): ?><div class="flash flash-success"><?= e($msg) ?></div><?php endforeach; ?>

<form method="post">
  <?= csrf_field() ?>
  <?php foreach ($grouped as $group => $items): ?>
  <div class="panel">
    <h2><?= e($groupLabels[$group] ?? ucfirst($group)) ?></h2>
    <?php foreach ($items as $s): ?>
    <div class="form-group">
      <label for="set-<?= e($s['key']) ?>"><?= e($s['label']) ?></label>
      <input type="text" id="set-<?= e($s['key']) ?>" name="settings[<?= e($s['key']) ?>]" value="<?= e($s['value']) ?>">
      <?php if ($s['description']): ?><p class="form-hint"><?= e($s['description']) ?></p><?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
  <button type="submit" name="save_settings" value="1" class="btn btn-primary">Save All Settings</button>
</form>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
