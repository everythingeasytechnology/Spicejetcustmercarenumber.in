<?php
require __DIR__ . '/bootstrap.php';

require __DIR__ . '/../config.php';
$settings = $conn->query('SELECT * FROM site_settings WHERE id = 1')->fetch_assoc();
$settingsErrors = $_SESSION['settings_errors'] ?? []; $oldSettings = $_SESSION['settings_old'] ?? [];
unset($_SESSION['settings_errors'], $_SESSION['settings_old']);
$formSettings = array_merge($settings, $oldSettings);

$pageTitle = 'Site Settings';
require __DIR__ . '/header.php';
?>
<?php if (isset($_GET['saved'])): ?>
  <p class="notice success" role="status">Website contact details updated successfully.</p>
<?php endif; ?>
<section class="panel" id="settings"><div class="panel-heading"><div><span class="section-icon">⚙</span><div><h2>Website Contact Settings</h2><p>Update public contact details displayed across the website.</p></div></div></div><?php if ($settingsErrors): ?><div class="error settings-error"><strong>Please fix the following:</strong><ul><?php foreach ($settingsErrors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?><form class="settings-form" method="post" action="update-settings.php" novalidate><label>Phone Number<input name="phone" value="<?= htmlspecialchars($formSettings['phone']) ?>" required></label><label>Email Address<input type="email" name="email" value="<?= htmlspecialchars($formSettings['email']) ?>" required></label><label>Registered Address<textarea name="address" required><?= htmlspecialchars($formSettings['address']) ?></textarea></label><button type="submit">Save Settings</button></form></section>
<?php require __DIR__ . '/footer.php'; ?>
