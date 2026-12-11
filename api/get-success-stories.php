<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../includes/success-stories.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once __DIR__ . '/../config.php';
    echo json_encode(['status' => 'success', 'data' => getSuccessStories($conn)], JSON_THROW_ON_ERROR);
} catch (mysqli_sql_exception | JsonException $error) {
    error_log('Unable to load success stories (error ' . $error->getCode() . ').');
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Unable to load success stories.']);
}
