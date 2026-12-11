<?php
require __DIR__ . '/bootstrap.php';

require __DIR__ . '/../config.php';
$messages = $conn->query('SELECT * FROM contact_messages ORDER BY id DESC');
$messageCount = $messages->num_rows;

$pageTitle = 'Enquiries';
require __DIR__ . '/header.php';
?>
<?php if (isset($_GET['deleted'])): ?>
  <p class="notice success" role="status">Record deleted successfully.</p>
<?php endif; ?>
<section class="panel" id="enquiries"><div class="panel-heading"><div><span class="section-icon">✉</span><div><h2>Contact Us Enquiries</h2><p>Messages received through the Contact Us page.</p></div></div><span class="record-count"><?= $messageCount ?> records</span></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Sender</th><th>Phone</th><th>Category</th><th>Reference</th><th>Message</th><th>Submitted</th><th>Action</th></tr></thead><tbody><?php if ($messages->num_rows === 0): ?><tr><td colspan="8" class="empty-row">No enquiries received yet.</td></tr><?php endif; ?><?php while ($row = $messages->fetch_assoc()): ?><tr><td><span class="id-chip">#<?= $row['id'] ?></span></td><td><b><?= htmlspecialchars($row['full_name']) ?></b><small><?= htmlspecialchars($row['email']) ?></small></td><td><?= htmlspecialchars($row['phone']) ?></td><td><span class="role-chip neutral"><?= htmlspecialchars($row['category']) ?></span></td><td><?= htmlspecialchars($row['reference_id'] ?: '—') ?></td><td class="message-cell"><?= nl2br(htmlspecialchars($row['message'])) ?></td><td><?= htmlspecialchars($row['created_at']) ?></td><td><form method="post" action="delete.php" onsubmit="return confirm('Delete this enquiry permanently?');"><input type="hidden" name="csrf_token" value="<?= $csrf ?>"><input type="hidden" name="type" value="message"><input type="hidden" name="id" value="<?= $row['id'] ?>"><button class="delete-btn" type="submit">Delete</button></form></td></tr><?php endwhile; ?></tbody></table></div></section>
<?php require __DIR__ . '/footer.php'; ?>
