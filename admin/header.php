<?php
if (empty($_SESSION['admin_id']) || !isset($pageTitle)) {
    http_response_code(404);
    exit;
}
$navigation = [
    'dashboard.php' => 'Overview',
    'settings.php' => 'Site Settings',
    'flight-api.php' => 'Flight API',
    'booking-test-requests.php' => 'Booking Test Requests',
    'success-stories.php' => 'Success Stories',
    'payment.php' => 'Payment',
    'photo.php' => 'Public Photo',
    'security.php' => 'Change Password',
    'applications.php' => 'Applications',
    'enquiries.php' => 'Enquiries',
];
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?> | SpiceJet Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<aside class="sidebar" id="admin-sidebar">
  <a class="admin-brand" href="dashboard.php"><img src="../assets/brand-logo.png" alt="SpiceJet"><small>ADMINISTRATION</small></a>
  <nav aria-label="Admin navigation">
    <?php foreach ($navigation as $url => $label): ?>
      <a href="<?= $url ?>" <?= $currentPage === $url ? 'class="active" aria-current="page"' : '' ?>><?= $label ?></a>
    <?php endforeach; ?>
    <a href="../index.html" target="_blank" rel="noopener">↗ View Website</a>
  </nav>
  <a class="sidebar-logout" href="logout.php">Logout</a>
</aside>
<div class="admin-shell">
  <header class="admin-topbar">
    <div><button class="menu-button" type="button" aria-label="Toggle navigation" aria-controls="admin-sidebar" aria-expanded="false">☰</button><span class="breadcrumb">Administration / <?= htmlspecialchars($pageTitle) ?></span></div>
    <div class="admin-user"><span class="avatar">A</span><div><b><?= htmlspecialchars($_SESSION['admin_username']) ?></b><small>Administrator</small></div><a href="logout.php">Logout</a></div>
  </header>
  <main class="admin-main">
    <div class="page-heading"><h1><?= htmlspecialchars($pageTitle) ?></h1></div>
