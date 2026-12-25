<?php
require __DIR__ . '/includes/flight-provider.php';
require __DIR__ . '/includes/flight-fare.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$trip = filter_input(INPUT_GET, 'trip') ?? '';
$from = filter_input(INPUT_GET, 'from') ?? '';
$to = filter_input(INPUT_GET, 'to') ?? '';
$depart = filter_input(INPUT_GET, 'depart') ?? '';
$returnDate = filter_input(INPUT_GET, 'return') ?? '';
$adults = filter_input(INPUT_GET, 'adults', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9]]);
$childAge = filter_input(INPUT_GET, 'child_age', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 17]]);
$today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d');
$flights = [];
$error = '';

function validTravelDate(string $date): bool
{
    return (bool) preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts)
        && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function flightText($value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function flightTime($value): string
{
    if (!is_string($value) || $value === '') return '';
    try {
        return (new DateTimeImmutable($value))->format('d M, H:i');
    } catch (Exception $error) {
        return $value;
    }
}

function flightDuration(?int $minutes): string
{
    if ($minutes === null) return '';
    $hours = intdiv($minutes, 60);
    $remainder = $minutes % 60;
    return trim(($hours ? $hours . 'h ' : '') . ($remainder ? $remainder . 'm' : ''));
}

function flightStopLabel(?int $stops): string
{
    if ($stops === null) return 'Stops unavailable';
    if ($stops === 0) return 'Nonstop';
    return $stops . ($stops === 1 ? ' stop' : ' stops');
}

if (!in_array($trip, ['oneway', 'roundtrip'], true) || !preg_match('/\A[A-Z]{3}\z/', $from)
    || !preg_match('/\A[A-Z]{3}\z/', $to) || $from === $to || !$adults || $childAge === false
    || !validTravelDate($depart) || $depart < $today
    || ($trip === 'roundtrip' && (!validTravelDate($returnDate) || $returnDate < $depart))) {
    http_response_code(400);
    $error = 'Choose valid airports, travel dates and passengers to search flights.';
} else {
    $params = [
        'departId' => $from,
        'arrivalId' => $to,
        'departDate' => $depart,
        'adults' => $adults,
    ];
    if ($childAge !== null) $params['children'] = $childAge;
    if ($trip === 'roundtrip') $params['returnDate'] = $returnDate;

    try {
        $endpoint = $trip === 'roundtrip' ? '/flights/v2/search-roundtrip' : '/flights/v2/search-oneway';
        $flights = providerFlightOffers(requestFlightProvider($endpoint, $params));
        $rates = flightRupeeRates(array_column($flights, 'currency'));
    } catch (RuntimeException $exception) {
        http_response_code(503);
        $error = $exception->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Flight Results</title>
  <link rel="stylesheet" href="./assets/css2">
  <link rel="stylesheet" href="./assets/styles.css">
  <link rel="stylesheet" href="./assets/flight-results.css">
</head>
<body data-flight-layout>
  <div data-shared-header></div>
  <main class="flight-main">
    <div class="flight-hero">
      <div class="flight-container">
        <a class="back" href="./index.html#tab-flights">← New search</a>
        <h1>Flight results</h1>
        <?php if (!$error): ?>
          <p class="search-summary">
            <strong><?= flightText($from) ?> → <?= flightText($to) ?></strong>
            <span><?= $trip === 'roundtrip' ? 'Round trip' : 'One way' ?> · <?= flightText(date('d M Y', strtotime($depart))) ?>
              <?php if ($trip === 'roundtrip'): ?> to <?= flightText(date('d M Y', strtotime($returnDate))) ?><?php endif; ?> ·
              <?= (int) $adults ?> <?= $adults === 1 ? 'adult' : 'adults' ?><?= $childAge === null ? '' : ', 1 child' ?>
            </span>
          </p>
        <?php endif; ?>
      </div>
    </div>
    <div class="flight-container flight-results-content">
      <?php if ($error): ?>
        <p class="flight-notice" role="alert"><?= flightText($error) ?></p>
      <?php else: ?>
        <?php if (!$flights): ?>
          <p class="flight-notice">No flights found for these dates. Try another date or route.</p>
        <?php else: ?>
          <div class="flight-results-layout">
            <aside class="flight-filter-panel" aria-labelledby="filter-heading">
              <div class="flight-filter-heading"><h2 id="filter-heading">Filters</h2><button type="button" id="flight-reset">Reset</button></div>
              <form id="flight-filters">
                <label>Stops per direction
                  <select name="stops">
                    <option value="">Any stops</option>
                    <option value="0">Nonstop</option>
                    <option value="1">Up to 1 stop</option>
                    <option value="2+">2 or more stops</option>
                  </select>
                </label>
                <label>Airline <select name="airline"><option value="">All airlines</option></select></label>
                <label>Outbound departure
                  <select name="departure">
                    <option value="">Any time</option>
                    <option value="0">Before 6:00 AM</option>
                    <option value="1">6:00 AM to noon</option>
                    <option value="2">Noon to 6:00 PM</option>
                    <option value="3">6:00 PM or later</option>
                  </select>
                </label>
                <label>Max total fare (₹) <input name="budget" type="number" min="0" step="any" placeholder="No limit"></label>
              </form>
            </aside>
            <section class="flight-matches" aria-labelledby="results-heading">
              <div class="flight-result-bar">
                <div>
                  <h2 id="results-heading">Available flights</h2>
                  <p id="flight-count" role="status"><?= count($flights) ?> <?= count($flights) === 1 ? 'flight' : 'flights' ?> shown</p>
                </div>
                <label>Sort by
                  <select id="flight-sort">
                    <option value="recommended">Recommended</option>
                    <option value="price">Lowest fare</option>
                    <option value="duration">Shortest duration</option>
                    <option value="departure">Earliest departure</option>
                  </select>
                </label>
              </div>
              <p class="provider-note">Estimated total for all travelers. Times are local to each airport.</p>
              <p id="flight-no-matches" class="flight-notice" hidden>No flights match your filters. Change a filter or reset to see more results.</p>
              <ol class="flight-list" data-adults="<?= (int) $adults ?>" data-children="<?= $childAge === null ? 0 : 1 ?>">
                <?php foreach ($flights as $flight): ?>
                  <?php
                  $fare = $flight['amount'] === null
                      ? null
                      : formatFlightRupees($flight['amount'] * 0.8, $flight['currency'], $rates);
                  $stopCounts = array_column($flight['routes'], 'stops');
                  $duration = array_column($flight['routes'], 'minutes');
                  $departureTime = $flight['routes'][0]['departure'];
                  $departureMinute = is_string($departureTime) && preg_match('/[T ]([01][0-9]|2[0-3]):([0-5][0-9])/', $departureTime, $timeParts)
                      ? (int) $timeParts[1] * 60 + (int) $timeParts[2] : '';
                  $airlines = [];
                  foreach ($flight['routes'] as $route) {
                      $airlines[] = $route['airline'];
                      $airlines = array_merge($airlines, array_column($route['services'], 'airline'));
                  }
                  $airlines = array_values(array_unique(array_filter($airlines, 'is_string')));
                  ?>
                  <li class="flight-card"
                    data-price="<?= $fare === null ? '' : flightText(str_replace(['₹', ','], '', $fare)) ?>"
                    data-stops="<?= in_array(null, $stopCounts, true) ? '' : max($stopCounts) ?>"
                    data-duration="<?= in_array(null, $duration, true) ? '' : array_sum($duration) ?>"
                    data-departure="<?= $departureMinute ?>"
                    data-airlines="<?= flightText(json_encode($airlines)) ?>">
                    <div class="flight-routes">
                      <?php foreach ($flight['routes'] as $index => $route): ?>
                        <?php
                        $direction = $index === 0 ? 'Outbound' : 'Return';
                        $originCode = $route['from'] ?: ($index === 0 ? $from : $to);
                        $destinationCode = $route['to'] ?: ($index === 0 ? $to : $from);
                        $stops = flightStopLabel($route['stops']);
                        $summaryLeg = [$direction, $originCode . ' → ' . $destinationCode,
                            flightTime($route['departure']) . ' – ' . flightTime($route['arrival']),
                            implode(' · ', array_filter([$route['airline'], $stops, flightDuration($route['minutes'])]))];
                        ?>
                        <div class="flight-leg" data-booking-leg="<?= flightText(json_encode($summaryLeg)) ?>">
                          <div class="flight-leg-header">
                            <span class="leg-type"><?= $direction ?></span>
                            <strong><?= flightText($route['airline'] ?: 'Airline unavailable') ?></strong>
                          </div>
                          <div class="flight-leg-schedule">
                            <div><strong><?= flightText(flightTime($route['departure']) ?: 'Time unavailable') ?></strong>
                              <span><?= flightText($originCode) ?><?= $route['from_name'] ? ' · ' . flightText($route['from_name']) : '' ?></span></div>
                            <div class="flight-leg-connection">
                              <?php if ($route['minutes']): ?><span><?= flightDuration($route['minutes']) ?></span><?php endif; ?>
                              <strong><?= flightText($stops) ?></strong>
                              <?php if ($route['connections']): ?><span>via <?= flightText(implode(', ', $route['connections'])) ?></span><?php endif; ?>
                            </div>
                            <div><strong><?= flightText(flightTime($route['arrival']) ?: 'Time unavailable') ?></strong>
                              <span><?= flightText($destinationCode) ?><?= $route['to_name'] ? ' · ' . flightText($route['to_name']) : '' ?></span></div>
                          </div>
                          <?php if (array_filter(array_column($route['services'], 'from'))): ?>
                            <details class="flight-service-details">
                              <summary><?= $direction ?> flight details</summary>
                              <ul>
                                <?php foreach ($route['services'] as $service): ?>
                                  <li>
                                    <strong><?= flightText(implode(' · ', array_filter([$service['airline'], $service['number'], str_replace('_', ' ', $service['cabin'])]))) ?></strong>
                                    <span><?= flightText($service['from']) ?> → <?= flightText($service['to']) ?>
                                      · <?= flightText(flightTime($service['departure'])) ?> – <?= flightText(flightTime($service['arrival'])) ?></span>
                                  </li>
                                <?php endforeach; ?>
                              </ul>
                            </details>
                          <?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <div class="flight-fare">
                      <span>Estimated total</span>
                      <strong><?= flightText($fare ?? 'INR fare unavailable') ?></strong>
                      <a class="btn-search-flight flight-book" href="./booking-test.html">Book Now</a>
                      <small>Test booking</small>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ol>
            </section>
          </div>
          <script src="./assets/flight-results.js" defer></script>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>
  <div data-shared-footer></div>
  <script src="./includes/components.js"></script>
</body>
</html>
