<?php

// Fournisseurs, achats et dettes (une par achat reçu), lus et écrits dans duka-api.
// La saisie des lignes d'un achat est dans assets/js/purchase.js.

require_once __DIR__ . '/customer_repository.php';

/** État d'un achat : [classe du badge, texte] */
const PURCHASE_STATES = [
    'draft' => ['bg-white text-dark border', 'Brouillon'],
    'pending' => ['badge-opacity-primary', 'Commandé'],
    'received' => ['badge-opacity-warning', 'Reçu, non payé'],
    'partially_paid' => ['badge-opacity-warning', 'Payé en partie'],
    'paid' => ['badge-opacity-success', 'Payé'],
    'cancelled' => ['bg-white text-dark border', 'Annulé'],
];

/** Les achats montrent les coûts : il faut aussi ce droit. */
function canReadPurchases(): bool
{
    return hasPermission('purchase.read') && hasPermission('product.cost');
}

/** Date du jour dans la boutique (AAAA-MM-JJ) : le serveur peut être dans un autre fuseau horaire. */
function shopToday(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone(currentShop()['timezone'] ?? 'Africa/Kinshasa')))->format('Y-m-d');
}

/** État d'une dette envers un fournisseur : [classe du badge, texte] */
function accountState(array $account): array
{
    return $account['balance'] < 0 ? ['badge-opacity-success', 'Avoir'] : creditState($account);
}

/** Fournisseurs triés : [id => nom] */
function getSupplierNames(bool $activeOnly = false): array
{
    $names = [];
    $page = 1;
    do {
        $response = apiRequest('GET', 'supplier/readAll', ['page' => $page, 'limit' => 200] + ($activeOnly ? ['active' => 1] : []));
        $names += array_column($response['data']['data'] ?? [], 'name', 'id');
    } while ($response['error'] === null && $page++ * 200 < $response['data']['total']);

    return $names;
}

/** Champs du formulaire fournisseur, prêts pour l'API. */
function supplierInput(): array
{
    return array_map('postText', array_combine($fields = ['name', 'company_name', 'phone', 'email', 'address', 'tax_number', 'notes'], $fields));
}

/** Produit tel que la saisie d'un achat l'attend. cost : coût actuel, dans la devise de la boutique. */
function purchaseProduct(array $product): array
{
    $units = [['id' => null, 'name' => $product['base_unit_name'], 'cost' => $product['purchase_price']]];
    foreach ($product['units'] ?? [] as $unit) {
        $units[] = [
            'id' => (int) $unit['id'],
            'name' => "{$unit['unit_name']} (" . quantity($unit['conversion_factor'], $product['base_unit_abbreviation']) . ')',
            'cost' => $unit['purchase_price'],
        ];
    }

    return [
        'id' => (int) $product['id'],
        'name' => $product['name'],
        'unit_id' => isset($product['product_unit_id']) ? (int) $product['product_unit_id'] : null,
        'units' => $units,
    ];
}

/** Prix d'achat à l'unité, avec ses 4 décimales si elles comptent : 0.3575 → 0,3575 */
function unitCost(mixed $cost): string
{
    return round((float) $cost, 2) === (float) $cost ? number($cost) : rtrim(number_format((float) $cost, 4, ',', "\u{A0}"), '0');
}

/** Achat à modifier, tel que assets/js/purchase.js l'attend. */
function purchaseForm(array $purchase): array
{
    $products = [];
    $lines = [];
    foreach ($purchase['items'] as $item) {
        $id = (int) $item['product_id'];
        $unitId = $item['product_unit_id'] === null ? null : (int) $item['product_unit_id'];
        $products[$id] ??= apiRequest('GET', 'product/readById', ['id' => $id])['data'];
        $units = isset($products[$id]['id']) ? purchaseProduct($products[$id])['units'] : [];
        if (!in_array($unitId, array_column($units, 'id'), true)) {
            // Produit ou conditionnement supprimé depuis : on garde l'unité de la ligne
            $units[] = ['id' => $unitId, 'name' => $item['unit'], 'cost' => 0];
        }
        $lines[] = [
            'id' => $id, 'name' => $item['product_name'], 'units' => $units, 'unit' => $unitId,
            'quantity' => inputNumber($item['quantity']), 'cost' => inputNumber($item['unit_cost']),
            'discount' => $item['discount'] > 0 ? inputNumber($item['discount']) : '',
        ];
    }

    return [
        'supplier' => (string) $purchase['supplier_id'],
        'currency' => (string) $purchase['currency_id'],
        'date' => $purchase['purchase_date'],
        'invoice' => $purchase['invoice_number'] ?? '',
        'discount' => $purchase['discount'] > 0 ? inputNumber($purchase['discount']) : '',
        'fees' => $purchase['additional_costs'] > 0 ? inputNumber($purchase['additional_costs']) : '',
        'notes' => $purchase['notes'] ?? '',
        'lines' => $lines,
    ];
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function purchaseError(string $message): string
{
    return strtr($message, [
        'champ name' => 'champ Nom', 'champ supplier_id' => 'champ Fournisseur', 'champ items' => 'champ Produits',
        'champ quantity' => 'champ Quantité', 'champ unit_cost' => "champ Prix d'achat", 'champ discount' => 'champ Remise',
        'champ additional_costs' => 'champ Frais', 'champ invoice_number' => 'champ N° de facture',
        'champ purchase_date' => "champ Date de l'achat", 'champ due_date' => 'champ Échéance', 'champ reason' => 'champ Motif',
        'champ amount' => 'champ Montant payé', 'champ payment_method_id' => 'champ Mode de paiement',
        'champ date_from' => 'champ Du', 'champ date_to' => 'champ Au',
        "Ouvrez d'abord votre caisse dans cette devise" => "Ouvrez d'abord votre caisse dans cette devise (menu Caisse)",
    ]);
}
