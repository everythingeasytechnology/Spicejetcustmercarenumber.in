<?php

const FLIGHT_PROVIDER_HOST = 'booking-com18.p.rapidapi.com';

function flightProviderKey(): string
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        require __DIR__ . '/../config.php';
        $row = $conn->query('SELECT rapidapi_key FROM flight_api_settings WHERE id = 1')->fetch_assoc();
        if (!empty($row['rapidapi_key'])) return $row['rapidapi_key'];
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() !== 1146) {
            error_log('Unable to load Flight API settings (database error ' . $exception->getCode() . ').');
        }
    }

    return trim((string) getenv('RAPIDAPI_KEY'));
}

function requestFlightProvider(string $endpoint, array $query): array
{
    $key = flightProviderKey();
    if ($key === '') {
        throw new RuntimeException('Live flight search has not been configured.');
    }

    $curl = curl_init('https://' . FLIGHT_PROVIDER_HOST . $endpoint . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 18,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'X-RapidAPI-Host: ' . FLIGHT_PROVIDER_HOST,
            'X-RapidAPI-Key: ' . $key,
        ],
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($status === 429) {
        throw new RuntimeException('Flight search is busy. Please try again later.');
    }
    if ($body === false || $status < 200 || $status >= 300) {
        error_log('Flight provider request failed with HTTP status ' . $status);
        throw new RuntimeException('The flight provider is temporarily unavailable.');
    }
    $result = json_decode($body, true);
    if (!is_array($result) || ($result['status'] ?? null) === false || ($result['success'] ?? null) === false) {
        throw new RuntimeException('The flight provider could not complete this search.');
    }

    $data = $result['data'] ?? $result;
    if (!is_array($data)) throw new RuntimeException('The flight provider returned an unexpected response.');
    return $data;
}

function providerAirportResults(array $response): array
{
    $results = $response['airports'] ?? $response['destinations'] ?? $response['results'] ?? $response;
    $airports = [];
    foreach ($results as $item) {
        if (!is_array($item)) continue;
        $id = $item['id'] ?? $item['entityId'] ?? '';
        $code = $item['code'] ?? $item['iataCode'] ?? $item['skyId'] ?? $item['presentation']['skyId'] ?? '';
        if ($code === '' && is_string($id) && preg_match('/^([A-Z]{3})(?:[._-].+)?$/', $id, $match)) {
            $code = $match[1];
        }
        $name = $item['name'] ?? $item['label'] ?? $item['presentation']['title'] ?? $item['cityName'] ?? '';
        if (!is_string($code) || !preg_match('/^[A-Z]{3}$/', $code) || !is_string($name) || $name === '') continue;

        $airports[$code] = ['name' => $name, 'code' => $code, 'id' => is_scalar($id) ? (string) $id : ''];
    }
    return array_values(array_slice($airports, 0, 10));
}

function providerFlightOffers(array $response): array
{
    $providerError = $response['error'] ?? null;
    if (is_array($providerError) && ($providerError['code'] ?? null) === 'SEARCH_SEARCHFLIGHTS_NO_FLIGHTS_FOUND') {
        return [];
    }

    $offers = $response['flightOffers'] ?? $response['offers'] ?? $response['itineraries'] ?? (array_values($response) === $response ? $response : null);
    if (!is_array($offers)) {
        throw new RuntimeException('The flight provider returned an unexpected results format.');
    }

    $flights = [];
    foreach (array_slice($offers, 0, 50) as $offer) {
        if (!is_array($offer)) continue;
        $segments = $offer['segments'] ?? $offer['legs'] ?? [];
        $routes = [];
        if (!is_array($segments)) continue;
        foreach ($segments as $segment) {
            if (!is_array($segment)) continue;
            $legs = array_values(array_filter((array) ($segment['legs'] ?? []), 'is_array'));
            $first = reset($legs) ?: [];
            $last = end($legs) ?: [];
            $origin = $segment['departureAirport'] ?? $segment['origin'] ?? $first['departureAirport'] ?? [];
            $destination = $segment['arrivalAirport'] ?? $segment['destination'] ?? $last['arrivalAirport'] ?? [];
            $airline = $first['carriersData'][0]['name'] ?? $segment['carriers']['marketing'][0]['name']
                ?? $first['carrierInfo']['operatingCarrier'] ?? '';
            $connections = [];
            $services = [];
            foreach ($legs as $legIndex => $leg) {
                $departureAirport = $leg['departureAirport'] ?? [];
                $arrivalAirport = $leg['arrivalAirport'] ?? [];
                $flightInfo = $leg['flightInfo'] ?? [];
                $carrier = $leg['carriersData'][0] ?? [];
                $carrierCode = $carrier['code'] ?? $flightInfo['carrierInfo']['marketingCarrier'] ?? '';
                if ($legIndex < count($legs) - 1 && !empty($arrivalAirport['code'])) {
                    $connections[] = $arrivalAirport['code'];
                }
                $services[] = [
                    'from' => $departureAirport['code'] ?? '',
                    'to' => $arrivalAirport['code'] ?? '',
                    'departure' => $leg['departureTime'] ?? '',
                    'arrival' => $leg['arrivalTime'] ?? '',
                    'airline' => $carrier['name'] ?? $carrierCode,
                    'number' => isset($flightInfo['flightNumber']) ? $carrierCode . $flightInfo['flightNumber'] : '',
                    'cabin' => $flightInfo['cabinClass'] ?? $leg['cabinClass'] ?? '',
                ];
            }
            $totalTime = $segment['totalTime'] ?? null;
            $stopCount = $segment['stopCount'] ?? ($legs ? count($legs) - 1 : null);
            $routes[] = [
                'from' => $origin['code'] ?? $origin['displayCode'] ?? $origin['id'] ?? '',
                'to' => $destination['code'] ?? $destination['displayCode'] ?? $destination['id'] ?? '',
                'from_name' => $origin['name'] ?? '',
                'to_name' => $destination['name'] ?? '',
                'departure' => $segment['departureTime'] ?? $segment['departure'] ?? $first['departureTime'] ?? '',
                'arrival' => $segment['arrivalTime'] ?? $segment['arrival'] ?? $last['arrivalTime'] ?? '',
                'airline' => $airline,
                'stops' => is_numeric($stopCount) && $stopCount >= 0 ? (int) $stopCount : null,
                'minutes' => is_numeric($totalTime) && $totalTime > 0 ? (int) ceil($totalTime / 60) : null,
                'connections' => $connections,
                'services' => $services,
            ];
        }
        if (!$routes) continue;
        $price = $offer['priceBreakdown']['total'] ?? $offer['price'] ?? [];
        $amount = $price['amount'] ?? $price['raw'] ?? null;
        if (isset($price['units']) && is_numeric($price['units'])) {
            $amount = $price['units'] + ($price['nanos'] ?? 0) / 1000000000;
        }
        $currency = $price['currencyCode'] ?? $price['currency'] ?? '';
        $currency = is_string($currency) ? strtoupper($currency) : '';
        $flights[] = [
            'routes' => $routes,
            'amount' => is_numeric($amount) && is_finite((float) $amount) && $amount >= 0 ? (float) $amount : null,
            'currency' => $currency,
        ];
    }
    if ($offers && !$flights) {
        throw new RuntimeException('The flight provider returned an unexpected itinerary format.');
    }
    return $flights;
}
