<?php

function flightRupeeRates(array $currencies): array
{
    $quotes = array_filter(array_unique($currencies), static function (string $currency): bool {
        return $currency !== 'INR' && (bool) preg_match('/\A[A-Z]{3}\z/', $currency);
    });
    $rates = ['INR' => 1.0];
    if (!$quotes) return $rates;

    $curl = curl_init('https://api.frankfurter.dev/v2/rates?' . http_build_query([
        'base' => 'INR',
        'quotes' => implode(',', $quotes),
    ]));
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 4,
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($body === false || $status !== 200) return $rates;

    foreach (json_decode($body, true) ?? [] as $row) {
        $quote = $row['quote'] ?? '';
        $rate = $row['rate'] ?? null;
        if (($row['base'] ?? null) === 'INR' && in_array($quote, $quotes, true) && is_numeric($rate) && $rate > 0) {
            $rates[$quote] = 1 / (float) $rate;
        }
    }
    return $rates;
}

function formatFlightRupees(?float $amount, string $currency, array $rates): ?string
{
    if ($amount === null || !isset($rates[$currency])) return null;

    $rupees = $amount * $rates[$currency];
    if (!is_finite($rupees)) return null;
    [$whole, $paise] = explode('.', number_format($rupees, 2, '.', ''));
    $grouped = preg_replace('/\B(?=(?:[0-9]{2})*[0-9]{3}\z)/', ',', $whole);
    return '₹' . $grouped . '.' . $paise;
}
