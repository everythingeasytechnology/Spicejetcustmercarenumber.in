<?php
require __DIR__ . '/bootstrap.php';

require __DIR__ . '/../config.php';
$applicationCount = (int) $conn->query('SELECT COUNT(*) AS total FROM applications')->fetch_assoc()['total'];
$messageCount = (int) $conn->query('SELECT COUNT(*) AS total FROM contact_messages')->fetch_assoc()['total'];
$todayApplications = (int) $conn->query('SELECT COUNT(*) AS total FROM applications WHERE DATE(created_at) = CURDATE()')->fetch_assoc()['total'];

$pageTitle = 'Admin Dashboard';
require __DIR__ . '/header.php';
?>
<section class="stats-grid"><article><span class="stat-icon red">▣</span><div><small>Total Applications</small><strong><?= $applicationCount ?></strong><em><?= $todayApplications ?> received today</em></div></article><article><span class="stat-icon blue">✉</span><div><small>Contact Enquiries</small><strong><?= $messageCount ?></strong><em>Customer messages</em></div></article><article><span class="stat-icon green">✓</span><div><small>Website Status</small><strong>Live</strong><em>Database connected</em></div></article></section>
<?php require __DIR__ . '/footer.php'; ?>
