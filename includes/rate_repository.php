<?php

// Taux de change : ceux de la boutique sont dans duka-api, ceux d'internet servent seulement de proposition.

require_once __DIR__ . '/product_repository.php';

/**
 * Taux du jour sur internet : la valeur d'une unité de $code dans la devise $shopCode.
 *
 * @return array{rate: string, date: int}|null null si le service ne répond pas ou ne connaît pas la devise
 */
function getOnlineRate(string $code, string $shopCode): ?array
{
    $curl = curl_init(ONLINE_RATES_URL);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8]);
    $body = curl_exec($curl);
    if ($body === false) {
        error_log('Taux en ligne : ' . curl_error($curl));
    }
    curl_close($curl);

    // Le service donne tout pour 1 dollar : on passe par lui d'une devise à l'autre
    $data = $body === false ? null : json_decode($body, true);
    $from = $data['rates'][$code] ?? null;
    $to = $data['rates'][$shopCode] ?? null;
    if (!is_numeric($from) || !is_numeric($to) || $from <= 0 || $to <= 0) {
        return null;
    }
    $rate = $to / $from;

    return [
        'rate' => number_format($rate, $rate >= 100 ? 2 : ($rate >= 1 ? 4 : 10), '.', ''),
        'date' => (int) ($data['time_last_update_unix'] ?? time()),
    ];
}
