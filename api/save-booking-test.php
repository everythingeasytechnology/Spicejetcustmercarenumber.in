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

function bookingTestText($value, int $maxLength, bool $required = true): bool
{
    return is_string($value) && strlen($value) <= $maxLength && preg_match('//u', $value)
        && !preg_match('/[\x00-\x1F\x7F]/', $value)
        && (!$required || trim($value) !== '');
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
$profile = $data['profile'] ?? 0;
$origin = $data['origin'] ?? null;
$destination = $data['destination'] ?? null;
$departure = $data['departure'] ?? null;
$return = $data['returnDate'] ?? null;
$adults = $data['adults'] ?? null;
$children = $data['children'] ?? null;
$fare = $data['fare'] ?? null;
$initialFare = $data['initialFare'] ?? null;
$initialPassengers = $data['initialPassengers'] ?? null;
$preferences = $data['preferences'] ?? null;
$contact = $data['contact'] ?? null;
$passengers = $data['passengers'] ?? null;

if (!is_array($data) || !is_string($token) || !preg_match('/\A[a-f0-9]{32}\z/', $token)
    || !in_array($profile, [0, 1, 2], true) || !is_string($origin) || !preg_match('/\A[A-Z]{3}\z/', $origin)
    || !is_string($destination) || !preg_match('/\A[A-Z]{3}\z/', $destination) || $origin === $destination
    || ($departure !== null && !bookingTestDate($departure))
    || ($return !== null && (!bookingTestDate($return) || $departure === null || $return < $departure))
    || !is_int($adults) || $adults < 1 || $adults > 9 || !is_int($children) || $children < 0 || $adults + $children > 10
    || ($fare !== null && (!is_string($fare) || !preg_match('/\A[0-9]{1,10}\.[0-9]{2}\z/', $fare)))
    || !is_array($preferences) || array_values($preferences) !== $preferences || count($preferences) !== $adults + $children) {
    bookingTestResponse(422, ['message' => 'Invalid booking test details. Review your selection and try again.']);
}

if (array_key_exists('initialFare', $data) || array_key_exists('initialPassengers', $data)) {
    if (!is_int($initialPassengers) || $initialPassengers < 1 || $initialPassengers > 10
        || ($initialFare !== null && (!is_string($initialFare) || !preg_match('/\A[0-9]{1,10}\.[0-9]{2}\z/', $initialFare)))) {
        bookingTestResponse(422, ['message' => 'The starting test fare is invalid. Choose the flight again.']);
    }
    $fare = null;
    if ($initialFare !== null) {
        $startingPaise = (int) str_replace('.', '', $initialFare);
        $paise = intdiv($startingPaise * ($adults + $children) + intdiv($initialPassengers, 2), $initialPassengers);
        if ($paise > 999999999999) {
            bookingTestResponse(422, ['message' => 'The estimated test fare is too large.']);
        }
        $fare = sprintf('%d.%02d', intdiv($paise, 100), $paise % 100);
    }
}

$email = is_array($contact) && is_string($contact['email'] ?? null) ? trim($contact['email']) : '';
$countryCode = is_array($contact) && is_string($contact['countryCode'] ?? null) ? $contact['countryCode'] : '';
$mobileInput = is_array($contact) && is_string($contact['mobile'] ?? null) ? $contact['mobile'] : '';
$mobile = preg_replace('/\D+/', '', $mobileInput);
if (!bookingTestText($email, 254) || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || !in_array($countryCode, ['+91', '+1', '+44', '+971'], true)
    || !preg_match('/\A[0-9 ()+-]{7,20}\z/', $mobileInput)
    || !preg_match('/\A[0-9]{7,15}\z/', $mobile)
    || !is_array($passengers) || array_values($passengers) !== $passengers
    || count($passengers) !== $adults + $children) {
    bookingTestResponse(422, ['message' => 'Enter a valid email, phone number and passenger details.']);
}

$passengerDetails = [];
foreach ($passengers as $passenger) {
    if (!is_array($passenger)) {
        bookingTestResponse(422, ['message' => 'Enter valid passenger details.']);
    }
    $title = $passenger['title'] ?? null;
    $firstName = is_string($passenger['firstName'] ?? null) ? trim($passenger['firstName']) : null;
    $lastName = is_string($passenger['lastName'] ?? null) ? trim($passenger['lastName']) : null;
    $dateOfBirth = $passenger['dateOfBirth'] ?? null;
    $gender = $passenger['gender'] ?? null;
    $nationality = $passenger['nationality'] ?? '';
    $frequentFlyerNumber = $passenger['frequentFlyerNumber'] ?? '';
    if (!in_array($title, ['Mr', 'Ms', 'Mrs'], true)
        || !bookingTestText($firstName, 120) || !bookingTestText($lastName, 120)
        || ($dateOfBirth !== null && $dateOfBirth !== '' && !bookingTestDate($dateOfBirth))
        || ($gender !== null && $gender !== '' && !in_array($gender, ['Female', 'Male', 'Other'], true))
        || !bookingTestText($nationality, 100, false)
        || !bookingTestText($frequentFlyerNumber, 64, false)) {
        bookingTestResponse(422, ['message' => 'Enter valid passenger details.']);
    }
    $passengerDetails[] = [
        'title' => $title,
        'firstName' => $firstName,
        'lastName' => $lastName,
        'dateOfBirth' => $dateOfBirth === '' ? null : $dateOfBirth,
        'gender' => $gender === '' ? null : $gender,
        'nationality' => trim($nationality) === '' ? null : trim($nationality),
        'frequentFlyerNumber' => trim($frequentFlyerNumber) === '' ? null : trim($frequentFlyerNumber),
    ];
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
$encodedPassengers = json_encode($passengerDetails);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require __DIR__ . '/../config.php';
    $stmt = $conn->prepare('INSERT INTO booking_test_requests
        (request_token, sample_profile, origin, destination, departure_date, return_date, adults, children,
         estimated_fare_inr, preferences, contact_email, contact_country_code, contact_mobile, passenger_details)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)');
    $stmt->bind_param('sissssiissssss', $token, $profile, $origin, $destination, $departure, $return, $adults, $children,
        $fare, $encodedPreferences, $email, $countryCode, $mobile, $encodedPassengers);
    $stmt->execute();
    bookingTestResponse(200, ['id' => (int) $conn->insert_id]);
} catch (mysqli_sql_exception $exception) {
    error_log('Booking test database error ' . $exception->getCode() . '.');
    bookingTestResponse(503, ['message' => 'The test request could not be saved. Please try again.']);
}
