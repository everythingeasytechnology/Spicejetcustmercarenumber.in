<?php
require __DIR__ . '/bootstrap.php';

require __DIR__ . '/../config.php';
$applications = $conn->query('SELECT * FROM applications ORDER BY id DESC');
$applicationCount = $applications->num_rows;

$pageTitle = 'Applications';
require __DIR__ . '/header.php';
?>
<?php if (isset($_GET['deleted'])): ?>
  <p class="notice success" role="status">Record deleted successfully.</p>
<?php endif; ?>
<section class="panel" id="applications"><div class="panel-heading"><div><span class="section-icon">▣</span><div><h2>Apply Now Applications</h2><p>Applications submitted from the public career form.</p></div></div><span class="record-count"><?= $applicationCount ?> records</span></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Candidate</th><th>Contact</th><th>DOB</th><th>Job Applied For</th><th>Location</th><th>Submitted</th><th>Action</th></tr></thead><tbody><?php if ($applications->num_rows === 0): ?><tr><td colspan="8" class="empty-row">No applications received yet.</td></tr><?php endif; ?><?php while ($row = $applications->fetch_assoc()): ?><tr><td><span class="id-chip">#<?= $row['id'] ?></span></td><td><b><?= htmlspecialchars($row['user_name']) ?></b><small><?= htmlspecialchars($row['email']) ?></small></td><td><?= htmlspecialchars($row['contact']) ?></td><td><?= htmlspecialchars($row['dob']) ?></td><td><span class="role-chip"><?= htmlspecialchars($row['job_role']) ?></span></td><td><?= htmlspecialchars($row['location']) ?></td><td><?= htmlspecialchars($row['created_at']) ?></td><td><form method="post" action="delete.php" onsubmit="return confirm('Delete this application permanently?');"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="type" value="application"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="delete-btn" type="submit">Delete</button></form></td></tr><?php endwhile; ?></tbody></table></div></section>
<?php require __DIR__ . '/footer.php'; ?>
