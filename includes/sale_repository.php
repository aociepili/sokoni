<?php

// Ventes, lues et écrites dans duka-api. Le panier lui-même est dans assets/js/sale.js.

require_once __DIR__ . '/product_repository.php';

/** Paiement d'une vente : [couleur du badge, texte] */
const SALE_STATES = [
    'paid' => ['badge-opacity-success', 'Payée'],
    'partially_paid' => ['badge-opacity-warning', 'Partielle'],
    'unpaid' => ['badge-opacity-danger', 'Impayée'],
];

/** Réponse aux appels du panier. */
function sendJson(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Identifiant unique d'une vente : la renvoyer ne l'enregistre pas deux fois. */
function newUuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr(ord($bytes[6]) & 0x0f | 0x40);
    $bytes[8] = chr(ord($bytes[8]) & 0x3f | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/** Devises utilisables : celle de la boutique d'abord (taux 1), puis celles qui ont un taux. */
function getSaleCurrencies(array $shop): array
{
    $currencies = [['id' => (int) $shop['currency_id'], 'code' => $shop['currency_code'], 'rate' => 1.0]];
    foreach (apiRequest('GET', 'exchange_rate/readCurrent')['data']['data'] ?? [] as $rate) {
        if ((int) $rate['currency_id'] !== (int) $shop['currency_id']) {
            $currencies[] = ['id' => (int) $rate['currency_id'], 'code' => $rate['code'], 'rate' => (float) $rate['rate']];
        }
    }

    return $currencies;
}

/** Produit tel que le panier l'attend, avec ses conditionnements et son stock (null si l'utilisateur n'y a pas droit). */
function saleProduct(array $product): array
{
    $units = [['id' => null, 'name' => $product['base_unit_name'], 'price' => $product['selling_price'], 'factor' => 1.0]];
    foreach ($product['units'] ?? [] as $unit) {
        $units[] = [
            'id' => (int) $unit['id'],
            'name' => "{$unit['unit_name']} (" . quantity($unit['conversion_factor'], $product['base_unit_abbreviation']) . ')',
            'price' => $unit['selling_price'],
            'factor' => (float) $unit['conversion_factor'],
        ];
    }
    $stock = hasPermission('stock.read') ? apiRequest('GET', 'stock/readByProduct', ['product_id' => $product['id']])['data'] : [];

    return [
        'id' => (int) $product['id'],
        'name' => $product['name'],
        'base_unit' => $product['base_unit_abbreviation'],
        'stock' => isset($stock['quantity']) ? $stock['quantity'] - $stock['reserved_quantity'] : null,
        'unit_id' => isset($product['product_unit_id']) ? (int) $product['product_unit_id'] : null,
        'units' => $units,
    ];
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function saleError(string $message): string
{
    return strtr($message, [
        'champ quantity' => 'champ Quantité', 'champ unit_price' => 'champ Prix', 'champ discount' => 'champ Remise',
        'champ amount' => 'champ Montant', 'champ due_date' => 'champ Échéance',
        'champ customer_id' => 'champ Client', 'champ name' => 'champ Nom', 'champ items' => 'panier',
        'champ date_from' => 'champ Du', 'champ date_to' => 'champ Au',
    ]);
}
