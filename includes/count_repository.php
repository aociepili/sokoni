<?php

// Inventaires, lus et écrits dans duka-api. Le stock attendu est relevé quand un produit est compté ;
// la validation applique l'écart : les ventes faites entre-temps restent prises en compte.

require_once __DIR__ . '/stock_repository.php';

/** État d'un inventaire : [classe du badge, texte] */
const COUNT_STATES = [
    'draft' => ['bg-white text-dark border', 'À commencer'],
    'in_progress' => ['badge-opacity-warning', 'En cours'],
    'validated' => ['badge-opacity-success', 'Validé'],
    'cancelled' => ['bg-white text-dark border', 'Annulé'],
];

function isCountOpen(array $count): bool
{
    return in_array($count['status'], ['draft', 'in_progress'], true);
}

/** Tout le stock qui répond aux filtres (search, category_id). @return array [lignes, message d'erreur ou null] */
function getAllStocks(array $filters = []): array
{
    $stocks = [];
    $page = 1;
    do {
        $response = apiRequest('GET', 'stock/readAll', $filters + ['page' => $page, 'limit' => 200]);
        if ($response['error'] !== null) {
            return [[], $response['error']];
        }
        array_push($stocks, ...$response['data']['data']);
    } while ($page++ * 200 < $response['data']['total']);

    return [$stocks, null];
}

/** Quantité comptée → champ de saisie : 12.500 → 12,5 */
function countText(mixed $quantity): string
{
    return rtrim(rtrim(number_format((float) $quantity, 3, ',', ''), '0'), ',');
}

/** Quantité saisie, avec petit calcul possible : « 3x12+5 » → 41.000. null si elle n'est pas claire. */
function countQuantity(string $text): ?string
{
    $total = 0.0;
    foreach (explode('+', preg_replace('/[\s\x{A0}\x{202F}]/u', '', $text) ?? '') as $term) {
        $product = 1.0;
        foreach (preg_split('/[x×*]/iu', $term) as $factor) {
            // « 1.500 » : 1500 ou 1,5 ? On refuse plutôt que de deviner
            if (preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', $factor) || !preg_match('/^\d{1,9}([.,]\d{1,3})?$/', $factor)) {
                return null;
            }
            $product *= (float) str_replace(',', '.', $factor);
        }
        $total += $product;
    }

    return $total < 1e9 ? number_format($total, 3, '.', '') : null;
}

/** Écart avec son signe : +2 pc, −3 pc */
function differenceText(mixed $difference, string $unit): string
{
    return ($difference > 0 ? '+' : '') . quantity($difference, $unit);
}
