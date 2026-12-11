<?php
require __DIR__ . '/bootstrap.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../config.php';

$payment = null;
$error = '';
$amount = '';
$tableReady = false;
$isQrRequest = isset($_GET['qr']);

try {
    $columns = $isQrRequest ? 'qr_image, qr_mime' : 'amount';
    $result = $conn->query("SELECT $columns FROM payment_settings WHERE id = 1");
    if (!$result) {
        throw new mysqli_sql_exception('Unable to load payment settings.', $conn->errno);
    }
    $payment = $result->fetch_assoc();
    $tableReady = true;

    if ($isQrRequest) {
        if (!$payment) {
            http_response_code(404);
            exit;
        }
        header('Content-Type: ' . $payment['qr_mime']);
        header('X-Content-Type-Options: nosniff');
        echo $payment['qr_image'];
        exit;
    }

    $amount = $payment['amount'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($csrf, $token)) {
            http_response_code(403);
            exit('Invalid security token.');
        }
        $postedAmount = $_POST['amount'] ?? '';
        $amount = is_string($postedAmount) ? trim($postedAmount) : '';
        $file = $_FILES['qr_image'] ?? null;
        $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if (!preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $amount) || (float) $amount <= 0) {
            $error = 'Enter a valid amount greater than zero.';
        } elseif ($payment && $uploadError === UPLOAD_ERR_NO_FILE) {
            $stmt = $conn->prepare('UPDATE payment_settings SET amount = ? WHERE id = 1');
            $stmt->bind_param('s', $amount);
        } elseif ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] > 2097152) {
            $error = 'Choose a PNG, JPEG or WebP QR image up to 2 MB.';
        } else {
            $image = file_get_contents($file['tmp_name']);
            $info = $image === false ? false : @getimagesizefromstring($image);
            $mime = $info['mime'] ?? '';
            if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
                $error = 'Choose a valid PNG, JPEG or WebP QR image.';
            } else {
                $stmt = $conn->prepare('INSERT INTO payment_settings (id, amount, qr_image, qr_mime)
                    VALUES (1, ?, ?, ?) ON DUPLICATE KEY UPDATE amount = ?, qr_image = ?, qr_mime = ?');
                $stmt->bind_param('ssssss', $amount, $image, $mime, $amount, $image, $mime);
            }
        }

        if ($error === '' && $stmt->execute()) {
            $_SESSION['payment_saved'] = true;
            header('Location: payment.php', true, 303);
            exit;
        }
        if ($error === '') $error = 'Payment details could not be saved. Please try again.';
    }
} catch (mysqli_sql_exception $exception) {
    if ($isQrRequest) {
        http_response_code(404);
        exit;
    }
    $error = $exception->getCode() === 1146
        ? 'Import the updated database.sql to enable Payment.'
        : 'Payment details could not be loaded or saved. Please try again.';
    error_log('Payment settings database error ' . $exception->getCode() . '.');
}

$saved = !empty($_SESSION['payment_saved']);
unset($_SESSION['payment_saved']);
$pageTitle = 'Payment';
require __DIR__ . '/header.php';
?>
<section class="panel payment-panel">
  <?php if ($saved): ?><p class="notice success" role="status">Payment details saved.</p><?php endif; ?>
  <?php if ($error): ?><p class="notice error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($payment): ?>
    <div class="payment-preview">
      <img src="payment.php?qr=1" alt="Saved payment QR code" width="180">
      <strong>₹<?= htmlspecialchars($payment['amount']) ?></strong>
      <button class="story-save" id="print-payment-qr" type="button" disabled>Print QR</button>
    </div>
    <section class="payment-share-box" aria-labelledby="payment-share-title">
      <h2 id="payment-share-title">Public payment link</h2>
      <p>Share a read-only page showing only the current payment QR and amount.</p>
      <label for="payment-share-url">Share URL</label>
      <div class="payment-share-controls">
        <input id="payment-share-url" type="url" value="../payment-link.php" readonly>
        <button class="story-save" id="copy-payment-link" type="button">Copy link</button>
      </div>
      <a href="../payment-link.php" target="_blank" rel="noopener">Open public payment page ↗</a>
      <p id="payment-share-status" role="status" aria-live="polite"></p>
    </section>
  <?php endif; ?>
  <?php if ($tableReady): ?>
    <form class="story-form payment-form" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <label>Payment QR image
        <input type="file" name="qr_image" accept="image/png,image/jpeg,image/webp" <?= $payment ? '' : 'required' ?>>
      </label>
      <label>Amount (₹)
        <input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" value="<?= htmlspecialchars($amount) ?>" required>
      </label>
      <div class="story-wide"><button class="story-save" type="submit">Save Payment</button></div>
    </form>
  <?php endif; ?>
</section>
<?php if ($payment): ?>
<script>
  const paymentQr = document.querySelector('.payment-preview img');
  const printQrButton = document.getElementById('print-payment-qr');
  function enablePrintQr() {
    printQrButton.disabled = paymentQr.naturalWidth === 0;
  }
  paymentQr.addEventListener('load', enablePrintQr);
  enablePrintQr();
  printQrButton.addEventListener('click', () => window.print());

  const shareUrl = document.getElementById('payment-share-url');
  const copyLinkButton = document.getElementById('copy-payment-link');
  const shareStatus = document.getElementById('payment-share-status');
  shareUrl.value = new URL('../payment-link.php', window.location.href).href;
  copyLinkButton.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(shareUrl.value);
      shareStatus.textContent = 'Public payment link copied.';
    } catch (error) {
      shareUrl.focus();
      shareUrl.select();
      shareStatus.textContent = 'Could not copy automatically. The link is selected; copy it manually.';
    }
  });
</script>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
