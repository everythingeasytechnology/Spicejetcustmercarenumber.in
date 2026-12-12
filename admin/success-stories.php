<?php
require __DIR__ . '/bootstrap.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/success-stories.php';
$storyFeedback = $_SESSION['success_story_feedback'] ?? [];
unset($_SESSION['success_story_feedback']);
$storyLoadError = '';
$storyRows = [];
$editingStory = null;
$editStoryId = filter_input(INPUT_GET, 'edit_story', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    $storyRows = getSuccessStories($conn);
    if ($editStoryId !== null) {
        foreach ($storyRows as $storyRow) {
            if ((int) $storyRow['id'] === $editStoryId) {
                $editingStory = $storyRow;
                break;
            }
        }
        if (!$editingStory) $storyFeedback['errors'][] = 'This success story could not be found.';
    }
} catch (mysqli_sql_exception $error) {
    $storyLoadError = $error->getCode() === 1146
        ? 'Import the updated database.sql file to enable Success Stories.'
        : 'Success stories could not be loaded. Please refresh to try again.';
    error_log('Unable to load the success stories panel (database error ' . $error->getCode() . ').');
}

$storyForm = $editStoryId !== null && !$editingStory ? [] : array_replace($editingStory ?? [], $storyFeedback['old'] ?? []);
$storyValue = static function (string $field) use ($storyForm): string {
    return htmlspecialchars((string) ($storyForm[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$pageTitle = 'Success Stories';
require __DIR__ . '/header.php';
?>
<section class="panel" id="success-stories">
  <div class="panel-heading">
    <div><span class="section-icon" aria-hidden="true">★</span><div><h2>Success Stories</h2><p>Manage placements shown on the public Success Stories page.</p></div></div>
    <a class="story-link" href="../success-story.html">View public page ↗</a>
  </div>

  <?php if ($storyLoadError): ?>
    <p class="error" role="alert"><?= htmlspecialchars($storyLoadError) ?></p>
  <?php else: ?>
    <div class="story-editor" id="story-editor">
      <?php if (isset($storyFeedback['message'])): ?>
        <p class="notice success" role="status"><?= htmlspecialchars($storyFeedback['message']) ?></p>
      <?php endif; ?>
      <?php if (!empty($storyFeedback['errors'])): ?>
        <div class="error settings-error" role="alert">
          <ul>
            <?php foreach ($storyFeedback['errors'] as $error): ?>
              <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <h3><?= $editingStory ? 'Edit success story' : 'Add a success story' ?></h3>
      <form class="story-form" method="post" action="save-success-story.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
        <input type="hidden" name="action" value="save">
        <?php if ($editingStory): ?>
          <input type="hidden" name="id" value="<?= (int) $editingStory['id'] ?>">
        <?php endif; ?>
        <label>Candidate name<input name="candidate_name" maxlength="120" value="<?= $storyValue('candidate_name') ?>" required></label>
        <label>Reference code<input name="reference_code" maxlength="32" value="<?= $storyValue('reference_code') ?>" required></label>
        <label>Category
          <select name="category" required>
            <option value="">Select category</option>
            <?php foreach (SUCCESS_STORY_CATEGORIES as $key => $label): ?>
              <option value="<?= $key ?>" <?= ($storyForm['category'] ?? '') === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Job role<input name="job_role" maxlength="120" value="<?= $storyValue('job_role') ?>" required></label>
        <label>Selected location<input name="location" maxlength="150" value="<?= $storyValue('location') ?>" required></label>
        <label>Training date<input type="date" name="training_date" min="1000-01-01" max="9999-12-31" value="<?= $storyValue('training_date') ?>" required></label>
        <label>Appointment status<input name="appointment_status" maxlength="80" value="<?= $storyValue('appointment_status') ?>" required></label>
        <label class="story-checkbox"><input type="checkbox" name="is_verified" value="1" <?= !empty($storyForm['is_verified']) ? 'checked' : '' ?>> Verified selection</label>
        <label class="story-wide">Candidate photo (optional)
          <?php if (!empty($editingStory['has_photo'])): ?>
            <img class="story-photo-preview" src="../api/get-success-story-photo.php?id=<?= (int) $editingStory['id'] ?>" width="72" height="72" alt="Current candidate photo">
          <?php endif; ?>
          <input type="file" name="photo" accept="<?= implode(',', SUCCESS_STORY_PHOTO_TYPES) ?>" aria-describedby="story-photo-help">
          <small id="story-photo-help">JPG, PNG or WebP, up to 2 MB.<?= !empty($editingStory['has_photo']) ? ' Choose a new file to replace the current photo.' : '' ?></small>
        </label>
        <label class="story-wide">Appointment notice URL (optional)<input type="url" name="notice_url" maxlength="2048" value="<?= $storyValue('notice_url') ?>"></label>
        <label class="story-wide">Quote (optional)<textarea name="quote" maxlength="1000" rows="3"><?= $storyValue('quote') ?></textarea></label>
        <div class="story-actions story-wide">
          <button class="story-save" type="submit"><?= $editingStory ? 'Save Changes' : 'Add Story' ?></button>
          <?php if ($editingStory): ?><a class="story-link" href="success-stories.php#success-stories">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>

    <div class="table-wrap story-table">
      <table>
        <thead><tr><th>Candidate</th><th>Category</th><th>Location</th><th>Training Date</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (!$storyRows): ?><tr><td class="empty-row" colspan="5">No success stories yet.</td></tr><?php endif; ?>
          <?php foreach ($storyRows as $storyRow): ?>
            <tr>
              <td><b><?= htmlspecialchars($storyRow['candidate_name']) ?></b><small><?= htmlspecialchars($storyRow['reference_code']) ?></small></td>
              <td><?= htmlspecialchars(SUCCESS_STORY_CATEGORIES[$storyRow['category']] ?? $storyRow['category']) ?></td>
              <td><?= htmlspecialchars($storyRow['location']) ?></td>
              <td><?= htmlspecialchars($storyRow['training_date']) ?></td>
              <td>
                <div class="story-actions">
                  <a class="story-link" href="success-stories.php?edit_story=<?= (int) $storyRow['id'] ?>#story-editor">Edit</a>
                  <form method="post" action="save-success-story.php" onsubmit="return confirm('Delete this success story from the public page?');">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $storyRow['id'] ?>">
                    <button class="delete-btn" type="submit">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
