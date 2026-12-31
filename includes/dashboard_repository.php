<?php

// Chiffres du tableau de bord, lus dans duka-api (docs/API.md, partie 6.8).

require_once __DIR__ . '/api.php';

/** Périodes proposées : clé => libellé */
const DASHBOARD_PERIODS = [
    'today' => "Aujourd'hui",
    'week' => '7 derniers jours',
    'month' => 'Ce mois',
    'last_month' => 'Mois dernier',
    'year' => 'Cette année',
];

/** Dates d'une période, au jour de la boutique (et non du serveur). */
function getPeriodDates(string $period, string $timezone): array
{
    $today = new DateTimeImmutable('today', new DateTimeZone($timezone));
    [$from, $to] = match ($period) {
        'today' => [$today, $today],
        'week' => [$today->modify('-6 days'), $today],
        'last_month' => [$today->modify('first day of last month'), $today->modify('last day of last month')],
        'year' => [$today->setDate((int) $today->format('Y'), 1, 1), $today],
        default => [$today->modify('first day of this month'), $today],
    };

    return ['date_from' => $from->format('Y-m-d'), 'date_to' => $to->format('Y-m-d')];
}

/**
 * Tout le tableau de bord pour une période ['date_from' => ..., 'date_to' => ...].
 * error est le premier message d'erreur de l'API, null si tout a été lu.
 */
function getDashboard(array $dates): array
{
    $summary = apiRequest('GET', 'dashboard/summary', $dates);
    if ($summary['error'] !== null) {
        return ['error' => $summary['error'], 'summary' => null];
    }

    // Dates complétées et vérifiées par l'API
    $dates = ['date_from' => $summary['data']['date_from'], 'date_to' => $summary['data']['date_to']];
    // Au-delà de 3 mois, un point par mois
    $days = (new DateTime($dates['date_from']))->diff(new DateTime($dates['date_to']))->days;
    $group = $days > 92 ? 'month' : 'day';

    $responses = [
        'evolution' => apiRequest('GET', 'dashboard/evolution', $dates + ['group' => $group]),
        'products' => apiRequest('GET', 'dashboard/topProducts', $dates + ['limit' => 5]),
        'expenses' => apiRequest('GET', 'dashboard/expenses', $dates),
    ];
    if (hasPermission('sale.read')) {
        $responses['sales'] = apiRequest('GET', 'sale/readAll', $dates + ['limit' => 5]);
    }

    $dashboard = ['error' => null, 'summary' => $summary['data'], 'group' => $group, 'sales' => null];
    foreach ($responses as $name => $response) {
        $dashboard['error'] ??= $response['error'];
        $dashboard[$name] = $response['data']['data'] ?? [];
    }

    return $dashboard;
}

/** Données du graphique, lues par assets/js/dashboard.js */
function getEvolutionChart(array $evolution, string $group, string $currency): array
{
    return [
        'currency' => $currency,
        'labels' => array_map(fn($row) => periodLabel($row['period'], $group), $evolution),
        'sales' => array_map(fn($row) => (float) $row['net_sales'], $evolution),
        'expenses' => array_map(fn($row) => (float) $row['expenses'], $evolution),
    ];
}

/** 2026-12-28 → 28/12 ; 2026-12 → déc. 2026 */
function periodLabel(string $period, string $group): string
{
    if ($group === 'day') {
        return substr($period, 8, 2) . '/' . substr($period, 5, 2);
    }
    $months = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    return $months[(int) substr($period, 5, 2) - 1] . ' ' . substr($period, 0, 4);
}
