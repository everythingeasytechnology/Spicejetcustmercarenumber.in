<?php
require __DIR__ . '/bootstrap.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
require __DIR__ . '/../config.php';

$error = '';
$ready = false;
$hasPhoto = false;
$idNumber = '';

try {
    $photo = $conn->query('SELECT id_number FROM public_photo WHERE id = 1')->fetch_assoc();
    $hasPhoto = $photo !== null;
    $idNumber = $photo['id_number'] ?? '';
    $ready = true;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($csrf, $token)) {
            http_response_code(403);
            exit('Invalid security token.');
        }

        $file = $_FILES['photo'] ?? null;
        $submittedId = $_POST['id_number'] ?? '';
        $idNumber = is_string($submittedId) ? trim($submittedId) : '';
        if (!is_string($submittedId) || !preg_match('/\A[0-9]{0,32}\z/', $idNumber)) {
            $error = 'Enter an ID number using up to 32 digits.';
        } elseif ($hasPhoto && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $stmt = $conn->prepare('UPDATE public_photo SET id_number = ? WHERE id = 1');
            $stmt->bind_param('s', $idNumber);
        } elseif (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_uploaded_file($file['tmp_name']) || $file['size'] > 2097152) {
            $error = 'Choose a PNG, JPEG or WebP photo up to 2 MB.';
        } else {
            $image = file_get_contents($file['tmp_name']);
            $info = $image === false ? false : @getimagesizefromstring($image);
            $mime = $info['mime'] ?? '';
            if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
                $error = 'Choose a valid PNG, JPEG or WebP photo.';
            } else {
                $stmt = $conn->prepare('INSERT INTO public_photo (id, image, mime, id_number) VALUES (1, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE image = ?, mime = ?, id_number = ?');
                $stmt->bind_param('ssssss', $image, $mime, $idNumber, $image, $mime, $idNumber);
            }
        }
        if ($error === '') {
            $stmt->execute();
            $_SESSION['public_photo_saved'] = true;
            header('Location: photo.php', true, 303);
            exit;
        }
    }
} catch (mysqli_sql_exception $exception) {
    $error = in_array($exception->getCode(), [1054, 1146], true)
        ? 'Update the public_photo table to enable this page.'
        : 'The photo could not be loaded or saved. Please try again.';
    error_log('Public photo database error ' . $exception->getCode() . '.');
}

$saved = !empty($_SESSION['public_photo_saved']);
unset($_SESSION['public_photo_saved']);
$pageTitle = 'Public Photo';
require __DIR__ . '/header.php';
?>
<section class="panel">
  <?php if ($saved): ?><p class="notice success" role="status">Public photo saved.</p><?php endif; ?>
  <?php if ($error): ?><p class="notice error" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($ready): ?>
    <form class="story-form" method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
      <label class="story-wide">Public photo
        <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" <?= $hasPhoto ? '' : 'required' ?>>
      </label>
      <label class="story-wide">ID Number
        <input name="id_number" inputmode="numeric" pattern="[0-9]*" maxlength="32" value="<?= htmlspecialchars($idNumber) ?>">
      </label>
      <div class="story-actions story-wide">
        <button class="story-save" type="submit">Save Photo</button>
        <?php if ($hasPhoto): ?><a class="story-link" href="../photo.php" id="public-photo-link">Open Public Page</a><button class="story-save" type="button" id="copy-photo-link">Copy Link</button><?php endif; ?>
      </div>
    </form>
  <?php endif; ?>
</section>
<?php if ($hasPhoto): ?>
<script>
  document.getElementById('copy-photo-link').addEventListener('click', async (event) => {
    const url = document.getElementById('public-photo-link').href;
    try {
      await navigator.clipboard.writeText(url);
      event.target.textContent = 'Link Copied';
    } catch (error) {
      window.prompt('Copy the public photo link', url);
    }
  });
</script>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
