<?php
require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/flight-fare.php';

$pageTitle = 'Booking Test Requests';
$error = '';
$requests = [];
$pageSize = 50;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$total = 0;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    require __DIR__ . '/../config.php';
    $total = (int) $conn->query('SELECT COUNT(*) FROM booking_test_requests')->fetch_row()[0];
    $lastPage = max(1, (int) ceil($total / $pageSize));
    $page = min($page, $lastPage);
    $offset = ($page - 1) * $pageSize;
    $statement = $conn->prepare('SELECT id, sample_profile, origin, destination, departure_date, return_date,
        adults, children, estimated_fare_inr, preferences, contact_email, contact_country_code, contact_mobile,
        passenger_details, created_at
        FROM booking_test_requests ORDER BY id DESC LIMIT ? OFFSET ?');
    $statement->bind_param('ii', $pageSize, $offset);
    $statement->execute();
    $requests = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    $error = $exception->getCode() === 1146
        ? 'Create the booking_test_requests table from database.sql to view submissions.'
        : 'Test requests could not be loaded. Please refresh to try again.';
    error_log('Unable to load booking test requests (database error ' . $exception->getCode() . ').');
}

function testRequestText($value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

require __DIR__ . '/header.php';
?>
<section class="panel" aria-label="Saved booking test requests">
  <div class="panel-heading">
    <div><h2>Saved test submissions</h2></div>
    <a class="story-link" href="../booking-test.html">Open Testing Page ↗</a>
  </div>
  <?php if ($error): ?>
    <p class="notice error" role="alert"><?= testRequestText($error) ?></p>
  <?php elseif (!$requests): ?>
    <p>No test requests submitted yet.</p>
  <?php else: ?>
    <div class="table-wrap">
      <table class="booking-test-table">
        <thead><tr><th>Request</th><th>Route and dates</th><th>Passengers</th><th>Estimated total</th><th>Details</th><th>Received</th></tr></thead>
        <tbody>
          <?php foreach ($requests as $request): ?>
            <?php
            $adults = (int) $request['adults'];
            $children = (int) $request['children'];
            $profile = (int) $request['sample_profile'];
            $fare = $request['estimated_fare_inr'] === null ? null : (float) $request['estimated_fare_inr'];
            ?>
            <tr>
              <td><strong>#<?= (int) $request['id'] ?></strong></td>
              <td>
                <b><?= testRequestText($request['origin']) ?> → <?= testRequestText($request['destination']) ?></b>
                <small><?= $request['departure_date'] ? testRequestText($request['departure_date']) : 'Sample dates' ?>
                  <?= $request['return_date'] ? ' / ' . testRequestText($request['return_date']) : '' ?></small>
              </td>
              <td><?= $adults ?> <?= $adults === 1 ? 'adult' : 'adults' ?>, <?= $children ?> <?= $children === 1 ? 'child' : 'children' ?></td>
              <td><?= testRequestText(formatFlightRupees($fare, 'INR', ['INR' => 1]) ?? 'Unavailable') ?></td>
              <td>
                <details>
                  <summary>Contact &amp; passenger details</summary>
                  <p>Email: <?= testRequestText($request['contact_email'] ?? 'Not provided') ?></p>
                  <p>Phone: <?= testRequestText(($request['contact_country_code'] ?? '') . ' ' . ($request['contact_mobile'] ?? 'Not provided')) ?></p>
                  <ul>
                    <?php foreach (json_decode($request['passenger_details'] ?? '[]', true) ?? [] as $index => $passenger): ?>
                      <li>
                        <strong>Traveler <?= (int) $index + 1 ?>: <?= testRequestText(implode(' ', array_filter([
                            $passenger['title'] ?? '',
                            $passenger['firstName'] ?? '',
                            $passenger['lastName'] ?? '',
                        ]))) ?></strong>
                        <div>Date of birth: <?= testRequestText($passenger['dateOfBirth'] ?? 'Not provided') ?></div>
                        <div>Gender: <?= testRequestText($passenger['gender'] ?? 'Not provided') ?></div>
                        <div>Nationality: <?= testRequestText($passenger['nationality'] ?? 'Not provided') ?></div>
                        <div>Frequent flyer number: <?= testRequestText($passenger['frequentFlyerNumber'] ?? 'Not provided') ?></div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                  <?php if ($profile > 0): ?><p>Legacy sample profile <?= $profile ?></p><?php endif; ?>
                  <strong>Travel preferences</strong>
                  <ul>
                    <?php foreach (json_decode($request['preferences'], true) ?? [] as $index => $preference): ?>
                      <li>
                        <strong>Traveler <?= (int) $index + 1 ?> (<?= $index < $adults ? 'Adult' : 'Child' ?>)</strong>
                        <div>Seat: <?= testRequestText($preference['seat'] ?? '') ?></div>
                        <div>Meal: <?= testRequestText($preference['meal'] ?? '') ?></div>
                        <div>Extra baggage: <?= testRequestText($preference['baggage'] ?? '') ?> kg</div>
                        <div>Assistance: <?= testRequestText($preference['assistance'] ?? '') ?></div>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </details>
              </td>
              <td><?= testRequestText($request['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($lastPage > 1): ?>
      <nav class="story-actions booking-test-pagination" aria-label="Test request pages">
        <?php if ($page > 1): ?><a class="story-link" href="?page=<?= $page - 1 ?>">Previous</a><?php endif; ?>
        <span>Page <?= $page ?> of <?= $lastPage ?></span>
        <?php if ($page < $lastPage): ?><a class="story-link" href="?page=<?= $page + 1 ?>">Next</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/footer.php'; ?>
