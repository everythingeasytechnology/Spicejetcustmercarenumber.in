<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function bookingTestResponse(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body);
    exit;
}

function bookingTestDate($value): bool
{
    return is_string($value) && preg_match('/\A([1-9][0-9]{3})-([0-9]{2})-([0-9]{2})\z/', $value, $date)
        && checkdate((int) $date[2], (int) $date[3], (int) $date[1]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    bookingTestResponse(405, ['message' => 'Send a booking test submission.']);
}
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
    bookingTestResponse(415, ['message' => 'Send the booking test as JSON.']);
}

$body = file_get_contents('php://input', false, null, 0, 8193);
$data = is_string($body) && strlen($body) <= 8192 ? json_decode($body, true) : null;
$token = $data['token'] ?? null;
$profile = $data['profile'] ?? null;
$origin = $data['origin'] ?? null;
$destination = $data['destination'] ?? null;
$departure = $data['departure'] ?? null;
$return = $data['returnDate'] ?? null;
$adults = $data['adults'] ?? null;
$children = $data['children'] ?? null;
$fare = $data['fare'] ?? null;
$preferences = $data['preferences'] ?? null;

if (!is_array($data) || !is_string($token) || !preg_match('/\A[a-f0-9]{32}\z/', $token)
    || !in_array($profile, [1, 2], true) || !is_string($origin) || !preg_match('/\A[A-Z]{3}\z/', $origin)
    || !is_string($destination) || !preg_match('/\A[A-Z]{3}\z/', $destination) || $origin === $destination
    || ($departure !== null && !bookingTestDate($departure))
    || ($return !== null && (!bookingTestDate($return) || $departure === null || $return < $departure))
    || !is_int($adults) || $adults < 1 || $adults > 9 || !in_array($children, [0, 1], true)
    || ($fare !== null && (!is_string($fare) || !preg_match('/\A[0-9]{1,10}\.[0-9]{2}\z/', $fare)))
    || !is_array($preferences) || array_values($preferences) !== $preferences || count($preferences) !== $adults + $children) {
    bookingTestResponse(422, ['message' => 'Invalid booking test details. Review your selection and try again.']);
}

$allowed = [
    'seat' => ['none', 'window', 'aisle'],
    'meal' => ['none', 'vegetarian', 'non-vegetarian'],
    'baggage' => ['0', '5', '10'],
    'assistance' => ['none', 'wheelchair', 'other'],
];
$samplePreferences = [];
foreach ($preferences as $passenger) {
    $choices = [];
    foreach ($allowed as $field => $options) {
        $choice = $passenger[$field] ?? null;
        if (!in_array($choice, $options, true)) {
            bookingTestResponse(422, ['message' => 'Select valid sample travel preferences.']);
        }
        $choices[$field] = $choice;
    }
    $samplePreferences[] = $choices;
}
$encodedPreferences = json_encode($samplePreferences);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require __DIR__ . '/../config.php';
    $stmt = $conn->prepare('INSERT INTO booking_test_requests
        (request_token, sample_profile, origin, destination, departure_date, return_date, adults, children,
         estimated_fare_inr, preferences) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
    $stmt->bind_param('sissssiiss', $token, $profile, $origin, $destination, $departure, $return, $adults, $children,
        $fare, $encodedPreferences);
    $stmt->execute();
    bookingTestResponse(200, ['id' => (int) $conn->insert_id]);
} catch (mysqli_sql_exception $exception) {
    error_log('Booking test database error ' . $exception->getCode() . '.');
    bookingTestResponse(503, ['message' => 'The test request could not be saved. Please try again.']);
}
