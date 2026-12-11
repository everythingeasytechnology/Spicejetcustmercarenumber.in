<?php
require __DIR__ . '/../includes/flight-provider.php';

header('Content-Type: application/json; charset=utf-8');
$query = trim(filter_input(INPUT_GET, 'query') ?? '');
if (!preg_match('/\A.{2,80}\z/u', $query)) {
    http_response_code(400);
    echo '[]';
    exit;
}

try {
    $airports = providerAirportResults(requestFlightProvider('/flights/v2/auto-complete', ['query' => $query]));
    header('Cache-Control: public, max-age=600');
    echo json_encode($airports);
} catch (RuntimeException $error) {
    http_response_code(503);
    echo '[]';
}
