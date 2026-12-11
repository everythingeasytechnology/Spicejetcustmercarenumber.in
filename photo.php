<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$photo = null;
$loadFailed = false;
$imageRequest = isset($_GET['image']);
header('Cache-Control: no-store');
try {
    require __DIR__ . '/config.php';
    $columns = $imageRequest ? 'image, mime' : 'id_number';
    $photo = $conn->query("SELECT $columns FROM public_photo WHERE id = 1")->fetch_assoc();
} catch (mysqli_sql_exception $exception) {
    $loadFailed = true;
    error_log('Unable to load the public photo (database error ' . $exception->getCode() . ').');
}

if (!$photo) http_response_code($loadFailed ? 503 : 404);
if ($imageRequest) {
    if ($photo) {
        header('Content-Type: ' . $photo['mime']);
        header('X-Content-Type-Options: nosniff');
        echo $photo['image'];
    }
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Shared Photo</title>
  <style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f5f7fb; font: 16px system-ui, sans-serif; }
    main { padding: 16px; }
    img { display: block; max-width: 100%; max-height: calc(100vh - 32px); object-fit: contain; }
    .photo-id { margin: 12px 0 0; text-align: center; overflow-wrap: anywhere; }
  </style>
</head>
<body>
  <main>
    <?php if ($photo): ?>
      <img src="photo.php?image=1" alt="Shared personal photo">
      <?php if ($photo['id_number'] !== ''): ?>
        <p class="photo-id">ID Number: <?= htmlspecialchars($photo['id_number']) ?></p>
      <?php endif; ?>
    <?php else: ?>
      <p><?= $loadFailed ? 'Photo temporarily unavailable.' : 'No photo has been shared yet.' ?></p>
    <?php endif; ?>
  </main>
</body>
</html>
