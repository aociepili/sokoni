<?php

require_once __DIR__ . '/../config/paths.php';

/** Échappe un texte avant de l'afficher dans le HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Adresse d'une page : url('sales/index.php') */
function url(string $path): string
{
    return BASE_URL . $path;
}

/** Adresse d'un fichier de assets/, avec ?v=<date de modif> pour casser le cache navigateur. */
function asset(string $path): string
{
    $file = __DIR__ . '/../assets/' . $path;

    return url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Donnée PHP à insérer dans un script. */
function json(mixed $value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

/** Nombre à la française, sans décimales inutiles : 12500.50 → 12 500,50 */
function number(mixed $value): string
{
    $decimals = fmod((float) $value, 1.0) === 0.0 ? 0 : 2;

    return str_replace('-', "\u{2212}", number_format((float) $value, $decimals, ',', "\u{A0}"));
}

/** Quantité de stock, 3 décimales au maximum, avec son unité : 1500.125 → 1 500,125 kg */
function quantity(mixed $value, string $unit = ''): string
{
    $text = rtrim(rtrim(number_format((float) $value, 3, ',', "\u{A0}"), '0'), ',');

    return str_replace('-', "\u{2212}", $text) . ($unit === '' ? '' : "\u{A0}" . $unit);
}

/** Montant avec sa devise : 12 500 CDF */
function money(mixed $amount, string $currency): string
{
    return number($amount) . "\u{A0}" . $currency;
}

/** Date de l'API (2026-12-28 ou 2026-12-28 16:05:28) → 28/12/2026 */
function shortDate(string $date): string
{
    return date('d/m/Y', strtotime($date));
}

/** Champs remplis dans l'adresse, en texte ; le reste est ignoré. */
function getFilters(array $fields): array
{
    $filters = [];
    foreach ($fields as $field) {
        if (is_string($_GET[$field] ?? null) && trim($_GET[$field]) !== '') {
            $filters[$field] = trim($_GET[$field]);
        }
    }

    return $filters;
}
