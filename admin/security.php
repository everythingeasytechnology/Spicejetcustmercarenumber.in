<?php
require __DIR__ . '/bootstrap.php';

$passwordError = $_SESSION['password_error'] ?? '';
unset($_SESSION['password_error']);

$pageTitle = 'Change Password';
require __DIR__ . '/header.php';
?>
<?php if (isset($_GET['password_updated'])): ?>
  <p class="notice success" role="status">Admin password updated successfully.</p>
<?php endif; ?>
<?php if ($passwordError): ?>
  <p class="notice error" role="alert"><?= htmlspecialchars($passwordError) ?></p>
<?php endif; ?>
<section class="panel" id="security"><div class="panel-heading"><div><span class="section-icon">⌾</span><div><h2>Admin Password</h2><p>Use a strong password that is not used anywhere else.</p></div></div></div><form class="password-form" method="post" action="change-password.php"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><label>Current Password<input type="password" name="current_password" required autocomplete="current-password"></label><label>New Password<input type="password" name="new_password" minlength="8" required autocomplete="new-password"></label><label>Confirm New Password<input type="password" name="confirm_password" minlength="8" required autocomplete="new-password"></label><button type="submit">Update Password</button></form></section>
<?php require __DIR__ . '/footer.php'; ?>
