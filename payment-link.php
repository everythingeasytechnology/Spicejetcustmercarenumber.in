<?php
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$isDemo = isset($_GET['demo']) && $_GET['demo'] === '1';
$isQrImage = !$isDemo && isset($_GET['qr']);
$payment = null;
$error = '';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require __DIR__ . '/config.php';
    $columns = $isQrImage ? 'qr_image, qr_mime' : 'amount';
    $result = $conn->query("SELECT $columns FROM payment_settings WHERE id = 1");
    $payment = $result->fetch_assoc();
} catch (mysqli_sql_exception $exception) {
    error_log('Public payment details database error ' . $exception->getCode() . '.');
    $error = 'Payment details are temporarily unavailable.';
}

if ($isQrImage) {
    if ($error !== '') {
        http_response_code(503);
        exit;
    }
    if (!$payment || !in_array($payment['qr_mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $payment['qr_mime']);
    echo $payment['qr_image'];
    exit;
}

$demoAmount = $_GET['amount'] ?? null;
if ($isDemo && (!is_string($demoAmount)
    || !preg_match('/\A[0-9]{1,10}\.[0-9]{2}\z/', $demoAmount)
    || (float) $demoAmount <= 0)) {
    http_response_code(400);
    $error = 'A valid booking estimate is required.';
} elseif (!$payment && $error === '') {
    http_response_code(404);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="referrer" content="no-referrer">
  <title><?= $isDemo ? 'Demo payment preview' : 'Payment QR and Amount' ?></title>
  <link rel="stylesheet" href="./assets/css2">
  <link rel="stylesheet" href="./assets/styles.css">
  <link rel="stylesheet" href="./assets/payment-link.css">
</head>
<body class="payment-link-page">
  <header class="payment-link-header">
    <a href="./index.html" aria-label="SpiceJet home"><img src="./assets/brand-logo.png" alt="SpiceJet"></a>
    <span><?= $isDemo ? 'Demo payment preview' : 'Payment details' ?></span>
  </header>
  <main class="payment-link-main">
    <section class="payment-link-card" aria-labelledby="payment-title">
      <?php if (!$isDemo): ?>
      <p id="payment-countdown" class="payment-countdown" role="status">Payment scanner valid for <strong>10:00</strong></p>
      <?php endif; ?>
      <?php if ($error): ?>
        <h1 id="payment-title">Payment details unavailable</h1>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
      <?php elseif (!$payment): ?>
        <h1 id="payment-title">Payment details not published</h1>
        <p>The administrator has not uploaded a payment QR and amount yet.</p>
      <?php else: ?>
        <?php if ($isDemo): ?>
          <h1 id="payment-title">Demo only · Do not pay</h1>
          <p class="payment-link-instructions">This estimate comes from the booking link. No flight has been booked.</p>
        <?php else: ?>
        <p class="payment-link-eyebrow">PAYMENT QR</p>
        <h1 id="payment-title">Scan to pay</h1>
        <p class="payment-link-instructions">Scan this QR code using your payment app, then verify the amount and payee before confirming.</p>
        <?php endif; ?>
        <p class="payment-link-amount">₹<?= htmlspecialchars(number_format((float) ($isDemo ? $demoAmount : $payment['amount']), 2, '.', ','), ENT_QUOTES, 'UTF-8') ?></p>
        <img class="payment-link-qr" src="./payment-link.php?qr=1" alt="Payment QR code">
        <p class="payment-link-disclaimer">This page displays payment details only. It does not process or confirm a payment.</p>
      <?php endif; ?>
      <?php if ($isDemo): ?>
        <a class="payment-link-return" href="./booking-test.html?summary=1">Return to request summary</a>
      <?php endif; ?>
    </section>
  </main>
  <script>
    (() => {
      const countdown = document.getElementById('payment-countdown');
      if (!countdown) return;
      let seconds = 10 * 60;
      const timer = window.setInterval(() => {
        seconds -= 1;
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = String(seconds % 60).padStart(2, '0');
        countdown.querySelector('strong').textContent = `${minutes}:${remainingSeconds}`;
        if (seconds <= 0) {
          window.clearInterval(timer);
          window.location.href = './index.html';
        }
      }, 1000);
    })();
  </script>
</body>
</html>
