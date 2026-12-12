<?php

require_once __DIR__ . '/../includes/success-stories.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    http_response_code(404);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require_once __DIR__ . '/../config.php';
    $stmt = $conn->prepare('SELECT image, mime FROM success_story_photos WHERE story_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $photo = $stmt->get_result()->fetch_assoc();
    if (!$photo || !in_array($photo['mime'], SUCCESS_STORY_PHOTO_TYPES, true)) {
        http_response_code(404);
        exit;
    }

    header('Content-Type: ' . $photo['mime']);
    echo $photo['image'];
} catch (mysqli_sql_exception $error) {
    error_log('Unable to load success story photo (database error ' . $error->getCode() . ').');
    http_response_code(503);
}
