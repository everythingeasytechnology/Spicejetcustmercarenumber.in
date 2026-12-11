<?php
require __DIR__ . '/bootstrap.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../config.php';

$error = '';
$ready = false;
$savedKey = false;

try {
    $savedKey = (bool) $conn->query('SELECT id FROM flight_api_settings WHERE id = 1')->fetch_row();
    $ready = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($csrf, $token)) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        $submittedKey = $_POST['rapidapi_key'] ?? '';
        $key = is_string($submittedKey) ? trim($submittedKey) : '';
        if (!preg_match('/\A[A-Za-z0-9._-]{1,255}\z/', $key)) {
            $error = 'Enter a valid RapidAPI key.';
        } else {
            $stmt = $conn->prepare('INSERT INTO flight_api_settings (id, rapidapi_key) VALUES (1, ?)
                ON DUPLICATE KEY UPDATE rapidapi_key = ?');
            $stmt->bind_param('ss', $key, $key);
            $stmt->execute();
            $_SESSION['flight_api_saved'] = true;
            header('Location: flight-api.php', true, 303);
            exit;
        }
    }
} catch (mysqli_sql_exception $exception) {
    $error = $exception->getCode() === 1146
        ? 'Create the flight_api_settings table from database.sql to enable this page.'
        : 'Flight API settings could not be loaded or saved. Please try again.';
    error_log('Flight API settings database error ' . $exception->getCode() . '.');
}

$saved = !empty($_SESSION['flight_api_saved']);
unset($_SESSION['flight_api_saved']);
$environmentKey = getenv('RAPIDAPI_KEY');
$pageTitle = 'Flight API';
require __DIR__ . '/header.php';
?>
<section class="panel">
  <?php if ($saved): ?><p class="notice success" role="status">RapidAPI key saved.</p><?php endif; ?>
  <?php if ($error): ?><p class="notice error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($ready): ?>
    <p>
      <?php if ($savedKey): ?>Flight search uses the key saved here.
      <?php elseif (is_string($environmentKey) && trim($environmentKey) !== ''): ?>Flight search uses the PHP server key.
      <?php else: ?>Add a key from your Booking COM subscription to enable airport suggestions and flight search.
      <?php endif; ?>
    </p>
    <form class="story-form" method="post">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <label class="story-wide">RapidAPI key
        <input type="password" name="rapidapi_key" autocomplete="new-password" maxlength="255" spellcheck="false" required>
      </label>
      <div class="story-wide"><button class="story-save" type="submit"><?= $savedKey ? 'Replace API Key' : 'Save API Key' ?></button></div>
    </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
